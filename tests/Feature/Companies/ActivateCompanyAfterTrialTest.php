<?php

use App\Domains\Companies\Actions\ActivateCompanyAfterTrialAction;
use App\Domains\Companies\Actions\ExtendCompanyTrialAction;
use App\Domains\Companies\Actions\SuspendExpiredTrialCompaniesAction;
use App\Models\Center;
use App\Models\Company;
use App\Models\User;
use App\Support\RoleKey;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Volt;

it('activates an expired trial without deleting its data or suspending it again', function () {
    $company = Company::factory()->create(['is_trial' => true, 'status' => 'suspended', 'trial_ends_at' => now()->subDay()]);
    $center = Center::factory()->for($company)->create();
    $other = Company::factory()->create(['is_trial' => true, 'trial_ends_at' => now()->subDay()]);
    $deadline = $company->trial_ends_at->toDateTimeString();
    $super = User::factory()->create(['global_role' => RoleKey::SUPER_ADMIN]);
    $this->actingAs($super);

    Volt::test('companies.index')->call('loadEditForm', $company->id)
        ->assertSee('Activar como cliente')->call('activateAfterTrial')->assertHasNoErrors()
        ->assertSet('editForm.status', 'active')->assertDontSee('Activar como cliente');

    app(SuspendExpiredTrialCompaniesAction::class)->handle();
    expect($company->fresh()->status)->toBe('active')
        ->and($company->fresh()->is_trial)->toBeFalse()
        ->and($company->fresh()->trial_ends_at->toDateTimeString())->toBe($deadline)
        ->and($center->fresh()->company_id)->toBe($company->id)
        ->and($other->fresh()->status)->toBe('suspended');
});

it('does not let ordinary users activate a trial through the action', function () {
    $company = Company::factory()->create(['is_trial' => true, 'status' => 'suspended', 'trial_ends_at' => now()->subDay()]);
    $user = User::factory()->create();
    expect(fn () => app(ActivateCompanyAfterTrialAction::class)->handle($user, $company))
        ->toThrow(AuthorizationException::class);
    expect($company->fresh()->status)->toBe('suspended')->and($company->fresh()->is_trial)->toBeTrue();
});

it('extends an expired trial through the screen using the company local end of day', function () {
    $company = Company::factory()->create(['is_trial' => true, 'status' => 'suspended', 'timezone' => 'America/Tijuana', 'trial_ends_at' => now()->subDay()]);
    $super = User::factory()->create(['global_role' => RoleKey::SUPER_ADMIN]);
    $date = now('America/Tijuana')->addDays(7)->format('Y-m-d');
    $this->actingAs($super);
    Volt::test('companies.index')->call('loadEditForm', $company->id)
        ->set('trialExtensionDate', $date)->call('extendTrial')->assertHasNoErrors()
        ->assertSet('editForm.status', 'active')->assertSet('trialExtensionDate', '');
    expect($company->fresh()->status)->toBe('active')->and($company->fresh()->is_trial)->toBeTrue()
        ->and($company->fresh()->trial_ends_at->timezone('America/Tijuana')->format('Y-m-d H:i:s'))->toBe($date.' 23:59:59');
    expect(app(SuspendExpiredTrialCompaniesAction::class)->handle())->toBe(0);
    $this->travelTo($company->fresh()->trial_ends_at->copy()->addSecond());
    expect(app(SuspendExpiredTrialCompaniesAction::class)->handle())->toBe(1);
    $this->travelBack();
});

it('rejects an extension by ordinary users, a shorter deadline and an extension of a converted client', function () {
    $company = Company::factory()->create(['is_trial' => true, 'trial_ends_at' => now()->addDays(10)]);
    $super = User::factory()->create(['global_role' => RoleKey::SUPER_ADMIN]);
    $user = User::factory()->create();
    $action = app(ExtendCompanyTrialAction::class);
    $date = now()->addDays(20)->format('Y-m-d');
    expect(fn () => $action->handle($user, $company, $date))->toThrow(AuthorizationException::class);
    foreach ([now()->subDay()->format('Y-m-d'), now()->addDay()->format('Y-m-d'), 'invalid'] as $invalid) {
        expect(fn () => $action->handle($super, $company, $invalid))->toThrow(ValidationException::class);
    }
    app(ActivateCompanyAfterTrialAction::class)->handle($super, $company);
    expect(fn () => $action->handle($super, $company, $date))->toThrow(ValidationException::class);
    expect($company->fresh()->is_trial)->toBeFalse();
});
