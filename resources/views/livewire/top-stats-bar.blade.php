<div class="flex items-center justify-end gap-4 sm:gap-6">
    {{-- Daily Goal Progress Bar --}}
    <div class="hidden sm:flex items-center gap-2.5 min-w-44">
        <div class="text-xs font-bold {{ $dailyGoalMet ? 'text-emerald-600' : 'text-slate-500' }}">
            الهدف اليومي
        </div>
        <div class="flex-1 h-3 bg-slate-200 rounded-full overflow-hidden">
            <div
                class="h-full rounded-full transition-all duration-500 {{ $dailyGoalMet ? 'bg-emerald-500' : 'bg-sky-500' }}"
                style="width: {{ $this->dailyProgressPercentage() }}%"
            ></div>
        </div>
        <span class="text-xs font-extrabold font-tech {{ $dailyGoalMet ? 'text-emerald-600' : 'text-slate-600' }}" dir="ltr">
            {{ $dailyXpEarned }}/{{ $dailyGoalXp }}
        </span>
    </div>

    {{-- Streak Counter --}}
    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-orange-50 border border-orange-200" title="أيام التعلم المتتالية">
        <span class="text-lg leading-none">🔥</span>
        <span class="font-black text-orange-600 font-tech" dir="ltr">{{ $currentStreak }}</span>
    </div>

    {{-- Total XP --}}
    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200" title="إجمالي نقاط الخبرة">
        <span class="text-lg leading-none">⭐</span>
        <span class="font-black text-amber-600 font-tech" dir="ltr">{{ $totalXp }} XP</span>
    </div>
</div>
