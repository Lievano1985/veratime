<?php

use App\Domains\Integrations\Actions\IssueCompanyApiTokenAction;
use App\Domains\Tenancy\Support\CurrentCompany;
use App\Domains\TimeRecords\Actions\DismissMobileMarkingCaptureAction;
use App\Models\Company;
use App\Models\CustomerAccount;
use App\Models\MobileMarkingPolicy;
use App\Models\MobileOfflineMarkingCapture;
use App\Models\User;
use App\Models\UserWorkerLink;
use App\Models\Worker;
use App\Support\RoleKey;
use Database\Seeders\ProductSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Volt;

function onlineReviewContext(): array
{
    $account = CustomerAccount::factory()->create();
    $company = Company::factory()->create(['customer_account_id' => $account->id]);
    $user = User::factory()->create(['global_role' => RoleKey::SUPER_ADMIN]);
    $worker = Worker::factory()->for($company)->create();
    UserWorkerLink::create(['company_id' => $company->id, 'user_id' => $user->id, 'worker_id' => $worker->id, 'status' => 'active']);
    $token = app(IssueCompanyApiTokenAction::class)->handle($user, $company, 'online-review-test', ['self:read', 'self:write'])->plainTextToken;
    MobileMarkingPolicy::factory()->for($company)->active()->create();

    return [$company, $user, $worker, $token];
}

beforeEach(function () {
    $this->seed(ProductSeeder::class);
    $this->freezeTime();
});

it('preserves an expired online attempt once with original evidence and conflicts on modified retries', function () {
    [$company, $user, $worker, $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $body = ['event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(), 'timezone' => 'America/Mexico_City',
        'security' => ['time_reference_id' => $reference['id'], 'signature' => 'original-signature-for-evidence']];
    $this->travel(6)->minutes();
    $response = $this->withToken($token)->withHeader('Idempotency-Key', 'online-expired-1')
        ->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202)
        ->assertJsonPath('data.status', 'pending_review')->assertJsonPath('data.review_reason', 'time_unverifiable')
        ->assertJsonPath('data.retryable', false)->assertJsonPath('data.retain_local', true)->assertJsonPath('data.capture_mode', 'online');
    $capture = MobileOfflineMarkingCapture::sole();
    expect($capture->company_id)->toBe($company->id)->and($capture->user_id)->toBe($user->id)
        ->and($capture->worker_id)->toBe($worker->id)->and($capture->occurred_at_raw)->toBe($body['occurred_at'])
        ->and($capture->signature)->toBe('original-signature-for-evidence')
        ->and($capture->time_reference_public_id)->toBe($reference['id'])
        ->and($capture->trace_id)->toBe($response->json('meta.trace_id'))
        ->and($capture->original_payload['security'])->toBe($body['security']);
    $this->assertDatabaseCount('time_events', 0);
    $this->assertDatabaseCount('personal_time_event_submissions', 0);
    $this->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202);
    $this->postJson('/api/v1/time/me/time-events', [...$body, 'event_type' => 'clock_out'])
        ->assertUnprocessable()->assertJsonPath('error.code', 'idempotency_conflict');
    MobileMarkingPolicy::where('company_id', $company->id)->update(['status' => 'inactive']);
    $this->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202);
    $this->assertDatabaseCount('mobile_offline_marking_captures', 1);
    $this->assertDatabaseCount('time_events', 0);
    expect($capture->fresh()->original_payload)->toBe($capture->original_payload);
});

