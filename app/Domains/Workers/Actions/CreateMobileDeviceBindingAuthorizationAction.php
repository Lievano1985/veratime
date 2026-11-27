<?php

namespace App\Domains\Workers\Actions;

use App\Models\Company;
use App\Models\MobileDeviceBindingAuthorization;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateMobileDeviceBindingAuthorizationAction
{
    /** @return array{authorization: MobileDeviceBindingAuthorization, authorization_code: string} */
    public function handle(Company $company, User $actor, User $user, Worker $worker, bool $forReview = false): array
    {
        if ($forReview && ! $actor->isSuperAdmin()) {
            throw new InvalidArgumentException('Solo el superadministrador puede autorizar la cuenta demo.');
        }
        if (! $actor->belongsToCompany($company) || ! $user->hasActiveMembershipInCompany($company) || $user->status !== 'active' || $worker->company_id !== $company->id || $worker->status !== 'active') {
            throw new InvalidArgumentException('La autorización requiere una cuenta y una persona trabajadora activas de la empresa.');
        }

        $linked = $user->workerLinks()->where('company_id', $company->id)->where('worker_id', $worker->id)->where('status', 'active')->exists();
        if (! $linked) {
            throw new InvalidArgumentException('La cuenta debe estar vinculada con la persona trabajadora antes de autorizar un dispositivo.');
        }

        $code = Str::random(24);

        try {
            return DB::transaction(function () use ($company, $actor, $user, $worker, $code, $forReview): array {
                MobileDeviceBindingAuthorization::query()
                    ->where('company_id', $company->id)->where('user_id', $user->id)->where('worker_id', $worker->id)
                    ->whereIn('status', [MobileDeviceBindingAuthorization::STATUS_PENDING, MobileDeviceBindingAuthorization::STATUS_CHALLENGED])
                    ->lockForUpdate()->update(['status' => MobileDeviceBindingAuthorization::STATUS_REVOKED, 'review_slot' => null, 'updated_at' => now()]);

                $authorization = MobileDeviceBindingAuthorization::query()->create([
                    'company_id' => $company->id, 'user_id' => $user->id, 'worker_id' => $worker->id,
                    'created_by_user_id' => $actor->id, 'authorization_secret_hash' => hash('sha256', $code),
                    'status' => MobileDeviceBindingAuthorization::STATUS_PENDING,
                    'review_slot' => $forReview ? 1 : null,
                    'expires_at' => $forReview ? null : now()->addMinutes(15),
                ]);

                return ['authorization' => $authorization, 'authorization_code' => $code];
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $forReview) {
                throw $exception;
            }
            throw new InvalidArgumentException('Ya existe un código demo activo. Revócalo antes de autorizar otra cuenta.');
        }
    }
}
