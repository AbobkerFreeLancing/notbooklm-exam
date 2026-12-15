<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إنشاء حساب — notbooklm-exam</title>
    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-[#F8F9FB] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/90 p-8 shadow-sm space-y-6">
        <div class="text-center space-y-3">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-[#EEF2FF] border border-indigo-200 flex items-center justify-center text-[#4F46E5]">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                    <path d="M8 7h8"/>
                    <path d="M8 11h6"/>
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">
                إنشاء حساب في <span class="font-tech text-[#4F46E5]" dir="ltr">notbooklm-exam</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500">
                ابدأ مسار الاستعداد للامتحان وإتقان المصطلحات العلمية بلغة الاختبار.
            </p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-3.5 py-2.5 text-sm bg-[#F8F9FB]"
                >
                @error('name')
                    <p class="text-xs font-semibold text-[#B91C1C] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    dir="ltr"
                    class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-3.5 py-2.5 text-sm font-tech bg-[#F8F9FB]"
                >
                @error('email')
                    <p class="text-xs font-semibold text-[#B91C1C] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">كلمة المرور</label>
                <input
                    type="password"
                    name="password"
                    required
                    dir="ltr"
                    class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-3.5 py-2.5 text-sm font-tech bg-[#F8F9FB]"
                >
                @error('password')
                    <p class="text-xs font-semibold text-[#B91C1C] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">تأكيد كلمة المرور</label>
                <input
                    type="password"
                    name="password_confirmation"
                    required
                    dir="ltr"
                    class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-3.5 py-2.5 text-sm font-tech bg-[#F8F9FB]"
                >
            </div>

            <button
                type="submit"
                class="w-full py-3 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm shadow-xs transition cursor-pointer"
            >
                إنشاء الحساب
            </button>
        </form>

        <p class="text-center text-xs text-slate-500">
            لديك حساب بالفعل؟
            <a href="{{ route('login') }}" class="text-[#4F46E5] font-bold hover:underline">تسجيل الدخول</a>
        </p>
    </div>
</body>
</html>
