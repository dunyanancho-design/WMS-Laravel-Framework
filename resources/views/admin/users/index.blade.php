<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>จัดการผู้ใช้งาน - Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <x-navbar />

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">จัดการผู้ใช้งาน (Allowed Emails)</h1>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ฟอร์มเพิ่มอีเมลที่อนุญาต --}}
        <form method="POST" action="{{ route('admin.users.store') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-4">
            @csrf
            <input
                type="text"
                name="name"
                value="{{ old('name') }}"
                placeholder="ชื่อ (ไม่บังคับ)"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
            <input
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="name@example.com"
                required
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
            <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role', 'viewer') === $role)>{{ $role }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                เพิ่มผู้ใช้
            </button>
        </form>

        {{-- ตารางรายชื่อผู้ใช้ --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">อีเมล</th>
                        <th class="px-4 py-3 font-medium">ชื่อ</th>
                        <th class="px-4 py-3 font-medium">บทบาท / สถานะ</th>
                        <th class="px-4 py-3 font-medium">บันทึก</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->name }}</td>
                            <td class="px-4 py-3">
                                <form id="update-user-{{ $user->id }}" method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected($user->role === $role)>{{ $role }}</option>
                                        @endforeach
                                    </select>
                                    <select name="is_active" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <option value="1" @selected($user->is_active)>เปิดใช้งาน</option>
                                        <option value="0" @selected(! $user->is_active)>ปิดใช้งาน</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    type="submit"
                                    form="update-user-{{ $user->id }}"
                                    class="rounded-lg border border-slate-300 px-3 py-1 text-sm hover:bg-slate-50"
                                >
                                    อัปเดต
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            {{ $users->links() }}
        </div>
    </main>
</body>
</html>