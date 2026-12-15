<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إنشاء حساب — DataLingo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl border-2 border-slate-200 p-8 shadow-sm space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500 border-b-4 border-emerald-700 flex items-center justify-center text-white font-black text-2xl">
                D
            </div>
            <h1 class="text-2xl font-black text-slate-800">إنشاء حساب جديد</h1>
            <p class="text-sm text-slate-500 font-semibold">ابدأ رحلتك التفاعلية في تعلم قواعد البيانات</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">الاسم</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full rounded-2xl border-2 border-slate-200 focus:border-emerald-500 focus:outline-none px-4 py-3 text-sm font-semibold"
                >
                @error('name')
                    <p class="text-xs font-bold text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    dir="ltr"
                    class="w-full rounded-2xl border-2 border-slate-200 focus:border-emerald-500 focus:outline-none px-4 py-3 text-sm font-tech"
                >
                @error('email')
                    <p class="text-xs font-bold text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">كلمة المرور</label>
                <input
                    type="password"
                    name="password"
                    required
                    dir="ltr"
                    class="w-full rounded-2xl border-2 border-slate-200 focus:border-emerald-500 focus:outline-none px-4 py-3 text-sm font-tech"
                >
                @error('password')
                    <p class="text-xs font-bold text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">تأكيد كلمة المرور</label>
                <input
                    type="password"
                    name="password_confirmation"
                    required
                    dir="ltr"
                    class="w-full rounded-2xl border-2 border-slate-200 focus:border-emerald-500 focus:outline-none px-4 py-3 text-sm font-tech"
                >
            </div>

            <button
                type="submit"
                class="w-full py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black text-base transition cursor-pointer"
            >
                إنشاء الحساب
            </button>
        </form>

        <p class="text-center text-xs font-bold text-slate-500">
            لديك حساب بالفعل؟
            <a href="{{ route('login') }}" class="text-emerald-600 hover:underline">تسجيل الدخول</a>
        </p>
    </div>
</body>
</html>
