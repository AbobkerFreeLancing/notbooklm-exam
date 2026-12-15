<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'DataLingo — تعلّم مصطلحات قواعد البيانات' }}</title>

    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Desktop Sidebar --}}
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 lg:right-0 bg-white border-l border-slate-200 px-4 py-6 z-30">
            <a href="{{ route('learn') }}" class="flex items-center gap-3 px-3 mb-8">
                <div class="w-10 h-10 rounded-2xl bg-emerald-500 border-b-4 border-emerald-700 flex items-center justify-center text-white font-black text-xl shadow-sm">
                    D
                </div>
                <div>
                    <span class="block text-xl font-black tracking-tight text-emerald-600">DataLingo</span>
                    <span class="block text-xs font-semibold text-slate-400">قواعد البيانات التفاعلية</span>
                </div>
            </a>

            <nav class="flex-1 space-y-2">
                <a href="{{ route('learn') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold transition {{ request()->routeIs('learn') ? 'bg-sky-50 text-sky-600 border-2 border-sky-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="text-xl">🗺️</span>
                    <span>المسار التعليمي</span>
                </a>

                <a href="{{ route('review') }}"
                   class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold transition {{ request()->routeIs('review') ? 'bg-amber-50 text-amber-600 border-2 border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-3">
                        <span class="text-xl">🧠</span>
                        <span>المراجعة الذكية</span>
                    </span>
                    <livewire:review-badge />
                </a>

                <a href="{{ route('glossary') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold transition {{ request()->routeIs('glossary') ? 'bg-violet-50 text-violet-600 border-2 border-violet-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="text-xl">📖</span>
                    <span>قاموس المصطلحات</span>
                </a>

                <a href="{{ route('admin.lectures.import') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold transition {{ request()->routeIs('admin.lectures.import') ? 'bg-emerald-50 text-emerald-700 border-2 border-emerald-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="text-xl">📥</span>
                    <span>استيراد المحاضرات</span>
                </a>

                <a href="{{ route('profile') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold transition {{ request()->routeIs('profile') ? 'bg-sky-50 text-sky-700 border-2 border-sky-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="text-xl">👤</span>
                    <span>ملفي وإحصائياتي</span>
                </a>
            </nav>

            @auth
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <div class="px-3">
                        <p class="text-sm font-bold text-slate-700 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-400 truncate font-tech" dir="ltr">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-right px-4 py-2.5 rounded-xl text-sm font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                            تسجيل الخروج
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 lg:pr-64 flex flex-col min-h-screen pb-20 lg:pb-8">
            {{-- Top Stats Header --}}
            <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 py-3">
                <div class="max-w-4xl mx-auto flex items-center justify-between gap-4">
                    <a href="{{ route('learn') }}" class="lg:hidden flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 border-b-2 border-emerald-700 flex items-center justify-center text-white font-black text-sm">
                            D
                        </div>
                        <span class="font-black text-emerald-600">DataLingo</span>
                    </a>

                    <div class="flex-1">
                        @auth
                            <livewire:top-stats-bar />
                        @endauth
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-6">
                {{ $slot }}
            </main>
        </div>

        {{-- Mobile Bottom Navigation --}}
        @auth
            <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 px-4 py-2 flex items-center justify-around z-30">
                <a href="{{ route('learn') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 rounded-xl {{ request()->routeIs('learn') ? 'text-sky-600 font-extrabold' : 'text-slate-500 font-semibold' }}">
                    <span class="text-xl">🗺️</span>
                    <span class="text-xs">المسار</span>
                </a>
                <a href="{{ route('review') }}" class="relative flex flex-col items-center gap-0.5 px-3 py-1 rounded-xl {{ request()->routeIs('review') ? 'text-amber-600 font-extrabold' : 'text-slate-500 font-semibold' }}">
                    <span class="text-xl">🧠</span>
                    <span class="text-xs">المراجعة</span>
                    <span class="absolute -top-1 left-0">
                        <livewire:review-badge />
                    </span>
                </a>
                <a href="{{ route('glossary') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 rounded-xl {{ request()->routeIs('glossary') ? 'text-violet-600 font-extrabold' : 'text-slate-500 font-semibold' }}">
                    <span class="text-xl">📖</span>
                    <span class="text-xs">القاموس</span>
                </a>
                <a href="{{ route('profile') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 rounded-xl {{ request()->routeIs('profile') ? 'text-sky-600 font-extrabold' : 'text-slate-500 font-semibold' }}">
                    <span class="text-xl">👤</span>
                    <span class="text-xs">ملفي</span>
                </a>
            </nav>
        @endauth
    </div>

    @include('partials.app-scripts')
</body>
</html>
