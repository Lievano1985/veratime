<?php

namespace App\Domains\Companies\Actions;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActivateCompanyAfterTrialAction
{
    public function handle(User $actor, Company $company): Company
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($company): Company {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            if (! $company->is_trial) {
                throw ValidationException::withMessages(['trialActivation' => 'Esta empresa ya no está en periodo de prueba.']);
            }

            // Preserve the original trial deadline as history; only end its enforcement.
            $company->forceFill(['is_trial' => false, 'status' => 'active'])->save();

            return $company;
        });
    }
}