it('processes later valid events in a batch even when the first needs review', function () {
    [, , , $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $expired = ['client_event_id' => 'batch-pending-1', 'event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(),
        'security' => ['time_reference_id' => $reference['id']]];
    $this->travel(6)->minutes();
    $fresh = $this->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $valid = ['client_event_id' => 'batch-valid-1', 'event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(),
        'security' => ['time_reference_id' => $fresh['id']]];
    $this->postJson('/api/v1/time/me/time-events/sync', ['events' => [$expired, $valid]])->assertOk()
        ->assertJsonPath('data.0.status', 'pending_review')->assertJsonPath('data.0.retryable', false)
        ->assertJsonPath('data.1.status', 'accepted')->assertJsonPath('meta.accepted', 1)->assertJsonPath('meta.pending_review', 1);
    $this->travel(6)->minutes();
    $this->postJson('/api/v1/time/me/time-events/sync', ['events' => [$expired, $valid]])->assertOk()
        ->assertJsonPath('data.0.status', 'pending_review')->assertJsonPath('data.1.status', 'already_registered');
    $this->assertDatabaseCount('time_events', 1);
    $this->assertDatabaseCount('mobile_offline_marking_captures', 1);
});

it('isolates review evidence across companies even if the client sends another tenants reference', function () {
    [$firstCompany, , , $firstToken] = onlineReviewContext();
    $reference = $this->withToken($firstToken)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    [$secondCompany, , , $secondToken] = onlineReviewContext();
    app('auth')->forgetGuards();
    $body = ['event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(), 'security' => ['time_reference_id' => $reference['id']]];
    $this->withToken($secondToken)->withHeader('Idempotency-Key', 'same-key-two-tenants')
        ->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202);
    $capture = MobileOfflineMarkingCapture::sole();
    expect($capture->company_id)->toBe($secondCompany->id)->and($capture->mobile_marking_policy_id)->toBeNull()
        ->and($capture->policy_snapshot)->toBeNull();
    expect(MobileOfflineMarkingCapture::where('company_id', $firstCompany->id)->count())->toBe(0);
    app('auth')->forgetGuards();
    $this->withToken($firstToken)->postJson('/api/v1/time/me/time-events', $body)->assertCreated();
    $this->assertDatabaseCount('time_events', 1);
});

it('shows online and offline attempts in the same company-scoped review tray', function () {
    [$company, $user, $worker, $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $body = ['event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(), 'security' => ['time_reference_id' => $reference['id']]];
    $this->travel(6)->minutes();
    $this->withHeader('Idempotency-Key', 'online-visible-in-tray')->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202);
    $online = MobileOfflineMarkingCapture::sole();
    $offline = $online->replicate();
    $offline->fill(['client_event_id' => 'offline-visible-in-tray', 'capture_mode' => 'offline', 'review_reason' => 'monotonic_clock_invalid'])->save();
    $otherCompany = Company::factory()->create();
    $otherWorker = Worker::factory()->for($otherCompany)->create(['full_name' => 'FOREIGN REVIEW PERSON']);
    $foreign = $online->replicate();
    $foreign->fill(['company_id' => $otherCompany->id, 'worker_id' => $otherWorker->id, 'client_event_id' => 'foreign-hidden'])->save();
    $this->actingAs($user);
    $this->mock(CurrentCompany::class)->shouldReceive('get')->andReturn($company);
    Volt::test('company-settings.index')->set('activeTab', 'mobile-marking')
        ->assertSee('Marcajes móviles pendientes de revisión')->assertSee('Con conexión')->assertSee('Sin conexión')
        ->assertSee('Referencia de hora vencida o no verificable')->assertDontSee('FOREIGN REVIEW PERSON');
});

it('keeps a dismissed attempt out of review and returns a terminal result on individual and batch retries', function (bool $offline) {
    [$company, $user, , $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $body = ['event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(),
        'security' => $offline ? ['offline_authorization_id' => (string) Str::uuid()] : ['time_reference_id' => $reference['id']]];
    $this->travel(6)->minutes();
    $this->withToken($token)->withHeader('Idempotency-Key', 'dismissed-retry-1')
        ->postJson('/api/v1/time/me/time-events', $body)->assertStatus(202);
    $capture = MobileOfflineMarkingCapture::sole();
    app(DismissMobileMarkingCaptureAction::class)->handle($company, $user, $capture->id);
    expect($capture->fresh()->status)->toBe(MobileOfflineMarkingCapture::STATUS_DISMISSED)
        ->and($capture->fresh()->dismissed_by_user_id)->toBe($user->id)
        ->and($capture->fresh()->dismissed_at)->not->toBeNull()
        ->and($capture->fresh()->original_payload)->toBe($capture->original_payload);
    $this->postJson('/api/v1/time/me/time-events', $body)->assertUnprocessable()
        ->assertJsonPath('error.code', 'capture_dismissed_by_rh')->assertJsonPath('error.retryable', false);
    $this->postJson('/api/v1/time/me/time-events/sync', ['events' => [[...$body, 'client_event_id' => 'dismissed-retry-1']]])
        ->assertOk()->assertJsonPath('data.0.status', 'rejected')->assertJsonPath('data.0.error_code', 'capture_dismissed_by_rh')
        ->assertJsonPath('meta.pending_review', 0);
    $this->assertDatabaseCount('mobile_offline_marking_captures', 1);
    $this->assertDatabaseCount('time_events', 0);
})->with(['online' => false, 'offline' => true]);

it('removes a pending attempt from the tray only after confirming in the system modal', function () {
    [$company, $user, , $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $this->travel(6)->minutes();
    $this->withHeader('Idempotency-Key', 'dismiss-ui-1')->postJson('/api/v1/time/me/time-events', [
        'event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(), 'security' => ['time_reference_id' => $reference['id']],
    ])->assertStatus(202);
    $capture = MobileOfflineMarkingCapture::sole();
    $this->actingAs($user);
    $this->mock(CurrentCompany::class)->shouldReceive('get')->andReturn($company);
    Volt::test('company-settings.index')->set('activeTab', 'mobile-marking')
        ->call('confirmDismissCapture', $capture->id)->assertSet('showDismissCaptureConfirmation', true)
        ->assertSee('Descartar intento de marcaje')
        ->assertViewHas('pendingOfflineMarkingCaptures', fn ($rows) => $rows->count() === 1)
        ->call('dismissCapture')->assertHasNoErrors()->assertSet('showDismissCaptureConfirmation', false)
        ->assertViewHas('pendingOfflineMarkingCaptures', fn ($rows) => $rows->isEmpty());
    expect($capture->fresh()->dismissed_by_user_id)->toBe($user->id);
});

it('blocks unauthorized dismissal, cross-tenant targets and accepted captures', function () {
    [$company, $user, $worker, $token] = onlineReviewContext();
    $reference = $this->withToken($token)->getJson('/api/v1/time/me/marking-security')->assertOk()->json('data.time_reference');
    $this->travel(6)->minutes();
    $this->withHeader('Idempotency-Key', 'dismiss-guard-1')->postJson('/api/v1/time/me/time-events', [
        'event_type' => 'clock_in', 'occurred_at' => now()->toIso8601String(), 'security' => ['time_reference_id' => $reference['id']],
    ])->assertStatus(202);
    $capture = MobileOfflineMarkingCapture::sole();
    $action = app(DismissMobileMarkingCaptureAction::class);
    expect(fn () => $action->handle($company, User::factory()->create(), $capture->id))->toThrow(AuthorizationException::class);
    $other = Company::factory()->create();
    expect(fn () => $action->handle($other, $user, $capture->id))->toThrow(ModelNotFoundException::class);
    $capture->update(['status' => MobileOfflineMarkingCapture::STATUS_ACCEPTED]);
    expect(fn () => $action->handle($company, $user, $capture->id))->toThrow(ValidationException::class);
    expect($capture->fresh()->dismissed_at)->toBeNull();
});
