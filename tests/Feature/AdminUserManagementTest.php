<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'viewer', bool $isActive = true, ?string $email = null): User
    {
        return User::factory()->create([
            'name' => ucfirst($role) . ' User',
            'email' => $email ?? ($role . '+' . uniqid() . '@example.com'),
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    public function test_non_admin_cannot_access_admin_user_management_routes(): void
    {
        $viewer = $this->makeUser('viewer', true);
        $target = $this->makeUser('viewer', true);

        $this->actingAs($viewer)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'new@example.com',
                'role' => 'viewer',
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('admin.users.update', $target), [
                'role' => 'operator',
                'is_active' => 1,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_create_allowed_user_with_normalized_email(): void
    {
        $admin = $this->makeUser('admin', true);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Warehouse Operator',
                'email' => '  OPERATOR@EXAMPLE.COM ',
                'role' => 'operator',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'operator@example.com',
            'role' => 'operator',
            'is_active' => 1,
        ]);
    }

    public function test_admin_can_update_other_user_role_and_status(): void
    {
        $admin = $this->makeUser('admin', true);
        $target = $this->makeUser('viewer', true);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $target), [
                'role' => 'operator',
                'is_active' => 0,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('operator', $target->role);
        $this->assertFalse((bool) $target->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = $this->makeUser('admin', true);
        $this->makeUser('admin', true);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'role' => 'viewer',
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('user');

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue((bool) $admin->is_active);
    }

    public function test_cannot_deactivate_or_demote_last_active_admin(): void
    {
        $soloAdmin = $this->makeUser('admin', true);
        $secondAdmin = $this->makeUser('admin', true);

        // ลดสิทธิ์ secondAdmin เป็น viewer แต่ยังเปิดใช้งานอยู่ จึงไม่ถูก EnsureUserIsActive บล็อก
        $this->actingAs($soloAdmin)
            ->patch(route('admin.users.update', $secondAdmin), [
                'role' => 'viewer',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        // soloAdmin เป็นแอดมินที่เปิดใช้งานอยู่คนสุดท้าย พยายามลดสิทธิ์/ปิดตัวเองต้องถูกบล็อก
        $this->actingAs($soloAdmin->fresh())
            ->patch(route('admin.users.update', $soloAdmin), [
                'role' => 'viewer',
                'is_active' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('user');

        $this->assertSame(
            1,
            User::query()->where('role', 'admin')->where('is_active', true)->count()
        );
    }

    public function test_inactive_user_is_logged_out_on_next_request(): void
    {
        $user = $this->makeUser('viewer', true);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}