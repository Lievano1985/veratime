<?php

namespace App\Domains\Workers\Actions;

use App\Models\Company;
use App\Models\MobileDeviceBindingAuthorization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RevokeReviewBindingAuthorizationAction
{
    public function handle(Company $company, User $actor, User $user): void
    {
        if (! $actor->isSuperAdmin() || ! $actor->belongsToCompany($company)) {
            throw new InvalidArgumentException('Solo el superadministrador puede revocar el código demo.');
        }

        DB::transaction(function () use ($company, $user): void {
            MobileDeviceBindingAuthorization::query()->where('company_id', $company->id)
                ->where('user_id', $user->id)->where('review_slot', 1)->lockForUpdate()
                ->update(['status' => MobileDeviceBindingAuthorization::STATUS_REVOKED, 'review_slot' => null]);
        }, 3);
    }
}
