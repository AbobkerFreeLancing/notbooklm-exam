<div class="space-y-6 pb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-14 h-14 rounded-2xl bg-[#EEF2FF] border border-indigo-200 text-[#4F46E5] flex items-center justify-center text-2xl font-extrabold shadow-2xs">
                {{ mb_substr($user->name, 0, 1) }}
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $user->name }}</h1>
                <p class="text-xs font-semibold text-slate-400 font-tech" dir="ltr">{{ $user->email }} &bull; Level {{ $user->level }}</p>
            </div>
        </div>

        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
            ← العودة لمسار الامتحان
        </a>
    </div>

    @if($statusMessage)
        <div class="rounded-xl bg-[#DCFCE7] border border-emerald-200 px-4 py-3 text-xs sm:text-sm font-bold text-[#15803D]">
            {{ $statusMessage }}
        </div>
    @endif

    @if($errorMessage)
        <div class="rounded-xl bg-[#FEE2E2] border border-rose-200 px-4 py-3 text-xs sm:text-sm font-bold text-[#B91C1C]">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Main Academic KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">إجمالي نقاط الخبرة</p>
                <svg class="w-4 h-4 text-[#4F46E5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-tech mt-2" dir="ltr">{{ $user->total_xp }}</p>
            <p class="text-[11px] font-semibold text-slate-400 mt-1">المستوى الحالي: {{ $user->level }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">أطول سلسلة أيام</p>
                <svg class="w-4 h-4 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-tech mt-2" dir="ltr">{{ $status['longest_streak'] }}</p>
            <p class="text-[11px] font-semibold text-slate-400 mt-1">السلسلة الحالية: {{ $status['current_streak'] }} يوم</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">المصطلحات المتقنة</p>
                <svg class="w-4 h-4 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-[#15803D] font-tech mt-2" dir="ltr">{{ $masteredTermsCount }}</p>
            <p class="text-[11px] font-semibold text-slate-400 mt-1">فترة مراجعة &gt; 7 أيام</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">نسبة الدقة الإجمالية</p>
                <svg class="w-4 h-4 text-[#4F46E5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <circle cx="12" cy="12" r="6"/>
                    <circle cx="12" cy="12" r="2"/>
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-[#4F46E5] font-tech mt-2" dir="ltr">{{ $overallAccuracy }}%</p>
            <p class="text-[11px] font-semibold text-slate-400 mt-1">الدروس المكتملة: {{ $completedLessonsCount }}</p>
        </div>
    </div>

    {{-- Streak Freeze & Daily Goal --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <section class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">تجميد السلسلة (Streak Freeze)</h2>
                    <p class="text-xs text-slate-500 mt-1">يحمي سلسلتك تلقائياً إذا غبت عن الدراسة ليوم كامل.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-xs font-bold font-tech" dir="ltr">
                    {{ $user->streak_freezes }} active
                </span>
            </div>

            <div class="pt-1">
                <button
                    type="button"
                    wire:click="buyStreakFreeze"
                    @disabled($user->total_xp < $freezeCost)
                    class="w-full py-2.5 px-4 rounded-xl font-bold text-xs sm:text-sm transition {{ $user->total_xp >= $freezeCost ? 'bg-[#4F46E5] hover:bg-indigo-700 text-white cursor-pointer' : 'bg-slate-100 border border-slate-200 text-slate-400 cursor-not-allowed' }}"
                >
                    شراء تجميد سلسلة مقابل {{ $freezeCost }} XP
                </button>
                @if($user->total_xp < $freezeCost)
                    <p class="text-[11px] font-semibold text-slate-400 mt-2 text-center">
                        تحتاج إلى {{ $freezeCost - $user->total_xp }} XP إضافية لإتمام الشراء.
                    </p>
                @endif
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">الهدف اليومي</h2>
                <p class="text-xs text-slate-500 mt-1">
                    أنجزت اليوم <span class="font-bold text-[#15803D] font-tech" dir="ltr">{{ $status['daily_xp_earned'] }} / {{ $status['daily_goal_xp'] }} XP</span>
                </p>
            </div>

            <form wire:submit="updateDailyGoal" class="flex items-center gap-3">
                <input
                    type="number"
                    wire:model="dailyGoalInput"
                    min="10"
                    max="1000"
                    step="10"
                    dir="ltr"
                    class="flex-1 rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-3.5 py-2.5 text-sm font-bold font-tech bg-[#F8F9FB]"
                >
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm transition cursor-pointer"
                >
                    حفظ
                </button>
            </form>
            @error('dailyGoalInput')
                <p class="text-xs font-semibold text-[#B91C1C]">{{ $message }}</p>
            @enderror
        </section>
    </div>

    {{-- Weekly Activity Logs --}}
    <section class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
        <h2 class="text-base font-extrabold text-slate-900">سجل النشاط خلال آخر 7 أيام</h2>
        @if(! empty($status['weekly_logs']))
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-3">
                @foreach($status['weekly_logs'] as $log)
                    <div class="rounded-xl p-3 text-center border {{ $log['goal_met'] ? 'bg-[#DCFCE7] border-emerald-200' : 'bg-[#F8F9FB] border-slate-200/80' }}">
                        <p class="text-[11px] font-semibold text-slate-500 font-tech" dir="ltr">{{ $log['activity_date'] }}</p>
                        <p class="text-base font-extrabold mt-1 font-tech {{ $log['goal_met'] ? 'text-[#15803D]' : 'text-slate-700' }}" dir="ltr">{{ $log['xp_earned'] }} XP</p>
                        <p class="text-[11px] font-bold {{ $log['goal_met'] ? 'text-[#15803D]' : 'text-slate-400' }}">
                            {{ $log['goal_met'] ? 'تحقق الهدف' : $log['lessons_completed'].' دروس' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs sm:text-sm font-medium text-slate-400">لم يتم تسجيل نشاط بعد هذا الأسبوع. ابدأ أول درس اليوم!</p>
        @endif
    </section>
</div>
