<div
    class="space-y-6 pb-8"
    x-data="{
        seconds: @entangle('timeLeft'),
        timer: null,
        init() {
            this.startTimer();
        },
        startTimer() {
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if ($wire.gameOver) {
                    clearInterval(this.timer);
                    return;
                }
                if (this.seconds > 0) {
                    this.seconds--;
                } else {
                    clearInterval(this.timer);
                    $wire.finishGame(0);
                }
            }, 1000);
        }
    }"
    @speak-term.window="window.speakEnglish($event.detail.text, 0.95)"
    @feedback-tone.window="window.playFeedbackTone($event.detail.isCorrect)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">المطابقة السريعة (Match Madness)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">تحدٍ زمني مدته 60 ثانية لمطابقة أكبر عدد من المصطلحات الإنجليزية ومعانيها العربية.</p>
        </div>

        <div class="flex items-center gap-2">
            <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200/90 text-xs font-bold font-tech shadow-2xs" dir="ltr">
                ⏱ <span x-text="seconds">60</span>s
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-[#EEF2FF] border border-indigo-200 text-[#4F46E5] text-xs font-bold font-tech" dir="ltr">
                Score: {{ $score }} &bull; Combo x{{ $combo }}
            </div>
        </div>
    </div>

    @if($gameOver)
        <div class="bg-white rounded-3xl border border-slate-200/90 p-8 text-center space-y-5 shadow-xs">
            <h2 class="text-2xl font-extrabold text-slate-900">انتهى التحدي الزمني!</h2>
            <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
                <div class="rounded-2xl bg-[#EEF2FF] p-4">
                    <p class="text-[11px] font-bold text-[#4F46E5]">النقاط</p>
                    <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">+{{ $xpAwarded }} XP</p>
                </div>
                <div class="rounded-2xl bg-[#DCFCE7] p-4">
                    <p class="text-[11px] font-bold text-[#15803D]">الأزواج المطابقة</p>
                    <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">{{ $matchedTotal }}</p>
                </div>
                <div class="rounded-2xl bg-[#FEF3C7] p-4">
                    <p class="text-[11px] font-bold text-[#B45309]">أعلى Combo</p>
                    <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">x{{ $maxCombo }}</p>
                </div>
            </div>
            <div class="flex justify-center gap-3 pt-2">
                <button
                    type="button"
                    wire:click="restart"
                    @click="seconds = 60; startTimer()"
                    class="px-6 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm cursor-pointer transition"
                >
                    تحدٍ جديد
                </button>
                <a href="{{ route('learn') }}" class="px-6 py-2.5 rounded-xl bg-[#F8F9FB] border border-slate-200 text-slate-700 font-bold text-sm">
                    العودة للمسار
                </a>
            </div>
        </div>
    @else
        <section class="bg-white rounded-3xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-2.5" dir="ltr">
                    <p class="text-[11px] font-bold text-slate-400 uppercase font-tech">Exam Terms (EN)</p>
                    @foreach($leftItems as $leftWord)
                        @php
                            $isMatched = isset($matchedOnBoard[$leftWord]);
                            $isWrong = ($wrongFlash['left'] ?? null) === $leftWord;
                            $isSelected = $selectedLeft === $leftWord;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectLeft(@js($leftWord))"
                            @disabled($isMatched)
                            class="w-full text-left px-4 py-3 rounded-2xl border border-b-2 font-tech text-sm font-semibold transition {{ $isMatched ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D] opacity-60 cursor-default' : ($isWrong ? 'bg-[#FEE2E2] border-rose-400 text-[#B91C1C]' : ($isSelected ? 'bg-[#EEF2FF] border-[#4F46E5] text-[#4F46E5]' : 'bg-white border-slate-200/90 hover:border-indigo-300 text-slate-800 cursor-pointer')) }}"
                        >
                            {{ $leftWord }}
                        </button>
                    @endforeach
                </div>

                <div class="space-y-2.5" dir="rtl">
                    <p class="text-[11px] font-bold text-slate-400">المعنى العربي (AR)</p>
                    @foreach($rightItems as $rightWord)
                        @php
                            $isMatched = in_array($rightWord, $matchedOnBoard, true);
                            $isWrong = ($wrongFlash['right'] ?? null) === $rightWord;
                            $isSelected = $selectedRight === $rightWord;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectRight(@js($rightWord))"
                            @disabled($isMatched)
                            class="w-full text-right px-4 py-3 rounded-2xl border border-b-2 text-sm font-bold transition {{ $isMatched ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D] opacity-60 cursor-default' : ($isWrong ? 'bg-[#FEE2E2] border-rose-400 text-[#B91C1C]' : ($isSelected ? 'bg-[#EEF2FF] border-[#4F46E5] text-[#4F46E5]' : 'bg-white border-slate-200/90 hover:border-indigo-300 text-slate-800 cursor-pointer')) }}"
                        >
                            {{ $rightWord }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button
                    type="button"
                    @click="$wire.finishGame(seconds)"
                    class="px-5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer transition"
                >
                    إنهاء الجولة واحتساب النقاط
                </button>
            </div>
        </section>
    @endif
</div>
