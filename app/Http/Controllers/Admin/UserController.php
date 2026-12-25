<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ROLES = ['viewer', 'operator', 'manager', 'admin'];

    public function index(): View
    {
        $users = User::query()
            ->orderBy('email')
            ->paginate(20);

        return view('admin.users.index', [
            'users' => $users,
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);

        $email = strtolower(trim($validated['email']));

        $user = (new User())->forceFill([
            'name' => $validated['name'] ?: strstr($email, '@', true) ?: $email,
            'email' => $email,
            'password' => null,
            'role' => $validated['role'],
            'is_active' => true,
        ]);
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('status', "เพิ่มอีเมล {$email} เรียบร้อยแล้ว");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(self::ROLES)],
            'is_active' => ['required', 'boolean'],
        ]);

        $actor = $request->user();
        $nextRole = $validated['role'];
        $nextActive = (bool) $validated['is_active'];

        // กันแอดมินปิดบัญชีหรือลดสิทธิ์ตัวเอง
        if ($actor && $actor->is($user)) {
            if (! $nextActive) {
                return back()->withErrors(['user' => 'ไม่สามารถปิดใช้งานบัญชีของตัวเองได้']);
            }
            if ($user->role === 'admin' && $nextRole !== 'admin') {
                return back()->withErrors(['user' => 'ไม่สามารถลดบทบาทแอดมินของตัวเองได้']);
            }
        }

        DB::transaction(function () use ($user, $nextRole, $nextActive): void {
            $user->refresh();

            $currentlyProtectedAdmin = $user->role === 'admin' && $user->is_active;
            $willRemainActiveAdmin = $nextRole === 'admin' && $nextActive;

            if ($currentlyProtectedAdmin && ! $willRemainActiveAdmin) {
                $otherActiveAdmins = User::query()
                    ->where('role', 'admin')
                    ->where('is_active', true)
                    ->whereKeyNot($user->getKey())
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    abort(422, 'ต้องมีผู้ดูแลระบบที่เปิดใช้งานอยู่อย่างน้อย 1 บัญชี');
                }
            }

            $user->forceFill([
                'role' => $nextRole,
                'is_active' => $nextActive,
            ])->save();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "อัปเดตบัญชี {$user->email} เรียบร้อยแล้ว");
    }
}