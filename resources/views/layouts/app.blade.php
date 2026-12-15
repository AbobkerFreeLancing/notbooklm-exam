<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'notbooklm-exam — امتداد اختبارات وتعلم المصطلحات الحديثة' }}</title>

    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-[#F8F9FB] text-slate-900 antialiased overflow-x-clip">
    <div class="min-h-screen flex flex-col lg:flex-row overflow-x-clip">
        {{-- Desktop Sidebar (Google NotebookLM Academic Style) --}}
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 lg:right-0 bg-white border-l border-slate-200/90 px-4 py-5 z-30">
            <a href="{{ route('learn') }}" class="flex items-center gap-3 px-2.5 py-2 mb-6 rounded-2xl hover:bg-slate-50 transition">
                <div class="w-9 h-9 rounded-xl bg-[#EEF2FF] border border-indigo-200 flex items-center justify-center text-[#4F46E5] shrink-0">
                    {{-- Notebook / Sources Icon --}}
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        <path d="M8 7h8"/>
                        <path d="M8 11h6"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="block text-base font-extrabold tracking-tight text-slate-900 font-tech truncate" dir="ltr">DataLingo</span>
                    <span class="block text-[11px] font-semibold text-slate-500 truncate">notbooklm-exam &bull; مسار الامتحان</span>
                </div>
            </a>

            <div class="px-2.5 mb-2 text-[11px] font-bold text-slate-400 tracking-wide">
                مساحة الدراسة
            </div>

            <nav class="flex-1 space-y-1">
                <a href="{{ route('learn') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('learn') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="6" cy="19" r="3"/>
                        <path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/>
                        <circle cx="18" cy="5" r="3"/>
                    </svg>
                    <span>مسار الامتحان</span>
                </a>

                <a href="{{ route('review') }}"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('review') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                            <path d="M9 18h6"/>
                            <path d="M10 22h4"/>
                        </svg>
                        <span>المراجعة الذكية</span>
                    </span>
                    <livewire:review-badge />
                </a>

                <a href="{{ route('glossary') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('glossary') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                    <span>قاموس المصطلحات</span>
                </a>

                <a href="{{ route('admin.lectures.import') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('admin.lectures.import') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <line x1="9" y1="15" x2="15" y2="15"/>
                    </svg>
                    <span>استيراد المحاضرات</span>
                </a>

                <a href="{{ route('profile') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('profile') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span>ملفي وإحصائياتي</span>
                </a>

                <div class="pt-3 mt-3 border-t border-slate-200/80">
                    <p class="px-3.5 pb-1.5 text-[11px] font-bold tracking-wide text-slate-400">التحديات والأنشطة</p>
                    <div class="space-y-1">
                        <a href="{{ route('stories') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('stories') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                            <span>قصص أكاديمية</span>
                        </a>
                        <a href="{{ route('match-madness') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('match-madness') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                            </svg>
                            <span>المطابقة السريعة</span>
                        </a>
                        <a href="{{ route('roleplay') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('roleplay') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <span>المحادثة الذكية</span>
                        </a>
                        <a href="{{ route('adventures') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('adventures') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                            </svg>
                            <span>الألعاب المصغرة</span>
                        </a>
                        <a href="{{ route('radio') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('radio') ? 'bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/>
                                <path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/>
                                <circle cx="12" cy="12" r="2"/>
                                <path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/>
                                <path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>
                            </svg>
                            <span>الراديو والبودكاست</span>
                        </a>
                    </div>
                </div>
            </nav>

            @auth
                <div class="pt-4 border-t border-slate-200/80 space-y-2.5">
                    <div class="px-2.5 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-xs font-bold text-slate-700 shrink-0">
                            {{ mb_substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate font-tech" dir="ltr">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-[#B91C1C] hover:bg-[#FEE2E2]/60 transition cursor-pointer">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>تسجيل الخروج</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 lg:pr-64 flex flex-col min-h-screen min-w-0 pt-16 lg:pt-0 pb-24 lg:pb-8">
            {{-- Compact Academic Top Header --}}
            <header class="fixed top-0 inset-x-0 lg:sticky lg:inset-x-auto z-30 h-14 min-h-14 flex items-center bg-[#F8F9FB]/95 lg:bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-3 sm:px-6">
                <div class="max-w-6xl w-full mx-auto flex items-center justify-between gap-2 sm:gap-4 min-w-0">
                    <a href="{{ route('learn') }}" class="lg:hidden flex items-center gap-1.5 shrink-0 whitespace-nowrap">
                        <div class="w-8 h-8 rounded-xl bg-[#EEF2FF] border border-indigo-200 flex items-center justify-center text-[#5E4AE3] shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </div>
                        <span class="font-extrabold text-slate-900 font-tech text-xs sm:text-sm whitespace-nowrap" dir="ltr">DataLingo</span>
                    </a>

                    <div class="flex-1 min-w-0">
                        @auth
                            <livewire:top-stats-bar />
                        @endauth
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-6xl w-full mx-auto px-3.5 sm:px-6 py-4 sm:py-6">
                <div
                    x-data="{ syncBanner: '' }"
                    @offline-sync-complete.window="if ($event.detail && $event.detail.message) { syncBanner = $event.detail.message; setTimeout(() => { syncBanner = ''; }, 7000); }"
                    x-show="syncBanner !== ''"
                    x-cloak
                    class="mb-4 rounded-2xl bg-[#DCFCE7] border border-emerald-200 px-4 py-3 text-xs sm:text-sm font-bold text-[#15803D] flex items-center justify-between gap-3"
                >
                    <span x-text="syncBanner"></span>
                    <button type="button" @click="syncBanner = ''" class="text-xs font-extrabold underline cursor-pointer">إخفاء</button>
                </div>

                {{ $slot }}
            </main>
        </div>

        {{-- Mobile Bottom Navigation (Hidden inside Lesson/Review Sessions) --}}
        @auth
            @unless(request()->routeIs('lesson.*') || request()->routeIs('review'))
                <nav
                    class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-xs"
                    style="padding-bottom: env(safe-area-inset-bottom, 0px);"
                >
                    <div class="grid grid-cols-5 items-center h-16 max-w-md mx-auto px-1">
                        <a href="{{ route('learn') }}" class="min-w-0 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl {{ request()->routeIs('learn') ? 'text-[#5E4AE3] font-bold bg-[#EEF2FF]' : 'text-slate-500 font-medium' }}">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="6" cy="19" r="3"/>
                                <path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/>
                                <circle cx="18" cy="5" r="3"/>
                            </svg>
                            <span class="text-[11px] truncate max-w-full">المسار</span>
                        </a>
                        <a href="{{ route('review') }}" class="relative min-w-0 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl {{ request()->routeIs('review') ? 'text-[#5E4AE3] font-bold bg-[#EEF2FF]' : 'text-slate-500 font-medium' }}">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                                <path d="M9 18h6"/>
                                <path d="M10 22h4"/>
                            </svg>
                            <span class="text-[11px] truncate max-w-full">المراجعة</span>
                            <span class="absolute top-0.5 left-1">
                                <livewire:review-badge />
                            </span>
                        </a>
                        <a href="{{ route('glossary') }}" class="min-w-0 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl {{ request()->routeIs('glossary') ? 'text-[#5E4AE3] font-bold bg-[#EEF2FF]' : 'text-slate-500 font-medium' }}">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                            <span class="text-[11px] truncate max-w-full">القاموس</span>
                        </a>
                        <a href="{{ route('admin.lectures.import') }}" class="min-w-0 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl {{ request()->routeIs('admin.lectures.import') ? 'text-[#5E4AE3] font-bold bg-[#EEF2FF]' : 'text-slate-500 font-medium' }}">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="12" y1="18" x2="12" y2="12"/>
                                <line x1="9" y1="15" x2="15" y2="15"/>
                            </svg>
                            <span class="text-[11px] truncate max-w-full">الاستيراد</span>
                        </a>
                        <a href="{{ route('profile') }}" class="min-w-0 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl {{ request()->routeIs('profile') ? 'text-[#5E4AE3] font-bold bg-[#EEF2FF]' : 'text-slate-500 font-medium' }}">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            <span class="text-[11px] truncate max-w-full">حسابي</span>
                        </a>
                    </div>
                </nav>
            @endunless
        @endauth
    </div>

    @include('partials.app-scripts')
</body>
</html>
