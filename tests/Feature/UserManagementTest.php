<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\MobileDeviceBinding;
use App\Models\Role;
use App\Models\User;
use App\Models\UserWorkerLink;
use App\Models\Worker;
use App\Support\RoleKey;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_company_manager_can_create_company_user(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openCreatePanel')
            ->set('form.name', 'Demo RH Usuario')
            ->set('form.email', 'nuevo.rh@veratime.local')
            ->set('form.password', 'Temporal123')
            ->set('form.role_key', RoleKey::RH_OPERATIVO)
            ->set('form.status', 'active')
            ->call('create')
            ->assertSee('Usuario creado');

        $user = User::query()->where('email', 'nuevo.rh@veratime.local')->firstOrFail();

        $this->assertTrue(Hash::check('Temporal123', $user->password));
        $this->assertSame(RoleKey::RH_OPERATIVO, $user->roleKeyForCompany($company));
        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_rh_admin_cannot_assign_admin_empresa_role(): void
    {
        [$company, $rh] = $this->companyUser(RoleKey::RH_ADMIN);

        $this->actingAs($rh)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->set('form.name', 'Admin no permitido')
            ->set('form.email', 'admin.no@veratime.local')
            ->set('form.password', 'Temporal123')
            ->set('form.role_key', RoleKey::ADMIN_EMPRESA)
            ->set('form.status', 'active')
            ->call('create')
            ->assertHasErrors(['form.role_key']);

        $this->assertDatabaseMissing('users', ['email' => 'admin.no@veratime.local']);
    }

    public function test_global_super_admin_can_create_company_admin_user_without_company_membership(): void
    {
        $company = Company::factory()->create(['status' => 'active']);
        $superAdmin = User::factory()->create([
            'status' => 'active',
            'global_role' => RoleKey::SUPER_ADMIN,
        ]);

        $this->actingAs($superAdmin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openCreatePanel')
            ->set('form.name', 'Admin Empresa Nuevo')
            ->set('form.email', 'admin.empresa.nuevo@veratime.local')
            ->set('form.password', 'Temporal123')
            ->set('form.role_key', RoleKey::ADMIN_EMPRESA)
            ->set('form.status', 'active')
            ->call('create')
            ->assertSee('Usuario creado');

        $user = User::query()->where('email', 'admin.empresa.nuevo@veratime.local')->firstOrFail();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->companies()->whereKey($company->id)->exists());
        $this->assertSame(RoleKey::ADMIN_EMPRESA, $user->roleKeyForCompany($company));
    }

    public function test_supervisor_cannot_access_user_management(): void
    {
        [$company, $supervisor] = $this->companyUser(RoleKey::SUPERVISOR);

        $this->actingAs($supervisor)->withSession(['current_company_id' => $company->id]);

        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_user_from_another_company_cannot_be_edited(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        [$otherCompany, $otherUser] = $this->companyUser(RoleKey::RH_ADMIN);

        $this->assertFalse($otherUser->belongsToCompany($company));
        $this->assertTrue($otherUser->belongsToCompany($otherCompany));

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        $this->expectException(ModelNotFoundException::class);

        Volt::test('users.index')->call('openEditPanel', $otherUser->id);
    }

    public function test_admin_can_reset_company_user_password(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        [, $target] = $this->companyUser(RoleKey::RH_ADMIN, $company);

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openEditPanel', $target->id)
            ->set('resetForm.password', 'NuevaTemporal123')
            ->call('resetPassword')
            ->assertSee('Contraseña actualizada');

        $this->assertTrue(Hash::check('NuevaTemporal123', $target->refresh()->password));
    }

    public function test_company_admin_can_suspend_membership_but_not_global_user(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        [, $target] = $this->companyUser(RoleKey::RH_OPERATIVO, $company);

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openEditPanel', $target->id)
            ->set('editForm.name', $target->name)
            ->set('editForm.role_key', RoleKey::RH_OPERATIVO)
            ->set('editForm.user_status', 'inactive')
            ->set('editForm.membership_status', 'inactive')
            ->call('update')
            ->assertSee('Usuario actualizado');

        $this->assertSame('active', $target->refresh()->status);
        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $target->id,
            'status' => 'inactive',
        ]);
    }

    public function test_inactive_company_membership_remains_visible_for_reactivation(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        $role = Role::query()->where('key', RoleKey::RH_OPERATIVO)->firstOrFail();
        $user = User::factory()->create([
            'name' => 'Usuario Reactivable',
            'status' => 'active',
        ]);

        $user->companies()->attach($company, [
            'role_id' => $role->id,
            'status' => 'inactive',
            'is_default' => false,
        ]);

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->assertSee('Usuario Reactivable')
            ->assertSee('Inactivo')
            ->call('openEditPanel', $user->id)
            ->set('editForm.membership_status', 'active')
            ->call('update')
            ->assertSee('Usuario actualizado');

        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_super_admin_can_suspend_global_user(): void
    {
        $company = Company::factory()->create(['status' => 'active']);
        [, $target] = $this->companyUser(RoleKey::ADMIN_EMPRESA, $company);
        $superAdmin = User::factory()->create([
            'status' => 'active',
            'global_role' => RoleKey::SUPER_ADMIN,
        ]);

        $this->actingAs($superAdmin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openEditPanel', $target->id)
            ->set('editForm.name', $target->name)
            ->set('editForm.role_key', RoleKey::ADMIN_EMPRESA)
            ->set('editForm.user_status', 'inactive')
            ->set('editForm.membership_status', 'active')
            ->call('update')
            ->assertSee('Usuario actualizado');

        $this->assertSame('inactive', $target->refresh()->status);
        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $target->id,
            'status' => 'active',
        ]);
    }

    public function test_inactive_membership_blocks_only_that_company(): void
    {
        $role = Role::query()->where('key', RoleKey::RH_OPERATIVO)->firstOrFail();
        $firstCompany = Company::factory()->create(['status' => 'active']);
        $secondCompany = Company::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['status' => 'active']);

        $user->companies()->attach($firstCompany, [
            'role_id' => $role->id,
            'status' => 'inactive',
            'is_default' => true,
        ]);
        $user->companies()->attach($secondCompany, [
            'role_id' => $role->id,
            'status' => 'active',
            'is_default' => false,
        ]);

        $this->assertFalse($user->activeCompanies()->whereKey($firstCompany->id)->exists());
        $this->assertTrue($user->activeCompanies()->whereKey($secondCompany->id)->exists());
        $this->assertSame($secondCompany->id, $user->defaultCompany()?->id);
    }

    public function test_company_admin_can_generate_a_mobile_link_code_from_edit_user(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        [, $target] = $this->companyUser(RoleKey::RH_OPERATIVO, $company);
        $worker = Worker::factory()->for($company)->create();

        UserWorkerLink::query()->create([
            'company_id' => $company->id,
            'user_id' => $target->id,
            'worker_id' => $worker->id,
            'status' => 'active',
        ]);

        MobileDeviceBinding::factory()
            ->for($company)
            ->for($target)
            ->for($worker)
            ->create([
                'device_name' => 'Teléfono de prueba',
                'activated_at' => now(),
            ]);

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);

        Volt::test('users.index')
            ->call('openEditPanel', $target->id)
            ->assertSee('Teléfono de prueba')
            ->assertSee('Autorizado')
            ->call('authorizeMobileDevice')
            ->assertHasNoErrors()
            ->assertSee('Código de vinculación móvil generado')
            ->call('closeEditPanel')
            ->assertSet('mobileDeviceBindingAuthorizationCode', null);

        $this->assertDatabaseHas('mobile_device_binding_authorizations', [
            'company_id' => $company->id,
            'user_id' => $target->id,
            'worker_id' => $worker->id,
        ]);
    }

    public function test_superadmin_can_issue_and_revoke_a_demo_code_from_edit_user(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        $admin->forceFill(['global_role' => RoleKey::SUPER_ADMIN])->save();
        [, $target] = $this->companyUser(RoleKey::RH_OPERATIVO, $company);
        $worker = Worker::factory()->for($company)->create();
        UserWorkerLink::create([
            'company_id' => $company->id, 'user_id' => $target->id,
            'worker_id' => $worker->id, 'status' => 'active',
        ]);
        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);
        Volt::test('users.index')
            ->call('openEditPanel', $target->id)
            ->assertSee('Generar código demo reutilizable')
            ->call('authorizeMobileDevice', true)
            ->assertHasNoErrors()
            ->assertSee('Código demo generado.')
            ->call('revokeReviewCode')
            ->assertHasNoErrors()
            ->assertSet('mobileDeviceBindingAuthorizationCode', null)
            ->assertSee('Código demo revocado.');
        $this->assertDatabaseHas('mobile_device_binding_authorizations', [
            'user_id' => $target->id, 'expires_at' => null, 'review_slot' => null, 'status' => 'revoked',
        ]);
    }

    public function test_manager_can_remove_only_revoked_devices_from_the_user_list(): void
    {
        [$company, $admin] = $this->companyUser(RoleKey::ADMIN_EMPRESA);
        [, $target] = $this->companyUser(RoleKey::RH_OPERATIVO, $company);
        $worker = Worker::factory()->for($company)->create();
        UserWorkerLink::create([
            'company_id' => $company->id, 'user_id' => $target->id,
            'worker_id' => $worker->id, 'status' => 'active',
        ]);
        $active = MobileDeviceBinding::factory()->for($company)->for($target)->for($worker)
            ->create(['device_name' => 'Telefono activo']);
        $revoked = MobileDeviceBinding::factory()->for($company)->for($target)->for($worker)
            ->create(['device_name' => 'Telefono anterior', 'status' => 'revoked', 'revoked_at' => now()]);
        $this->actingAs($admin)->withSession(['current_company_id' => $company->id]);
        $component = Volt::test('users.index')->call('openEditPanel', $target->id)
            ->assertSee('Telefono anterior')->assertSee('Eliminar de la lista');
        $component->call('archiveMobileDevice', $active->id)->assertHasErrors('linkedWorkerId');
        $component->call('archiveMobileDevice', $revoked->id)->assertHasNoErrors()
            ->assertDontSee('Telefono anterior')->assertSee('Telefono activo');
        $this->assertNotNull($revoked->refresh()->archived_at);
        $this->assertSame('revoked', $revoked->status);
        $this->assertNull($active->refresh()->archived_at);
        $this->assertDatabaseHas('mobile_device_bindings', ['id' => $revoked->id]);
    }

    /**
     * @return array{0: Company, 1: User}
     */
    private function companyUser(string $roleKey, ?Company $company = null): array
    {
        $role = Role::query()->where('key', $roleKey)->firstOrFail();
        $company ??= Company::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['status' => 'active']);

        $user->companies()->attach($company, [
            'role_id' => $role->id,
            'status' => 'active',
            'is_default' => true,
        ]);

        return [$company, $user];
    }
}
