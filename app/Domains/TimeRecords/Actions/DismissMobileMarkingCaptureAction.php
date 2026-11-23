<?php

namespace App\Domains\TimeRecords\Actions;

use App\Models\Company;
use App\Models\MobileOfflineMarkingCapture;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class DismissMobileMarkingCaptureAction
{
    public function handle(Company $company, User $actor, int $captureId): void
    {
        Gate::forUser($actor)->authorize('update', $company);

        DB::transaction(function () use ($company, $actor, $captureId): void {
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $capture = MobileOfflineMarkingCapture::query()->where('company_id', $company->id)
                ->lockForUpdate()->findOrFail($captureId);
            if ($capture->status === MobileOfflineMarkingCapture::STATUS_DISMISSED) {
                return;
            }
            if ($capture->status !== MobileOfflineMarkingCapture::STATUS_PENDING_REVIEW || $capture->time_event_id !== null) {
                throw ValidationException::withMessages(['dismissCapture' => 'Solo se pueden descartar intentos pendientes que no hayan creado asistencia.']);
            }
            $capture->forceFill([
                'status' => MobileOfflineMarkingCapture::STATUS_DISMISSED,
                'dismissed_at' => now(),
                'dismissed_by_user_id' => $actor->id,
            ])->save();
        }, 3);
    }
}
