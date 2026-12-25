<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_active_user_with_the_given_role(): void
    {
        $this->artisan('wms:create-user', [
            'email' => 'admin@example.com',
            'name' => 'Admin One',
            '--role' => 'admin',
        ])->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->password);
    }

    public function test_it_rejects_an_unknown_role(): void
    {
        $this->artisan('wms:create-user', [
            'email' => 'x@example.com',
            'name' => 'X',
            '--role' => 'superuser',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_it_rejects_a_duplicate_email(): void
    {
        User::create(['name' => 'Existing', 'email' => 'dup@example.com']);

        $this->artisan('wms:create-user', [
            'email' => 'dup@example.com',
            'name' => 'Another',
        ])->assertFailed();

        $this->assertSame(1, User::where('email', 'dup@example.com')->count());
    }
}