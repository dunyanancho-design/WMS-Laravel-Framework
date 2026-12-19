<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_application_pages_require_login(): void
    {
        $pages = [
            '/', '/inbound', '/outbound', '/transfer-adjust',
            '/inventory', '/movements', '/labels', '/master',
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/login');
        }
    }

    public function test_login_page_is_public(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_signed_in_user_can_open_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk();
    }
}