<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeAuthenticationActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_actions_on_the_welcome_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertDontSee('Cerrar sesión');
    }

    public function test_authenticated_user_sees_logout_actions_on_the_welcome_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Cerrar sesión')
            ->assertDontSee('Iniciar sesión');
    }

    public function test_store_buttons_offer_access_requests_when_listings_are_not_configured(): void
    {
        config()->set('services.checapp.app_store_url', null);
        config()->set('services.checapp.google_play_url', null);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Solicitar acceso a Vera ChecApp para iOS')
            ->assertSee('Solicitar acceso a Vera ChecApp para Android')
            ->assertDontSee('Descargar Vera ChecApp en App Store')
            ->assertDontSee('Descargar Vera ChecApp en Google Play');
    }

    public function test_store_buttons_link_to_the_configured_listings(): void
    {
        config()->set('services.checapp.app_store_url', 'https://apps.apple.com/app/id123456789');
        config()->set('services.checapp.google_play_url', 'https://play.google.com/store/apps/details?id=test.checapp');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="https://apps.apple.com/app/id123456789"', false)
            ->assertSee('href="https://play.google.com/store/apps/details?id=test.checapp"', false)
            ->assertSee('Descargar Vera ChecApp en App Store')
            ->assertSee('Descargar Vera ChecApp en Google Play')
            ->assertDontSee('Solicitar acceso a Vera ChecApp para');
    }
}
