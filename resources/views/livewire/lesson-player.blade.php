<div
    class="min-h-screen flex flex-col justify-between bg-[#F8F9FB] overflow-x-clip"
    x-data="{ optimisticHintCount: null }"
    @optimistic-hint.window="optimisticHintCount = $event.detail.remaining"
    @stats-updated.window="optimisticHintCount = null"
    @feedback-tone.window="window.playFeedbackTone($event.detail.isCorrect)"
    @speak-term.window="window.speakEnglish($event.detail.text, 0.95)"
    @match-mismatch.window="setTimeout(() => $wire.clearMatchError(), 700)"
>
    {{-- Distraction-Free Academic Header --}}
    <header class="sticky top-0 z-20 h-14 min-h-14 flex items-center bg-white/95 backdrop-blur-md border-b border-slate-200/90">
        <div class="max-w-3xl w-full mx-auto px-3 sm:px-6 flex items-center gap-2.5 sm:gap-4 min-w-0">
            <a
                href="{{ route('learn') }}"
                title="إغلاق والعودة للمسار"
                class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </a>

            @if($isReviewMode)
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#FEF3C7] text-[#B45309] text-xs font-bold shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                        <path d="M9 18h6"/>
                    </svg>
                    <span>مراجعة ذكية</span>
                </span>
            @endif

            <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                <div
                    class="h-full bg-[#4F46E5] rounded-full transition-all duration-500"
                    @style(['width: '.$this->progressPercentage().'%'])
                ></div>
            </div>

            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-slate-200/90 text-[#B45309] font-bold text-xs font-tech shadow-2xs" title="التلميحات المتبقية" dir="ltr">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                    <path d="M9 18h6"/>
                    <path d="M10 22h4"/>
                </svg>
                <span x-text="optimisticHintCount !== null ? optimisticHintCount : {{ $hintsRemaining }}">{{ $hintsRemaining }}</span>
            </div>

            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-slate-200/90 text-[#B91C1C] font-bold text-xs font-tech shadow-2xs" dir="ltr">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                </svg>
                <span>{{ $hearts }}</span>
            </div>
        </div>
    </header>

    @if($isReviewMode && ! $completed)
        <div class="max-w-3xl w-full mx-auto px-4 sm:px-6 pt-4">
            <div class="rounded-xl bg-white border border-slate-200/90 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-700 shadow-2xs">
                <span class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#B45309]"></span>
                    @if($focusTermTitle)
                        تدريب سريع على المصطلح: <span class="font-tech text-[#4F46E5]" dir="ltr">{{ $focusTermTitle }}</span>
                    @else
                        الأسئلة المستحقة للمراجعة اليوم: <span class="font-tech text-[#B45309]" dir="ltr">{{ $dueSummaryCount }}</span>
                    @endif
                </span>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#4F46E5] font-bold font-tech" dir="ltr">
                    +{{ $sessionXpEarned }} XP
                </span>
            </div>
        </div>
    @endif

    {{-- Focused Study / Exam Card Area --}}
    <main class="flex-1 max-w-2xl w-full mx-auto px-4 sm:px-6 py-6 pb-40 sm:pb-44 flex flex-col justify-center">
        @if($freshRoundNotice && ! $completed)
            <div class="mb-4 rounded-2xl bg-[#EEF2FF] border border-indigo-200 px-4 py-3 text-xs font-bold text-[#4F46E5] flex items-center justify-between gap-2">
                <span>{{ $freshRoundNotice }}</span>
                <span class="font-tech text-[11px] bg-white px-2 py-0.5 rounded-lg border border-indigo-200/80" dir="ltr">Gemini Fresh Deck</span>
            </div>
        @endif

        @if($isReviewMode && count($questions) === 0 && ! $completed)
            <div class="bg-white rounded-3xl border border-slate-200/90 p-8 sm:p-10 text-center space-y-5 shadow-xs">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#DCFCE7] text-[#15803D] flex items-center justify-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900">لا توجد أسئلة مستحقة للمراجعة حالياً!</h1>
                <p class="text-sm text-slate-500">لقد راجعت جميع المصطلحات المستحقة. أكمل مراحل جديدة في مسار الامتحان لتوسيع بنك المراجعة.</p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm transition"
                    >
                        العودة لمسار الامتحان
                    </a>
                    <a
                        href="{{ route('glossary') }}"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-sm transition"
                    >
                        تصفح القاموس
                    </a>
                </div>
            </div>
        @elseif($failedOutOfHearts)
            <div class="bg-white rounded-3xl border border-slate-200/90 p-8 sm:p-10 text-center space-y-5 shadow-xs">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FEE2E2] text-[#B91C1C] flex items-center justify-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900">نفدت القلوب!</h1>
                <p class="text-sm text-slate-500 leading-relaxed">
                    يمكنك تعويض قلب فوراً عبر جلسة مراجعة سريعة، أو انتظار الشحن التلقائي
                    @if($nextHeartMinutes)
                        <span class="font-bold text-[#B91C1C]">(القلب القادم خلال {{ $nextHeartMinutes }} دقيقة)</span>.
                    @else
                        (قلب واحد كل ساعتين).
                    @endif
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ route('review') }}"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm transition text-center"
                    >
                        مراجعة سريعة لتعويض قلب
                    </a>
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-sm transition text-center"
                    >
                        انتظار الشحن والعودة للمسار
                    </a>
                </div>
            </div>
        @elseif($completed)
            <div class="bg-white rounded-3xl border border-slate-200/90 p-8 sm:p-10 text-center space-y-6 shadow-xs">
                <div class="w-14 h-14 mx-auto rounded-2xl {{ ($completionSummary['passed'] ?? false) ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#EEF2FF] text-[#4F46E5]' }} flex items-center justify-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
                        <path d="M4 22h16"/>
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
                    </svg>
                </div>

                <div class="space-y-1.5">
                    <h1 class="text-2xl font-extrabold text-slate-900">
                        @if($isReviewMode)
                            اكتملت جلسة المراجعة الذكية
                        @else
                            {{ ($completionSummary['passed'] ?? false) ? 'أحسنت! تم اجتياز مرحلة الامتحان' : 'انتهت المحاولة' }}
                        @endif
                    </h1>
                    <p class="text-sm text-slate-500">
                        @if($isReviewMode)
                            تم تحديث مواعيد التكرار المتباعد (SM-2) لكل مصطلح في هذه الجلسة.
                        @else
                            {{ ($completionSummary['passed'] ?? false) ? 'تم تسجيل تقدمك وفتح المرحلة التالية في مسار الامتحان.' : 'تحتاج إلى نسبة 70% فأكثر لفتح المرحلة التالية.' }}
                        @endif
                    </p>
                    @if($isReviewMode && ($completionSummary['heart_earned'] ?? false))
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#DCFCE7] text-[#15803D] font-bold text-xs mt-2">
                            <span>تم تعويض +1 قلب لمواصلة الدراسة</span>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
                    <div class="rounded-2xl bg-[#EEF2FF] border border-indigo-200/70 p-4">
                        <p class="text-[11px] font-bold text-[#4F46E5]">النقاط المكتسبة</p>
                        <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">+{{ $completionSummary['xp_awarded'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-[#DCFCE7] border border-emerald-200/70 p-4">
                        <p class="text-[11px] font-bold text-[#15803D]">الدقة</p>
                        <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">{{ $completionSummary['score_percentage'] ?? 0 }}%</p>
                    </div>
                    <div class="rounded-2xl bg-[#FEF3C7] border border-amber-200/70 p-4">
                        <p class="text-[11px] font-bold text-[#B45309]">السلسلة</p>
                        <p class="text-xl font-extrabold text-slate-900 font-tech mt-1" dir="ltr">{{ $completionSummary['current_streak'] ?? 0 }}</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-8 py-3 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm transition text-center"
                    >
                        العودة لمسار الامتحان
                    </a>
                    @if(! $isReviewMode && $lessonId)
                        <button
                            type="button"
                            wire:click="generateFreshRound"
                            wire:loading.attr="disabled"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#EEF2FF] hover:bg-indigo-100 border border-indigo-200 text-[#4F46E5] font-bold text-sm transition cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="generateFreshRound">توليد جولة أسئلة جديدة</span>
                            <span wire:loading wire:target="generateFreshRound">جاري التوليد...</span>
                        </button>
                    @endif
                    @if(! ($completionSummary['passed'] ?? false))
                        <button
                            type="button"
                            wire:click="retry"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-sm transition cursor-pointer"
                        >
                            أعد المحاولة الآن
                        </button>
                    @endif
                </div>
            </div>
        @elseif($currentQuestion)
            {{-- Focused Study / Exam Card --}}
            <div
                class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-8 pb-28 sm:pb-32 shadow-sm space-y-6"
                wire:key="question-card-{{ $currentQuestion['id'] }}-{{ $currentIndex }}"
                x-data="{
                    slowSpeech: false,
                    speakingSentence: false,
                    boundaryStart: -1,
                    boundaryEnd: -1,
                    optimisticHintActive: @js($hintUsedForCurrent),
                    optimisticHintsLeft: @js($hintsRemaining),
                    precomputedHint: @js($currentQuestion['precomputed_hint'] ?? ''),
                    precomputedEliminated: @js($currentQuestion['hint_eliminated_options'] ?? []),
                    precomputedMatchPair: @js($currentQuestion['hint_match_pair'] ?? []),
                    triggerOptimisticHint() {
                        if (this.optimisticHintActive || this.optimisticHintsLeft <= 0) {
                            return;
                        }
                        this.optimisticHintActive = true;
                        this.optimisticHintsLeft = Math.max(0, this.optimisticHintsLeft - 1);
                        window.dispatchEvent(new CustomEvent('optimistic-hint', { detail: { remaining: this.optimisticHintsLeft } }));
                    },
                    toggleSentence(text, audioUrl) {
                        window.speakSentence(text, {
                            slow: this.slowSpeech,
                            audioUrl: audioUrl,
                            onStateChange: (active) => { this.speakingSentence = active; },
                            onBoundary: (start, end) => { this.boundaryStart = start; this.boundaryEnd = end; }
                        });
                    }
                }"
                @stats-updated.window="optimisticHintsLeft = $wire.hintsRemaining"
            >
                {{-- Top Meta Bar: Question Type & Exam Language Audio --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-xs font-bold">
                            @switch($currentQuestion['type'])
                                @case('multiple_choice') اختيار من متعدد @break
                                @case('translation') ترجمة المصطلح @break
                                @case('fill_blank') إكمال عبارة الامتحان @break
                                @case('listening') استماع وكتابة @break
                                @case('dictation') استماع وإملاء @break
                                @case('speaking') التحدث والنطق @break
                                @case('word_matching') لعبة المطابقة بالكلمات @break
                            @endswitch
                        </span>
                        <span class="px-2 py-1 rounded-lg bg-[#F8F9FB] border border-slate-200/80 text-[11px] font-semibold text-slate-500 font-tech" dir="ltr">
                            Exam Language: EN
                        </span>
                    </div>

                    @php
                        $speechText = $currentQuestion['english_term'] ?: ($currentQuestion['type'] === 'fill_blank' ? str_replace('___', '', $currentQuestion['prompt']) : null);
                        $sentenceSpeechText = $currentQuestion['sentence_speech_text'] ?? $speechText;
                        $speechAudioUrl = $currentQuestion['audio_url'] ?? null;
                    @endphp

                    <div class="flex flex-wrap items-center gap-2">
                        @if(! $isReviewMode && $lessonId && ! $checked)
                            <button
                                type="button"
                                wire:click="generateFreshRound"
                                wire:loading.attr="disabled"
                                title="توليد جولة أسئلة جديدة غير مكررة من مصدر الدفتر"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#EEF2FF]/80 hover:bg-[#EEF2FF] text-[#4F46E5] border border-indigo-200/80 transition cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                    <path d="M3 3v5h5"/>
                                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                                    <path d="M16 16h5v5"/>
                                </svg>
                                <span wire:loading.remove wire:target="generateFreshRound">جولة متجددة</span>
                                <span wire:loading wire:target="generateFreshRound">جاري التوليد...</span>
                            </button>
                        @endif

                        @if(! $checked)
                            @if($hintsRemaining > 0)
                                <button
                                    type="button"
                                    @click="triggerOptimisticHint()"
                                    wire:click="useHint"
                                    wire:loading.attr="disabled"
                                    wire:target="useHint"
                                    :disabled="optimisticHintActive || optimisticHintsLeft <= 0"
                                    @disabled($hintUsedForCurrent)
                                    :class="optimisticHintActive || optimisticHintsLeft <= 0 ? 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed' : 'bg-[#FEF3C7]/70 hover:bg-[#FEF3C7] text-[#B45309] border-amber-200 cursor-pointer'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition"
                                >
                                    <svg wire:loading.remove wire:target="useHint" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                                        <path d="M9 18h6"/>
                                    </svg>
                                    <svg wire:loading wire:target="useHint" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                                    </svg>
                                    <span>تلميح (<span x-text="optimisticHintsLeft">{{ $hintsRemaining }}</span>)</span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="buyExtraHint"
                                    wire:loading.attr="disabled"
                                    wire:target="buyExtraHint"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] border-indigo-200 cursor-pointer transition"
                                >
                                    <span>استبدال تلميح (15 XP)</span>
                                </button>
                            @endif
                        @endif

                        @if($sentenceSpeechText)
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="toggleSentence(@js($sentenceSpeechText), @js($speechAudioUrl))"
                                    title="نطق الجملة الإنجليزية بالكامل"
                                    :class="speakingSentence ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] border-indigo-200/80'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
                                    </svg>
                                    <span x-text="speakingSentence ? 'إيقاف النطق' : 'نطق الجملة كاملة'">نطق الجملة كاملة</span>
                                </button>

                                <button
                                    type="button"
                                    @click="slowSpeech = !slowSpeech"
                                    :class="slowSpeech ? 'bg-[#FEF3C7] border-amber-300 text-[#B45309]' : 'bg-[#F8F9FB] hover:bg-slate-100 text-slate-600 border-slate-200'"
                                    title="تبديل سرعة قراءة الجملة (بطيء 0.75 / عادي 1.0)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/>
                                        <polyline points="12 6 12 12 16 14"/>
                                    </svg>
                                    <span>بطيء</span>
                                </button>
                            </div>
                        @endif

                        @if($speechText || $speechAudioUrl)
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    data-speech-text="{{ $speechText }}"
                                    data-speech-url="{{ $speechAudioUrl ?? '' }}"
                                    onclick="window.speakEnglish(this.dataset.speechText, 0.95, this.dataset.speechUrl || null)"
                                    title="نطق المصطلح الإنجليزي"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200 text-xs font-bold cursor-pointer transition"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                    </svg>
                                    @if($currentQuestion['english_term'])
                                        <span class="font-tech" dir="ltr">{{ $currentQuestion['english_term'] }}</span>
                                    @else
                                        <span>استمع</span>
                                    @endif
                                </button>
                                <button
                                    type="button"
                                    data-speech-text="{{ $speechText }}"
                                    data-speech-url="{{ $speechAudioUrl ?? '' }}"
                                    onclick="window.speakEnglish(this.dataset.speechText, 0.6, this.dataset.speechUrl || null)"
                                    title="نطق المصطلح ببطء (0.6)"
                                    class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-bold font-tech cursor-pointer transition"
                                    dir="ltr"
                                >
                                    0.6x
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @if($hintErrorMessage)
                    <div class="rounded-xl bg-[#FEE2E2] border border-rose-200 px-3.5 py-2 text-xs font-bold text-[#B91C1C]">
                        {{ $hintErrorMessage }}
                    </div>
                @endif

                @if($activeHintBox || ! empty($currentQuestion['precomputed_hint']))
                    <div
                        wire:key="hint-box-{{ $currentQuestion['id'] }}"
                        x-show="optimisticHintActive || @js((bool) $activeHintBox)"
                        @if(! $activeHintBox) x-cloak @endif
                        class="rounded-2xl bg-amber-50/80 border border-amber-200 px-4 py-3 text-xs sm:text-sm font-bold text-amber-900 flex items-start gap-2.5"
                    >
                        <svg class="w-4 h-4 text-[#B45309] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                            <path d="M9 18h6"/>
                        </svg>
                        <span>{{ $activeHintBox ?: ($currentQuestion['precomputed_hint'] ?? '') }}</span>
                    </div>
                @endif

                {{-- Question Prompt with Interactive Tap-to-Translate English Words & Proper LTR Direction --}}
                <div class="relative space-y-2">
                    <div x-show="speakingSentence" x-cloak class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-[#4F46E5] animate-pulse"></span>
                        <span>جاري نطق الجملة كاملة (<span x-text="slowSpeech ? '0.75x' : '1.0x'"></span>)...</span>
                    </div>

                    @if($currentQuestion['type'] === 'fill_blank')
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-slate-400">أكمل العبارة الإنجليزية (انقر على أي كلمة لترجمتها ونطقها):</p>
                        </div>
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 leading-relaxed font-tech text-left bg-[#F8F9FB] rounded-2xl border border-slate-200/80 p-4" dir="ltr" style="unicode-bidi: isolate;">
                            @foreach($currentQuestion['prompt_parts'] ?? [] as $partIndex => $tokens)
                                @if($partIndex > 0)
                                    <span class="inline-block min-w-28 px-3 py-0.5 mx-1 rounded-lg border-b-2 border-[#4F46E5] bg-[#EEF2FF] text-[#4F46E5] text-center">{{ $selectedAnswer !== '' ? $selectedAnswer : '______' }}</span>
                                @endif
                                @foreach($tokens as $token)
                                    @if($token['is_word'])
                                        <button
                                            type="button"
                                            wire:click="inspectWord(@js($token['text']))"
                                            :class="speakingSentence && boundaryStart >= {{ $token['start'] ?? -1 }} && boundaryStart < {{ $token['end'] ?? -1 }} ? 'bg-[#EEF2FF] text-[#4F46E5] ring-1 ring-indigo-300' : ''"
                                            class="inline border-b border-dotted border-indigo-400/70 hover:bg-indigo-50 hover:text-[#4F46E5] rounded px-0.5 transition cursor-pointer"
                                        >{{ $token['text'] }}</button>
                                    @else
                                        <span>{{ $token['text'] }}</span>
                                    @endif
                                @endforeach
                            @endforeach
                        </h1>
                    @elseif($currentQuestion['prompt_is_english'] ?? false)
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 leading-relaxed font-tech text-left bg-[#F8F9FB] rounded-2xl border border-slate-200/80 p-4" dir="ltr" style="unicode-bidi: isolate;">
                            @foreach($currentQuestion['prompt_parts'][0] ?? [] as $token)
                                @if($token['is_word'])
                                    <button
                                        type="button"
                                        wire:click="inspectWord(@js($token['text']))"
                                        :class="speakingSentence && boundaryStart >= {{ $token['start'] ?? -1 }} && boundaryStart < {{ $token['end'] ?? -1 }} ? 'bg-[#EEF2FF] text-[#4F46E5] ring-1 ring-indigo-300' : ''"
                                        class="inline border-b border-dotted border-indigo-400/70 hover:bg-indigo-50 hover:text-[#4F46E5] rounded px-0.5 transition cursor-pointer"
                                    >{{ $token['text'] }}</button>
                                @else
                                    <span>{{ $token['text'] }}</span>
                                @endif
                            @endforeach
                        </h1>
                    @else
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug" dir="rtl">
                            @foreach($currentQuestion['prompt_parts'] ?? [] as $segment)
                                @if($segment['is_english_run'] ?? false)
                                    <span dir="ltr" style="unicode-bidi: isolate;" class="inline-block font-tech font-bold mx-1">
                                        @foreach($segment['tokens'] ?? [] as $token)
                                            @if($token['is_word'])
                                                <button
                                                    type="button"
                                                    wire:click="inspectWord(@js($token['text']))"
                                                    class="inline border-b border-dotted border-indigo-400/70 hover:bg-indigo-50 hover:text-[#4F46E5] rounded px-0.5 transition cursor-pointer"
                                                >{{ $token['text'] }}</button>
                                            @else
                                                <span>{{ $token['text'] }}</span>
                                            @endif
                                        @endforeach
                                    </span>
                                @else
                                    <span>{{ $segment['text'] ?? '' }}</span>
                                @endif
                            @endforeach
                        </h1>
                    @endif

                    {{-- NotebookLM Tap-to-Translate Word Popover --}}
                    @if($inspectedWord)
                        <div
                            x-data
                            @click.outside="$wire.closeWordPopover()"
                            class="mt-2 rounded-2xl bg-white border border-indigo-200 shadow-md p-4 space-y-1.5 z-20"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold font-tech text-[#4F46E5]" dir="ltr">{{ $inspectedWord['word'] }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-sm font-extrabold text-[#15803D]">{{ $inspectedWord['translation'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        data-speech-text="{{ $inspectedWord['word'] }}"
                                        onclick="window.speakEnglish(this.dataset.speechText, 0.95)"
                                        title="استمع للكلمة"
                                        class="w-7 h-7 rounded-lg bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] flex items-center justify-center cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                            <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="closeWordPopover"
                                        title="إغلاق"
                                        class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center cursor-pointer"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $inspectedWord['explanation'] }}</p>
                        </div>
                    @endif
                </div>

                {{-- Optional Visual Diagram / Image --}}
                @if(! empty($currentQuestion['image_url']))
                    <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/80 p-3">
                        <img
                            src="{{ $currentQuestion['image_url'] }}"
                            alt="مخطط توضيحي للسؤال"
                            class="max-h-44 mx-auto object-contain"
                        >
                    </div>
                @endif

                {{-- Question Interaction Area --}}
                @if($currentQuestion['type'] === 'multiple_choice' || $currentQuestion['type'] === 'fill_blank')
                    @if(! empty($currentQuestion['options']))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($currentQuestion['options'] as $idx => $option)
                                @php
                                    $optionLabel = is_array($option) ? (string) ($option['label'] ?? '') : (string) $option;
                                    $optionImage = is_array($option) ? ($option['image_url'] ?? null) : null;
                                    $isSelected = $selectedAnswer === $optionLabel;
                                    $isEliminated = in_array($optionLabel, $eliminatedOptions, true);
                                    $isLatin = (bool) preg_match('/^[A-Za-z0-9\s\-_.,:;()]+$/', $optionLabel);
                                @endphp
                                <button
                                    type="button"
                                    wire:key="mc-opt-{{ $currentQuestion['id'] }}-{{ $idx }}"
                                    wire:click="selectOption(@js($optionLabel))"
                                    :disabled="@js($checked || $isEliminated) || (optimisticHintActive && precomputedEliminated.includes(@js($optionLabel)))"
                                    @disabled($checked || $isEliminated)
                                    :class="(@js($isEliminated) || (optimisticHintActive && precomputedEliminated.includes(@js($optionLabel)))) ? 'bg-slate-100 border-slate-200 text-slate-400 line-through opacity-50 cursor-not-allowed' : @js($isSelected ? 'bg-[#EEF2FF] border-[#4F46E5] text-[#4F46E5] cursor-pointer active:border-b active:translate-y-0.5' : 'bg-white border-slate-200/90 hover:border-indigo-200 hover:bg-[#F8F9FB] text-slate-700 cursor-pointer active:border-b active:translate-y-0.5')"
                                    class="p-3.5 rounded-2xl border border-b-2 font-bold text-sm transition flex items-center justify-between gap-3"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if($optionImage)
                                            <img src="{{ $optionImage }}" alt="{{ $optionLabel }}" class="w-10 h-10 rounded-lg object-contain bg-white border border-slate-200 p-1 shrink-0">
                                        @endif
                                        <span class="{{ $isLatin ? 'font-tech text-left' : 'text-right' }}" dir="{{ $isLatin ? 'ltr' : 'rtl' }}">{{ $optionLabel }}</span>
                                    </div>
                                    <span class="w-6 h-6 rounded-lg border text-[11px] font-bold font-tech flex items-center justify-center shrink-0 {{ $isSelected ? 'border-indigo-300 bg-white text-[#4F46E5]' : 'border-slate-200 bg-[#F8F9FB] text-slate-400' }}">
                                        {{ $idx + 1 }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if($currentQuestion['type'] === 'fill_blank')
                        <div>
                            <input
                                type="text"
                                wire:model.live="selectedAnswer"
                                @disabled($checked)
                                dir="ltr"
                                placeholder="Or type the English term here..."
                                class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-4 py-2.5 text-sm font-semibold font-tech bg-[#F8F9FB]"
                            >
                        </div>
                    @endif
                @elseif($currentQuestion['type'] === 'translation' || $currentQuestion['type'] === 'dictation')
                    @php
                        $isDictation = $currentQuestion['type'] === 'dictation';
                        $answerIsLatin = $currentQuestion['answer_is_latin'] ?? $isDictation;
                    @endphp

                    @if($isDictation)
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="toggleSentence(@js($sentenceSpeechText), @js($speechAudioUrl))"
                                class="px-5 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm inline-flex items-center gap-2 cursor-pointer transition"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                    <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                </svg>
                                <span>استمع للإملاء</span>
                            </button>
                            <button
                                type="button"
                                data-speech-text="{{ $sentenceSpeechText }}"
                                data-speech-url="{{ $speechAudioUrl ?? '' }}"
                                onclick="window.speakEnglish(this.dataset.speechText, 0.7, this.dataset.speechUrl || null)"
                                class="px-4 py-2.5 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs sm:text-sm inline-flex items-center gap-1.5 cursor-pointer transition"
                            >
                                <span>استماع بطيء</span>
                            </button>
                        </div>
                    @endif

                    @if(! empty($currentQuestion['options']))
                        <div class="flex justify-end">
                            <button
                                type="button"
                                wire:click="toggleTranslationMode"
                                @disabled($checked)
                                class="text-xs font-bold text-[#4F46E5] hover:underline cursor-pointer"
                            >
                                {{ $translationMode === 'word_bank' ? 'التبديل إلى الكتابة الحرة' : 'التبديل إلى بنك الكلمات' }}
                            </button>
                        </div>
                    @endif

                    @if(! empty($currentQuestion['options']) && $translationMode === 'word_bank')
                        {{-- Selected Word Bank Tray --}}
                        <div class="min-h-20 rounded-2xl border border-dashed border-slate-300 bg-[#F8F9FB] p-4 flex flex-wrap items-center gap-2" dir="{{ $answerIsLatin ? 'ltr' : 'rtl' }}">
                            @forelse($selectedWordIndices as $pos => $optionIdx)
                                <button
                                    type="button"
                                    wire:key="wb-sel-{{ $currentQuestion['id'] }}-{{ $pos }}-{{ $optionIdx }}"
                                    wire:click="removeWordFromAnswer({{ $pos }})"
                                    @disabled($checked)
                                    class="px-3.5 py-1.5 rounded-xl bg-white border border-b-2 active:border-b active:translate-y-0.5 border-indigo-200 text-slate-800 font-bold text-sm hover:bg-[#FEE2E2]/50 transition cursor-pointer {{ $answerIsLatin ? 'font-tech' : '' }}"
                                >
                                    {{ $currentQuestion['options'][$optionIdx] ?? '' }}
                                </button>
                            @empty
                                <span class="text-xs font-semibold text-slate-400">
                                    {{ $isDictation ? 'رتّب الكلمات التي سمعتها بالترتيب الصحيح...' : 'اختر الكلمات أدناه لبناء الترجمة الدقيقة...' }}
                                </span>
                            @endforelse
                        </div>

                        {{-- Available Word Bank Chips --}}
                        <div class="flex flex-wrap justify-center gap-2 pt-1" dir="{{ $answerIsLatin ? 'ltr' : 'rtl' }}">
                            @foreach($currentQuestion['options'] as $optIdx => $word)
                                @php
                                    $isUsed = in_array($optIdx, $selectedWordIndices, true);
                                @endphp
                                <button
                                    type="button"
                                    wire:key="wb-opt-{{ $currentQuestion['id'] }}-{{ $optIdx }}"
                                    wire:click="addWordFromBank({{ $optIdx }})"
                                    @disabled($checked || $isUsed)
                                    class="px-3.5 py-2 rounded-xl border border-b-2 font-bold text-sm transition {{ $answerIsLatin ? 'font-tech' : '' }} {{ $isUsed ? 'bg-slate-100 border-slate-200 text-transparent select-none cursor-default' : 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-700 cursor-pointer active:border-b active:translate-y-0.5' }}"
                                >
                                    {{ $word }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <input
                            type="text"
                            wire:model.live="selectedAnswer"
                            @disabled($checked)
                            dir="{{ $answerIsLatin ? 'ltr' : 'rtl' }}"
                            placeholder="{{ $isDictation ? 'Type what you heard in English...' : ($answerIsLatin ? 'Type the English translation...' : 'اكتب الترجمة العربية هنا...') }}"
                            class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-4 py-3 text-sm font-semibold bg-[#F8F9FB] {{ $answerIsLatin ? 'font-tech' : '' }}"
                        >
                    @endif

                    @if($isDictation && $checked && ! empty($currentQuestion['revealed_tokens']))
                        <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/90 p-4 space-y-1.5">
                            <p class="text-[11px] font-bold text-slate-400">النص الكامل (انقر على أي كلمة لترجمتها):</p>
                            <p class="text-sm sm:text-base font-bold font-tech text-slate-800 text-left" dir="ltr" style="unicode-bidi: isolate;">
                                @foreach($currentQuestion['revealed_tokens'] as $tok)
                                    @if($tok['is_word'])
                                        <button
                                            type="button"
                                            wire:click="inspectWord(@js($tok['text']))"
                                            class="inline border-b border-dotted border-indigo-400/70 hover:bg-indigo-50 hover:text-[#4F46E5] rounded px-0.5 cursor-pointer"
                                        >{{ $tok['text'] }}</button>
                                    @else
                                        <span>{{ $tok['text'] }}</span>
                                    @endif
                                @endforeach
                            </p>
                        </div>
                    @endif
                @elseif($currentQuestion['type'] === 'speaking')
                    <div
                        class="space-y-4"
                        x-data="{
                            listeningMic: false,
                            micStatus: '',
                            startMic() {
                                this.micStatus = '';
                                this.listeningMic = true;
                                window.startSpeechRecognition({
                                    onResult: (transcript) => {
                                        this.listeningMic = false;
                                        $wire.recordSpokenTranscript(transcript);
                                    },
                                    onError: () => {
                                        this.listeningMic = false;
                                        this.micStatus = 'تعذر التقاط الصوت؛ يمكنك الكتابة أو التقييم الذاتي أدناه.';
                                    },
                                    onUnsupported: () => {
                                        this.listeningMic = false;
                                        this.micStatus = 'المتصفح لا يدعم التعرف الصوتي المباشر؛ استخدم النطق الذاتي أو الإدخال النصي.';
                                    },
                                    onEnd: () => {
                                        this.listeningMic = false;
                                    }
                                });
                            }
                        }"
                    >
                        @if(! empty($currentQuestion['revealed_tokens']))
                            <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/90 p-4 text-left" dir="ltr" style="unicode-bidi: isolate;">
                                <p class="text-base sm:text-lg font-bold font-tech text-slate-900">
                                    @foreach($currentQuestion['revealed_tokens'] as $tok)
                                        @if($tok['is_word'])
                                            <button
                                                type="button"
                                                wire:click="inspectWord(@js($tok['text']))"
                                                class="inline border-b border-dotted border-indigo-400/70 hover:bg-indigo-50 hover:text-[#4F46E5] rounded px-0.5 cursor-pointer"
                                            >{{ $tok['text'] }}</button>
                                        @else
                                            <span>{{ $tok['text'] }}</span>
                                        @endif
                                    @endforeach
                                </p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="startMic()"
                                @disabled($checked)
                                :class="listeningMic ? 'bg-[#B91C1C] text-white animate-pulse' : 'bg-[#4F46E5] hover:bg-indigo-700 text-white'"
                                class="px-5 py-3 rounded-xl font-bold text-xs sm:text-sm inline-flex items-center gap-2 cursor-pointer transition"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                                    <line x1="12" x2="12" y1="19" y2="22"/>
                                </svg>
                                <span x-text="listeningMic ? 'جاري الاستماع لصوتك...' : 'تحدث عبر الميكروفون'">تحدث عبر الميكروفون</span>
                            </button>

                            <button
                                type="button"
                                wire:click="completeSelfSpeakingCheck"
                                @disabled($checked)
                                class="px-4 py-3 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs sm:text-sm cursor-pointer transition"
                            >
                                تقييم ذاتي (نطقتها بوضوح)
                            </button>
                        </div>

                        <p x-show="micStatus" x-text="micStatus" class="text-xs font-semibold text-[#B45309]"></p>

                        <input
                            type="text"
                            wire:model.live="selectedAnswer"
                            @disabled($checked)
                            dir="ltr"
                            placeholder="Transcript or practice typing..."
                            class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-4 py-2.5 text-sm font-semibold font-tech bg-[#F8F9FB]"
                        >

                        @if($speakingSimilarity !== null)
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-bold {{ $speakingSimilarity >= 75 ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                                <span>نسبة تطابق النطق:</span>
                                <span class="font-tech" dir="ltr">{{ $speakingSimilarity }}%</span>
                            </div>
                        @endif
                    </div>
                @elseif($currentQuestion['type'] === 'listening')
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                data-speech-text="{{ $currentQuestion['english_term'] ?? $currentQuestion['prompt'] }}"
                                data-speech-url="{{ $currentQuestion['audio_url'] ?? '' }}"
                                onclick="window.speakEnglish(this.dataset.speechText, 0.95, this.dataset.speechUrl || null)"
                                class="px-5 py-3 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm inline-flex items-center gap-2 cursor-pointer transition"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                    <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                </svg>
                                <span>تشغيل الصوت</span>
                            </button>
                            <button
                                type="button"
                                data-speech-text="{{ $currentQuestion['english_term'] ?? $currentQuestion['prompt'] }}"
                                data-speech-url="{{ $currentQuestion['audio_url'] ?? '' }}"
                                onclick="window.speakEnglish(this.dataset.speechText, 0.6, this.dataset.speechUrl || null)"
                                class="px-4 py-3 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-sm inline-flex items-center gap-2 cursor-pointer transition"
                            >
                                <span>بطيء</span>
                            </button>
                        </div>
                        <input
                            type="text"
                            wire:model.live="selectedAnswer"
                            @disabled($checked)
                            placeholder="اكتب ما سمعته..."
                            class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-4 py-3 text-sm font-semibold bg-[#F8F9FB]"
                        >
                    </div>
                @elseif($currentQuestion['type'] === 'word_matching')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                            <span>اختر مصطلحاً إنجليزياً ثم طابقه مع معناه العربي</span>
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#4F46E5] font-tech" dir="ltr">
                                {{ count($matchedPairs) }} / {{ count($currentQuestion['match_pairs'] ?? []) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {{-- English Column --}}
                            <div class="space-y-2.5" dir="ltr">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-tech px-1">
                                    Exam Terms (EN)
                                </p>
                                @foreach($currentQuestion['match_left'] ?? [] as $leftWord)
                                    @php
                                        $isMatched = isset($matchedPairs[$leftWord]);
                                        $isWrong = ($matchWrongPair['left'] ?? null) === $leftWord;
                                        $isSelected = $selectedLeftKey === $leftWord;
                                        $isHinted = ($hintedMatchPair['left'] ?? null) === $leftWord;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="match-l-{{ $currentQuestion['id'] }}-{{ $loop->index }}"
                                        wire:click="selectMatchLeft(@js($leftWord))"
                                        @disabled($isMatched || $checked)
                                        :class="(!@js($isMatched || $isWrong || $isSelected) && (@js($isHinted) || (optimisticHintActive && precomputedMatchPair && precomputedMatchPair.left === @js($leftWord)))) ? 'bg-[#FEF3C7]/70 border-amber-300 text-[#B45309] cursor-pointer' : @js($isMatched ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D] cursor-default opacity-80' : ($isWrong ? 'bg-[#FEE2E2] border-rose-400 text-[#B91C1C]' : ($isSelected ? 'bg-[#EEF2FF] border-[#4F46E5] text-[#4F46E5] ring-2 ring-indigo-100 cursor-pointer' : 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-800 cursor-pointer active:border-b active:translate-y-0.5')))"
                                        class="w-full text-left px-4 py-3 rounded-2xl border border-b-2 font-tech text-sm font-semibold transition flex items-center justify-between gap-2"
                                    >
                                        <span>{{ $leftWord }}</span>
                                        @if($isMatched)
                                            <svg class="w-4 h-4 shrink-0 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        @endif
                                    </button>
                                @endforeach
                            </div>

                            {{-- Arabic Column --}}
                            <div class="space-y-2.5" dir="rtl">
                                <p class="text-[11px] font-bold text-slate-400 px-1">
                                    المعنى / الترجمة (AR)
                                </p>
                                @foreach($currentQuestion['match_right'] ?? [] as $rightWord)
                                    @php
                                        $isMatched = in_array($rightWord, $matchedPairs, true);
                                        $isWrong = ($matchWrongPair['right'] ?? null) === $rightWord;
                                        $isSelected = $selectedRightKey === $rightWord;
                                        $isHinted = ($hintedMatchPair['right'] ?? null) === $rightWord;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="match-r-{{ $currentQuestion['id'] }}-{{ $loop->index }}"
                                        wire:click="selectMatchRight(@js($rightWord))"
                                        @disabled($isMatched || $checked)
                                        :class="(!@js($isMatched || $isWrong || $isSelected) && (@js($isHinted) || (optimisticHintActive && precomputedMatchPair && precomputedMatchPair.right === @js($rightWord)))) ? 'bg-[#FEF3C7]/70 border-amber-300 text-[#B45309] cursor-pointer' : @js($isMatched ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D] cursor-default opacity-80' : ($isWrong ? 'bg-[#FEE2E2] border-rose-400 text-[#B91C1C]' : ($isSelected ? 'bg-[#EEF2FF] border-[#4F46E5] text-[#4F46E5] ring-2 ring-indigo-100 cursor-pointer' : 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-800 cursor-pointer active:border-b active:translate-y-0.5')))"
                                        class="w-full text-right px-4 py-3 rounded-2xl border border-b-2 text-sm font-bold transition flex items-center justify-between gap-2"
                                    >
                                        <span>{{ $rightWord }}</span>
                                        @if($isMatched)
                                            <svg class="w-4 h-4 shrink-0 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </main>

    {{-- Fixed Bottom Feedback Drawer --}}
    @if(! $completed && ! $failedOutOfHearts && $currentQuestion)
        <footer
            class="fixed bottom-0 inset-x-0 z-30 border-t transition-colors {{ ! $checked ? 'border-slate-200/90 bg-white/95 backdrop-blur-md' : ($isCorrect ? 'border-emerald-200 bg-[#DCFCE7]' : 'border-rose-200 bg-[#FEE2E2]') }}"
            style="padding-bottom: env(safe-area-inset-bottom, 0px);"
        >
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                @if(! $checked)
                    <div class="hidden sm:block text-xs font-bold text-slate-400">
                        السؤال {{ $currentIndex + 1 }} من {{ count($questions) }}
                    </div>
                    @if($currentQuestion['type'] === 'word_matching')
                        <span class="w-full sm:w-auto text-center px-6 py-2.5 rounded-xl bg-[#EEF2FF] text-[#4F46E5] font-bold text-xs sm:text-sm">
                            طابق كل الأزواج للمتابعة ({{ count($matchedPairs) }}/{{ count($currentQuestion['match_pairs'] ?? []) }})
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="checkAnswer"
                            wire:loading.attr="disabled"
                            wire:target="checkAnswer"
                            @disabled(! $this->canCheck())
                            class="w-full sm:w-auto px-8 py-3 rounded-xl font-bold text-sm transition inline-flex items-center justify-center gap-2 {{ $this->canCheck() ? 'bg-[#4F46E5] hover:bg-indigo-700 text-white shadow-xs cursor-pointer' : 'bg-slate-100 border border-slate-200 text-slate-400 cursor-not-allowed' }}"
                        >
                            <span wire:loading.remove wire:target="checkAnswer">تحقق من الإجابة</span>
                            <span wire:loading wire:target="checkAnswer">جاري التحقق...</span>
                        </button>
                    @endif
                @elseif($isCorrect)
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-white text-[#15803D] flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm sm:text-base font-extrabold text-[#15803D]">إجابة صحيحة! أحسنت</p>
                            @if($feedbackArabicExplanation)
                                <p class="text-xs font-semibold text-emerald-800 mt-0.5">{{ $feedbackArabicExplanation }}</p>
                            @endif
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="nextQuestion"
                        class="w-full sm:w-auto px-8 py-3 rounded-xl bg-[#15803D] hover:bg-emerald-800 text-white font-bold text-sm transition cursor-pointer shrink-0"
                    >
                        متابعة
                    </button>
                @else
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-white text-[#B91C1C] flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <p class="text-sm sm:text-base font-extrabold text-[#B91C1C]">إجابة غير صحيحة</p>
                            <p class="text-xs sm:text-sm font-bold text-rose-900">
                                الإجابة الصحيحة: <span class="underline">{{ $feedbackCorrectAnswer }}</span>
                            </p>
                            @if($feedbackArabicExplanation || $feedbackHint)
                                <div class="text-xs text-rose-900/90 bg-white/60 rounded-lg px-2.5 py-1.5 mt-1">
                                    <span class="font-extrabold">لماذا هذا مهم في الامتحان / الشرح:</span>
                                    <span>{{ $feedbackArabicExplanation ?: '' }}</span>
                                    @if($feedbackHint)
                                        <span>{{ $feedbackArabicExplanation ? ' — ' : '' }}{{ $feedbackHint }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="nextQuestion"
                        class="w-full sm:w-auto px-8 py-3 rounded-xl bg-[#B91C1C] hover:bg-red-800 text-white font-bold text-sm transition cursor-pointer shrink-0"
                    >
                        فهمت، متابعة
                    </button>
                @endif
            </div>
        </footer>
    @endif
</div>
