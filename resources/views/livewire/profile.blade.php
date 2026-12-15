<div class="space-y-8 pb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-3xl bg-emerald-500 border-b-4 border-emerald-700 text-white flex items-center justify-center text-3xl font-black shadow-sm">
                {{ mb_substr($user->name, 0, 1) }}
            </div>
            <div>
                <h1 class="text-2xl font-black text-slate-800">{{ $user->name }}</h1>
                <p class="text-xs font-bold text-slate-400 font-tech" dir="ltr">{{ $user->email }} &bull; Level {{ $user->level }}</p>
            </div>
        </div>

        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition">
            ← العودة للمسار
        </a>
    </div>

    @if($statusMessage)
        <div class="rounded-2xl bg-emerald-50 border-2 border-emerald-200 px-5 py-3.5 text-sm font-bold text-emerald-800">
            ✓ {{ $statusMessage }}
        </div>
    @endif

    @if($errorMessage)
        <div class="rounded-2xl bg-rose-50 border-2 border-rose-200 px-5 py-3.5 text-sm font-bold text-rose-800">
            ✕ {{ $errorMessage }}
        </div>
    @endif

    {{-- Main KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl border-2 border-amber-200 p-5 shadow-sm">
            <p class="text-xs font-extrabold text-amber-700">إجمالي نقاط الخبرة</p>
            <p class="text-3xl font-black text-amber-600 font-tech mt-2" dir="ltr">⭐ {{ $user->total_xp }}</p>
            <p class="text-[11px] font-bold text-slate-400 mt-1">المستوى الحالي: {{ $user->level }}</p>
        </div>

        <div class="bg-white rounded-3xl border-2 border-orange-200 p-5 shadow-sm">
            <p class="text-xs font-extrabold text-orange-700">أطول سلسلة أيام</p>
            <p class="text-3xl font-black text-orange-600 font-tech mt-2" dir="ltr">🔥 {{ $status['longest_streak'] }}</p>
            <p class="text-[11px] font-bold text-slate-400 mt-1">السلسلة الحالية: {{ $status['current_streak'] }} يوم</p>
        </div>

        <div class="bg-white rounded-3xl border-2 border-emerald-200 p-5 shadow-sm">
            <p class="text-xs font-extrabold text-emerald-700">المصطلحات المتقنة</p>
            <p class="text-3xl font-black text-emerald-600 font-tech mt-2" dir="ltr">🧠 {{ $masteredTermsCount }}</p>
            <p class="text-[11px] font-bold text-slate-400 mt-1">فترة مراجعة &gt; 7 أيام</p>
        </div>

        <div class="bg-white rounded-3xl border-2 border-sky-200 p-5 shadow-sm">
            <p class="text-xs font-extrabold text-sky-700">نسبة الدقة الإجمالية</p>
            <p class="text-3xl font-black text-sky-600 font-tech mt-2" dir="ltr">🎯 {{ $overallAccuracy }}%</p>
            <p class="text-[11px] font-bold text-slate-400 mt-1">الدروس المكتملة: {{ $completedLessonsCount }}</p>
        </div>
    </div>

    {{-- Streak Freeze Shop & Daily Goal --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <section class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-slate-800">❄️ تجميد السلسلة (Streak Freeze)</h2>
                    <p class="text-xs text-slate-500 font-semibold mt-1">يحمي سلسلتك تلقائياً إذا غبت عن التعلم ليوم كامل.</p>
                </div>
                <span class="px-3 py-1 rounded-xl bg-sky-100 text-sky-700 text-xs font-black font-tech" dir="ltr">
                    ❄️ {{ $user->streak_freezes }}
                </span>
            </div>

            <div class="pt-2">
                <button
                    type="button"
                    wire:click="buyStreakFreeze"
                    @disabled($user->total_xp < $freezeCost)
                    class="w-full py-3.5 px-5 rounded-2xl font-black text-sm transition {{ $user->total_xp >= $freezeCost ? 'bg-sky-500 hover:bg-sky-400 border-b-4 border-sky-700 active:border-b-0 active:translate-y-1 text-white cursor-pointer' : 'bg-slate-100 border-b-4 border-slate-200 text-slate-400 cursor-not-allowed' }}"
                >
                    شراء تجميد سلسلة مقابل {{ $freezeCost }} XP
                </button>
                @if($user->total_xp < $freezeCost)
                    <p class="text-[11px] font-bold text-slate-400 mt-2 text-center">
                        تحتاج إلى {{ $freezeCost - $user->total_xp }} XP إضافية لإتمام الشراء.
                    </p>
                @endif
            </div>
        </section>

        <section class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4 shadow-sm">
            <div>
                <h2 class="text-lg font-black text-slate-800">🎯 الهدف اليومي</h2>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    أنجزت اليوم <span class="font-black text-emerald-600 font-tech" dir="ltr">{{ $status['daily_xp_earned'] }} / {{ $status['daily_goal_xp'] }} XP</span>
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
                    class="flex-1 rounded-2xl border-2 border-slate-200 focus:border-emerald-500 focus:outline-none px-4 py-3 text-sm font-black font-tech"
                >
                <button
                    type="submit"
                    class="px-6 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm transition cursor-pointer"
                >
                    حفظ
                </button>
            </form>
            @error('dailyGoalInput')
                <p class="text-xs font-bold text-rose-600">{{ $message }}</p>
            @enderror
        </section>
    </div>

    {{-- Weekly Activity Logs --}}
    <section class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4 shadow-sm">
        <h2 class="text-lg font-black text-slate-800">📅 سجل النشاط خلال آخر 7 أيام</h2>
        @if(! empty($status['weekly_logs']))
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-3">
                @foreach($status['weekly_logs'] as $log)
                    <div class="rounded-2xl p-3 text-center border-2 {{ $log['goal_met'] ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200' }}">
                        <p class="text-[11px] font-bold text-slate-500 font-tech" dir="ltr">{{ $log['activity_date'] }}</p>
                        <p class="text-lg font-black mt-1 font-tech {{ $log['goal_met'] ? 'text-emerald-600' : 'text-slate-700' }}" dir="ltr">{{ $log['xp_earned'] }} XP</p>
                        <p class="text-[11px] font-bold {{ $log['goal_met'] ? 'text-emerald-700' : 'text-slate-400' }}">
                            {{ $log['goal_met'] ? '✓ تحقق الهدف' : $log['lessons_completed'].' دروس' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm font-semibold text-slate-400">لم يتم تسجيل نشاط بعد هذا الأسبوع. ابدأ أول درس اليوم!</p>
        @endif
    </section>
</div>
