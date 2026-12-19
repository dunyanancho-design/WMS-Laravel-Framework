<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_defaults_to_active_viewer_without_password(): void
    {
        $user = User::create(['name' => 'Tester', 'email' => 'tester@example.com']);
        $user->refresh();

        $this->assertTrue($user->is_active);
        $this->assertSame('viewer', $user->role);
        $this->assertNull($user->password);
        $this->assertNull($user->google_id);
    }

    public function test_role_and_active_flag_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'role' => 'admin',
            'is_active' => false,
        ]);
        $user->refresh();

        $this->assertSame('viewer', $user->role);
        $this->assertTrue($user->is_active);
    }
}