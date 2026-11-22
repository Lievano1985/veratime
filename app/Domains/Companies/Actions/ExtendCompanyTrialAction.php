<?php

namespace App\Domains\Companies\Actions;

use App\Models\Company;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ExtendCompanyTrialAction
{
    public function handle(User $actor, Company $company, string $date): Company
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException;
        }

        Validator::make(['trialExtensionDate' => $date], [
            'trialExtensionDate' => ['required', 'date_format:Y-m-d'],
        ])->validate();

        return DB::transaction(function () use ($company, $date): Company {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            if (! $company->is_trial) {
                throw ValidationException::withMessages(['trialExtensionDate' => 'Esta empresa ya no está en periodo de prueba.']);
            }

            $deadline = CarbonImmutable::createFromFormat('!Y-m-d', $date, $company->timezone)->endOfDay()->utc()->startOfSecond();
            if ($deadline->lessThanOrEqualTo(now()) || ($company->trial_ends_at && $deadline->lessThanOrEqualTo($company->trial_ends_at))) {
                throw ValidationException::withMessages(['trialExtensionDate' => 'Elige una fecha futura posterior al vencimiento actual.']);
            }

            $company->forceFill(['trial_ends_at' => $deadline, 'status' => 'active'])->save();

            return $company;
        });
    }
}
