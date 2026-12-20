<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันรหัส — WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center">
    <div class="bg-white rounded-xl shadow p-8 w-full max-w-sm">
        <h1 class="text-xl font-bold text-slate-800">กรอกรหัส 6 หลัก</h1>
        <p class="text-sm text-slate-500 mt-2">
            ถ้าอีเมล <b>{{ $email }}</b> ลงทะเบียนไว้ เราได้ส่งรหัสไปให้แล้ว (ใช้ได้ 10 นาที)
        </p>

        <form method="POST" action="{{ route('login.verify') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700">รหัส</label>
                <input id="code" type="text" name="code" inputmode="numeric"
                       autocomplete="one-time-code" maxlength="6" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-2xl tracking-widest">
                @error('code')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit"
                    class="w-full rounded-lg bg-emerald-600 text-white py-2 font-medium hover:bg-emerald-700">
                ยืนยัน
            </button>
        </form>

        <a href="{{ route('login') }}" class="block text-center text-sm text-slate-500 mt-4 hover:underline">
            เปลี่ยนอีเมล
        </a>
    </div>
</body>
</html>