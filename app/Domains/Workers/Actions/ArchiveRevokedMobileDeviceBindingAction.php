<?php

namespace App\Domains\Workers\Actions;

use App\Models\MobileDeviceBinding;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ArchiveRevokedMobileDeviceBindingAction
{
    public function handle(MobileDeviceBinding $binding, User $actor): void
    {
        Gate::forUser($actor)->authorize('revoke', $binding);

        DB::transaction(function () use ($binding): void {
            $locked = MobileDeviceBinding::query()->lockForUpdate()->findOrFail($binding->id);
            if ($locked->status !== MobileDeviceBinding::STATUS_REVOKED) {
                throw new InvalidArgumentException('Primero revoca el dispositivo para eliminarlo de la lista.');
            }
            if ($locked->archived_at === null) {
                $locked->forceFill(['archived_at' => now()])->save();
            }
        });
    }
}
