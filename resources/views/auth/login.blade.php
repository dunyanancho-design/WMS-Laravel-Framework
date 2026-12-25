<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ — WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center">
    <div class="bg-white rounded-xl shadow p-8 w-full max-w-sm">
        <h1 class="text-xl font-bold text-slate-800">เข้าสู่ระบบ WMS</h1>
        <p class="text-sm text-slate-500 mt-2">กรอกอีเมลเพื่อรับรหัสเข้าสู่ระบบ 6 หลัก</p>

        <form method="POST" action="{{ route('login.send') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">อีเมล</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('email')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit"
                    class="w-full rounded-lg bg-emerald-600 text-white py-2 font-medium hover:bg-emerald-700">
                ส่งรหัสเข้าสู่ระบบ
            </button>
        </form>
    </div>
</body>
</html>