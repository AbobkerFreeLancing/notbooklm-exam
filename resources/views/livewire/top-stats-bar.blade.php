<div
    class="flex items-center justify-end gap-1.5 sm:gap-3 flex-nowrap shrink-0 whitespace-nowrap"
    x-data="{
        online: typeof navigator !== 'undefined' ? navigator.onLine : true,
        pendingCount: 0,
        syncing: false,
        async triggerSync() {
            if (this.syncing || !window.DataLingoOffline) return;
            this.syncing = true;
            await window.DataLingoOffline.syncNow({ refreshQuestions: true });
            this.syncing = false;
        }
    }"
    @offline-sync-status.window="online = $event.detail.online; pendingCount = $event.detail.pendingCount || 0"
>
    {{-- Offline / Online & Sync Queue Status Pill --}}
    <button
        type="button"
        @click="triggerSync()"
        :title="pendingCount > 0 ? 'بانتظار المزامنة — اضغط للمزامنة الآن' : (online ? 'متصل — اضغط لتحديث الأسئلة' : 'دون اتصال بالإنترنت')"
        :class="!online ? 'bg-[#FEF3C7] border-amber-300 text-[#B45309]' : (pendingCount > 0 ? 'bg-[#EEF2FF] border-indigo-300 text-[#4F46E5]' : 'bg-white border-slate-200/90 text-[#15803D]')"
        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-1 sm:py-1.5 rounded-xl border text-[11px] font-bold shadow-2xs shrink-0 whitespace-nowrap cursor-pointer transition"
    >
        <span
            :class="!online ? 'bg-[#B45309]' : (pendingCount > 0 ? 'bg-[#4F46E5] animate-pulse' : 'bg-[#15803D]')"
            class="w-2 h-2 rounded-full shrink-0"
        ></span>
        <span class="hidden sm:inline" x-text="!online ? 'دون اتصال' : (syncing ? 'جاري المزامنة...' : (pendingCount > 0 ? 'بانتظار المزامنة (' + pendingCount + ')' : 'متصل'))">متصل</span>
    </button>

    {{-- Daily Goal Progress Pill --}}
    <div class="hidden md:flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-[#F8F9FB] border border-slate-200/90 min-w-44 shrink-0">
        <span class="text-[11px] font-bold {{ $dailyGoalMet ? 'text-[#15803D]' : 'text-slate-500' }}">
            الهدف اليومي
        </span>
        <div class="flex-1 h-1.5 bg-slate-200 rounded-full overflow-hidden">
            <div
                class="h-full rounded-full transition-all duration-500 {{ $dailyGoalMet ? 'bg-[#15803D]' : 'bg-[#4F46E5]' }}"
                @style(['width: '.$this->dailyProgressPercentage().'%'])
            ></div>
        </div>
        <span class="text-[11px] font-bold font-tech {{ $dailyGoalMet ? 'text-[#15803D]' : 'text-slate-700' }}" dir="ltr">
            {{ $dailyXpEarned }}/{{ $dailyGoalXp }}
        </span>
    </div>

    {{-- Streak Counter --}}
    <div class="flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-1 sm:py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs shrink-0 whitespace-nowrap" title="أيام التعلم المتتالية">
        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#B45309] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
        </svg>
        <span class="text-[11px] sm:text-xs font-bold text-slate-800 font-tech" dir="ltr">{{ $currentStreak }}</span>
    </div>

    {{-- Total XP & Level --}}
    <div class="flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-1 sm:py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs shrink-0 whitespace-nowrap" title="إجمالي نقاط الخبرة والمستوى">
        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#4F46E5] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
        </svg>
        <span class="text-[11px] sm:text-xs font-bold text-slate-800 font-tech" dir="ltr">{{ $totalXp }} XP</span>
        <span class="hidden sm:inline-flex text-[10px] font-bold text-[#4F46E5] bg-[#EEF2FF] border border-indigo-200/80 px-1.5 py-0.5 rounded-md font-tech" dir="ltr">Lv.{{ $level }}</span>
    </div>

    {{-- Remaining Hearts --}}
    <div class="flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-1 sm:py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs shrink-0 whitespace-nowrap" title="القلوب المتبقية">
        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#B91C1C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
        </svg>
        <span class="text-[11px] sm:text-xs font-bold text-slate-800 font-tech" dir="ltr">{{ $hearts }}</span>
    </div>
</div>
