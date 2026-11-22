<?php

namespace App\Domains\TimeRecords\Actions;

use App\Domains\TimeRecords\Exceptions\PersonalTimeEventConflictException;
use App\Domains\TimeRecords\Exceptions\PersonalTimeEventSecurityException;
use App\Models\Company;
use App\Models\MobileDeviceBinding;
use App\Models\MobileMarkingTimeReference;
use App\Models\MobileOfflineMarkingCapture;
use App\Models\PersonalTimeEventSubmission;
use App\Models\TimeEvent;
use App\Models\User;
use App\Models\Worker;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ReceivePersonalTimeEventAction
{
    public function __construct(
        private readonly RegisterPersonalTimeEventAction $register,
        private readonly ReconcileOfflinePersonalTimeEventAction $offline,
        private readonly HashPersonalTimeEventPayloadAction $hash,
        private readonly BuildMobileMarkingPolicySnapshotAction $snapshot,
    ) {}

    /** @return array{event: ?TimeEvent, created: bool, capture?: MobileOfflineMarkingCapture} */
    public function handle(Company $company, User $user, Worker $worker, array $data): array
    {
        return DB::transaction(function () use ($company, $user, $worker, $data): array {
            // Serialize personal receipts per tenant, including retries across online/offline paths.
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $payloadHash = $this->hash->handle($data);
            $capture = MobileOfflineMarkingCapture::query()->where('company_id', $company->id)
                ->where('client_event_id', $data['idempotency_key'])->first();
            if ($capture) {
                if ($capture->user_id !== $user->id || $capture->worker_id !== $worker->id || ! hash_equals($capture->payload_hash, $payloadHash)) {
                    throw new PersonalTimeEventConflictException;
                }

                return ['capture' => $capture, 'event' => $capture->event, 'created' => false];
            }

            $submission = PersonalTimeEventSubmission::query()->where('company_id', $company->id)
                ->where('client_event_id', $data['idempotency_key'])->first();
            if ($submission && ($submission->user_id !== $user->id || $submission->worker_id !== $worker->id || ! hash_equals($submission->payload_hash, $payloadHash))) {
                throw new PersonalTimeEventConflictException;
            }

            if (filled($data['security']['offline_authorization_id'] ?? null)) {
                return $this->offline->handle($company, $user, $worker, $data);
            }

            try {
                return $this->register->handle($company, $user, $worker, $data);
            } catch (PersonalTimeEventSecurityException $exception) {
                $capture = $this->preserveOnlineEvidence($company, $user, $worker, $data, $payloadHash, $exception->reason);

                return ['capture' => $capture, 'event' => null, 'created' => true];
            }
        }, 3);
    }

    private function preserveOnlineEvidence(Company $company, User $user, Worker $worker, array $data, string $hash, string $reason): MobileOfflineMarkingCapture
    {
        $security = $data['security'] ?? [];
        $location = $security['location'] ?? [];
        $reference = MobileMarkingTimeReference::query()->where('company_id', $company->id)
            ->where('user_id', $user->id)->where('worker_id', $worker->id)
            ->where('public_id', $security['time_reference_id'] ?? null)->first();
        $binding = MobileDeviceBinding::query()->where('company_id', $company->id)
            ->where('user_id', $user->id)->where('worker_id', $worker->id)
            ->where('public_id', $security['binding_id'] ?? null)->first();
        $policy = $reference?->policy;
        if ($policy && $policy->company_id !== $company->id) {
            $policy = null;
        }
        $original = $data;
        unset($original['trace_id']);

        return MobileOfflineMarkingCapture::query()->create([
            'company_id' => $company->id, 'user_id' => $user->id, 'worker_id' => $worker->id,
            'capture_mode' => 'online', 'client_event_id' => $data['idempotency_key'],
            'event_type' => $data['event_type'], 'timezone' => $data['timezone'] ?? null,
            'occurred_at_raw' => $data['occurred_at'],
            'occurred_at_claimed' => CarbonImmutable::parse($data['occurred_at'])->utc(),
            'time_reference_public_id' => $security['time_reference_id'] ?? null,
            'mobile_marking_policy_id' => $policy?->id, 'mobile_device_binding_id' => $binding?->id,
            'binding_public_id' => $security['binding_id'] ?? null,
            'policy_public_id' => $security['policy_id'] ?? $policy?->public_id,
            'policy_version' => $security['policy_version'] ?? $reference?->policy_version,
            'policy_snapshot' => $policy ? $this->snapshot->handle($policy) : null,
            'status' => MobileOfflineMarkingCapture::STATUS_PENDING_REVIEW, 'review_reason' => $reason,
            'signature' => $security['signature'] ?? null, 'payload_hash' => $hash,
            'trace_id' => $data['trace_id'] ?? null, 'original_payload' => $original,
            'location_latitude' => $location['latitude'] ?? null,
            'location_longitude' => $location['longitude'] ?? null,
            'location_accuracy_meters' => $location['accuracy_meters'] ?? null,
            'location_captured_at' => isset($location['captured_at']) ? CarbonImmutable::parse($location['captured_at'])->utc() : null,
            'location_captured_at_raw' => $location['captured_at'] ?? null,
            'location_is_mocked' => $location['is_mocked'] ?? null,
        ]);
    }
}
