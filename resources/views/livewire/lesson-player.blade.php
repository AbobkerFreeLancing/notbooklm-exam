<div
    class="min-h-screen flex flex-col justify-between bg-white"
    x-data
    @feedback-tone.window="window.playFeedbackTone($event.detail.isCorrect)"
>
    {{-- Top Distraction-Free Bar --}}
    <header class="max-w-3xl w-full mx-auto px-4 sm:px-6 pt-6 pb-4 flex items-center gap-4">
        <a
            href="{{ route('learn') }}"
            title="إغلاق والعودة للمسار"
            class="w-10 h-10 rounded-2xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center text-xl font-black transition"
        >
            ✕
        </a>

        @if($isReviewMode)
            <span class="hidden sm:inline-flex items-center gap-1 px-3 py-1 rounded-xl bg-amber-100 text-amber-800 text-xs font-black shrink-0">
                🧠 مراجعة ذكية
            </span>
        @endif

        <div class="flex-1 h-4 bg-slate-200 rounded-full overflow-hidden">
            <div
                class="h-full bg-emerald-500 rounded-full transition-all duration-500"
                style="width: {{ $this->progressPercentage() }}%"
            ></div>
        </div>

        <div class="flex items-center gap-1.5 px-3 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 font-black font-tech" dir="ltr">
            <span>❤️</span>
            <span>{{ $hearts }}</span>
        </div>
    </header>

    @if($isReviewMode && ! $completed)
        <div class="max-w-3xl w-full mx-auto px-4 sm:px-6 pb-2">
            <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-amber-800">
                <span>
                    @if($focusTermTitle)
                        🎯 تدريب سريع على المصطلح: <span class="font-tech" dir="ltr">{{ $focusTermTitle }}</span>
                    @else
                        📋 الأسئلة المستحقة للمراجعة اليوم: <span class="font-black font-tech" dir="ltr">{{ $dueSummaryCount }}</span>
                    @endif
                </span>
                <span class="px-2.5 py-0.5 rounded-lg bg-white border border-amber-200 text-amber-700 font-black font-tech" dir="ltr">
                    ⭐ +{{ $sessionXpEarned }} XP
                </span>
            </div>
        </div>
    @endif

    {{-- Main Question / Summary Content --}}
    <main class="flex-1 max-w-2xl w-full mx-auto px-4 sm:px-6 py-6 pb-36 flex flex-col justify-center">
        @if($isReviewMode && count($questions) === 0 && ! $completed)
            <div class="text-center space-y-5 py-10">
                <div class="text-6xl">🎉</div>
                <h1 class="text-3xl font-black text-slate-800">لا توجد أسئلة مستحقة للمراجعة حالياً!</h1>
                <p class="text-slate-500 font-semibold">لقد راجعت جميع المصطلحات المستحقة. أكمل دروساً جديدة لتوسيع بنك المراجعة.</p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black transition"
                    >
                        العودة للمسار التعليمي
                    </a>
                    <a
                        href="{{ route('glossary') }}"
                        class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 border-b-4 border-slate-300 active:border-b-0 active:translate-y-1 text-slate-700 font-black transition"
                    >
                        تصفح القاموس
                    </a>
                </div>
            </div>
        @elseif($failedOutOfHearts)
            <div class="text-center space-y-6 py-8">
                <div class="text-6xl">💔</div>
                <h1 class="text-3xl font-black text-slate-800">نفدت القلوب!</h1>
                <p class="text-slate-500 font-semibold">
                    يمكنك تعويض قلب فوراً عبر جلسة مراجعة سريعة، أو انتظار الشحن التلقائي
                    @if($nextHeartMinutes)
                        <span class="font-bold text-rose-600">(القلب القادم خلال {{ $nextHeartMinutes }} دقيقة)</span>.
                    @else
                        (قلب واحد كل ساعتين).
                    @endif
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ route('review') }}"
                        class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black transition text-center"
                    >
                        ❤️ مراجعة سريعة لتعويض قلب
                    </a>
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 border-b-4 border-slate-300 active:border-b-0 active:translate-y-1 text-slate-700 font-black transition text-center"
                    >
                        ⏳ انتظار الشحن والعودة للمسار
                    </a>
                </div>
            </div>
        @elseif($completed)
            <div class="text-center space-y-6 py-8">
                <div class="text-6xl">{{ ($completionSummary['passed'] ?? false) ? '🎉' : '📘' }}</div>
                <div class="space-y-2">
                    <h1 class="text-3xl font-black text-slate-800">
                        @if($isReviewMode)
                            أحسنت! اكتملت جلسة المراجعة الذكية
                        @else
                            {{ ($completionSummary['passed'] ?? false) ? 'أحسنت! تم إتمام الدرس' : 'انتهى الدرس' }}
                        @endif
                    </h1>
                    <p class="text-slate-500 font-semibold">
                        @if($isReviewMode)
                            تم تحديث مواعيد التكرار المتباعد (SM-2) لكل مصطلح في هذه الجلسة.
                        @else
                            {{ ($completionSummary['passed'] ?? false) ? 'تم تسجيل تقدمك وفتح الدرس التالي في المسار.' : 'تحتاج إلى نسبة 70% فأكثر لفتح الدرس التالي.' }}
                        @endif
                    </p>
                    @if($isReviewMode && ($completionSummary['heart_earned'] ?? false))
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 font-black text-sm">
                            ❤️ تم تعويض +1 قلب لمواصلة التعلم!
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
                    <div class="rounded-2xl bg-amber-50 border-2 border-amber-200 p-4">
                        <p class="text-xs font-bold text-amber-700">النقاط المكتسبة</p>
                        <p class="text-2xl font-black text-amber-600 font-tech mt-1" dir="ltr">+{{ $completionSummary['xp_awarded'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50 border-2 border-emerald-200 p-4">
                        <p class="text-xs font-bold text-emerald-700">الدقة</p>
                        <p class="text-2xl font-black text-emerald-600 font-tech mt-1" dir="ltr">{{ $completionSummary['score_percentage'] ?? 0 }}%</p>
                    </div>
                    <div class="rounded-2xl bg-orange-50 border-2 border-orange-200 p-4">
                        <p class="text-xs font-bold text-orange-700">السلسلة</p>
                        <p class="text-2xl font-black text-orange-600 font-tech mt-1" dir="ltr">🔥 {{ $completionSummary['current_streak'] ?? 0 }}</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-4">
                    <a
                        href="{{ route('learn') }}"
                        class="w-full sm:w-auto px-10 py-4 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black text-lg transition text-center"
                    >
                        العودة للمسار التعليمي
                    </a>
                    @if(! ($completionSummary['passed'] ?? false))
                        <button
                            type="button"
                            wire:click="retry"
                            class="w-full sm:w-auto px-8 py-4 rounded-2xl bg-sky-500 hover:bg-sky-400 border-b-4 border-sky-700 active:border-b-0 active:translate-y-1 text-white font-black transition cursor-pointer"
                        >
                            أعد الدرس الآن
                        </button>
                    @endif
                </div>
            </div>
        @elseif($currentQuestion)
            <div class="space-y-8" wire:key="question-card-{{ $currentQuestion['id'] }}-{{ $currentIndex }}">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <span class="px-3 py-1 rounded-xl bg-slate-100 text-slate-500 text-xs font-extrabold">
                            @switch($currentQuestion['type'])
                                @case('multiple_choice') اختر الإجابة الصحيحة @break
                                @case('translation') رتّب الترجمة الصحيحة @break
                                @case('fill_blank') أكمل الفراغ @break
                                @case('listening') استمع واكتب @break
                            @endswitch
                        </span>

                        @php
                            $speechText = $currentQuestion['english_term'] ?: ($currentQuestion['type'] === 'fill_blank' ? str_replace('___', '', $currentQuestion['prompt']) : null);
                            $speechAudioUrl = $currentQuestion['audio_url'] ?? null;
                        @endphp

                        @if($speechText || $speechAudioUrl)
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onclick="speakEnglish(@js($speechText), 0.95, @js($speechAudioUrl))"
                                    title="نطق عادي"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-600 border border-b-2 border-sky-200 active:border-b-0 active:translate-y-0.5 text-xs font-bold cursor-pointer transition"
                                >
                                    <span>🔊</span>
                                    @if($currentQuestion['english_term'])
                                        <span class="font-tech" dir="ltr">{{ $currentQuestion['english_term'] }}</span>
                                    @else
                                        <span>استمع</span>
                                    @endif
                                </button>
                                <button
                                    type="button"
                                    onclick="speakEnglish(@js($speechText), 0.6, @js($speechAudioUrl))"
                                    title="نطق بطيء"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 border border-b-2 border-slate-200 active:border-b-0 active:translate-y-0.5 text-xs font-bold cursor-pointer transition"
                                >
                                    <span>🐢</span>
                                    <span>بطيء</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 leading-snug">
                        @if($currentQuestion['type'] === 'fill_blank')
                            <span class="font-tech block text-left" dir="ltr">
                                {!! str_replace(
                                    '___',
                                    '<span class="inline-block min-w-28 px-3 py-0.5 mx-1 rounded-xl border-b-4 border-sky-400 bg-sky-50 text-sky-700 text-center">'.e($selectedAnswer !== '' ? $selectedAnswer : '______').'</span>',
                                    e($currentQuestion['prompt'])
                                ) !!}
                            </span>
                        @else
                            {{ $currentQuestion['prompt'] }}
                        @endif
                    </h1>
                </div>

                {{-- Question Interaction Area --}}
                @if($currentQuestion['type'] === 'multiple_choice' || $currentQuestion['type'] === 'fill_blank')
                    @if(! empty($currentQuestion['options']))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($currentQuestion['options'] as $idx => $option)
                                @php
                                    $isSelected = $selectedAnswer === $option;
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectOption(@js($option))"
                                    @disabled($checked)
                                    class="text-right p-4 rounded-2xl border-2 border-b-4 active:border-b-0 active:translate-y-1 font-bold text-base transition cursor-pointer flex items-center justify-between gap-3 {{ $isSelected ? 'bg-sky-50 border-sky-500 text-sky-700' : 'bg-white border-slate-200 hover:bg-slate-50 text-slate-700' }}"
                                >
                                    <span>{{ $option }}</span>
                                    <span class="w-7 h-7 rounded-lg border text-xs font-black font-tech flex items-center justify-center shrink-0 {{ $isSelected ? 'border-sky-400 bg-sky-100 text-sky-700' : 'border-slate-200 text-slate-400' }}">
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
                                placeholder="أو اكتب المصطلح الإنجليزي هنا..."
                                class="w-full rounded-2xl border-2 border-slate-200 focus:border-sky-500 focus:outline-none px-4 py-3 text-sm font-bold font-tech"
                            >
                        </div>
                    @endif
                @elseif($currentQuestion['type'] === 'translation')
                    @if(! empty($currentQuestion['options']))
                        {{-- Selected Word Bank Tray --}}
                        <div class="min-h-20 rounded-3xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 flex flex-wrap items-center gap-2">
                            @forelse($selectedWordIndices as $pos => $optionIdx)
                                <button
                                    type="button"
                                    wire:click="removeWordFromAnswer({{ $pos }})"
                                    @disabled($checked)
                                    class="px-4 py-2 rounded-2xl bg-white border-2 border-b-4 active:border-b-0 active:translate-y-1 border-sky-300 text-slate-800 font-bold text-sm hover:bg-rose-50 transition cursor-pointer"
                                >
                                    {{ $currentQuestion['options'][$optionIdx] ?? '' }}
                                </button>
                            @empty
                                <span class="text-sm font-semibold text-slate-400">اضغط على الكلمات بالأسفل لتكوين الترجمة الصحيحة...</span>
                            @endforelse
                        </div>

                        {{-- Available Word Bank Chips --}}
                        <div class="flex flex-wrap justify-center gap-2.5 pt-2">
                            @foreach($currentQuestion['options'] as $optIdx => $word)
                                @php
                                    $isUsed = in_array($optIdx, $selectedWordIndices, true);
                                @endphp
                                <button
                                    type="button"
                                    wire:click="addWordFromBank({{ $optIdx }})"
                                    @disabled($checked || $isUsed)
                                    class="px-4 py-2.5 rounded-2xl border-2 border-b-4 font-bold text-sm transition {{ $isUsed ? 'bg-slate-100 border-slate-200 text-transparent select-none cursor-default' : 'bg-white border-slate-200 hover:bg-slate-50 text-slate-700 cursor-pointer active:border-b-0 active:translate-y-1' }}"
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
                            placeholder="اكتب الترجمة هنا..."
                            class="w-full rounded-2xl border-2 border-slate-200 focus:border-sky-500 focus:outline-none px-4 py-3.5 text-base font-bold"
                        >
                    @endif
                @elseif($currentQuestion['type'] === 'listening')
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                onclick="speakEnglish(@js($currentQuestion['english_term'] ?? $currentQuestion['prompt']), 0.95, @js($currentQuestion['audio_url'] ?? null))"
                                class="px-6 py-4 rounded-2xl bg-sky-500 hover:bg-sky-400 border-b-4 border-sky-700 active:border-b-0 active:translate-y-1 text-white font-black inline-flex items-center gap-3 cursor-pointer transition"
                            >
                                <span>🔊</span>
                                <span>تشغيل الصوت</span>
                            </button>
                            <button
                                type="button"
                                onclick="speakEnglish(@js($currentQuestion['english_term'] ?? $currentQuestion['prompt']), 0.6, @js($currentQuestion['audio_url'] ?? null))"
                                class="px-5 py-4 rounded-2xl bg-slate-100 hover:bg-slate-200 border-b-4 border-slate-300 active:border-b-0 active:translate-y-1 text-slate-700 font-black inline-flex items-center gap-2 cursor-pointer transition"
                            >
                                <span>🐢</span>
                                <span>بطيء</span>
                            </button>
                        </div>
                        <input
                            type="text"
                            wire:model.live="selectedAnswer"
                            @disabled($checked)
                            placeholder="اكتب ما سمعته..."
                            class="w-full rounded-2xl border-2 border-slate-200 focus:border-sky-500 focus:outline-none px-4 py-3.5 text-base font-bold"
                        >
                    </div>
                @endif
            </div>
        @endif
    </main>

    {{-- Fixed Bottom Feedback Drawer --}}
    @if(! $completed && ! $failedOutOfHearts && $currentQuestion)
        <footer class="fixed bottom-0 inset-x-0 z-30 border-t-2 transition-colors {{ ! $checked ? 'border-slate-200 bg-white' : ($isCorrect ? 'border-emerald-200 bg-emerald-100' : 'border-rose-200 bg-rose-100') }}">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 sm:py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                @if(! $checked)
                    <div class="hidden sm:block text-xs font-bold text-slate-400">
                        السؤال {{ $currentIndex + 1 }} من {{ count($questions) }}
                    </div>
                    <button
                        type="button"
                        wire:click="checkAnswer"
                        @disabled(! $this->canCheck())
                        class="w-full sm:w-auto px-10 py-3.5 rounded-2xl font-black text-base transition {{ $this->canCheck() ? 'bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white cursor-pointer' : 'bg-slate-200 border-b-4 border-slate-300 text-slate-400 cursor-not-allowed' }}"
                    >
                        تحقق من الإجابة
                    </button>
                @elseif($isCorrect)
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-white text-emerald-600 flex items-center justify-center text-2xl font-black shadow-sm">
                            ✓
                        </div>
                        <div>
                            <p class="text-lg font-black text-emerald-800">إجابة صحيحة! أحسنت</p>
                            @if($feedbackArabicExplanation)
                                <p class="text-xs font-bold text-emerald-700">{{ $feedbackArabicExplanation }}</p>
                            @endif
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="nextQuestion"
                        class="w-full sm:w-auto px-10 py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 border-b-4 border-emerald-800 active:border-b-0 active:translate-y-1 text-white font-black text-base transition cursor-pointer"
                    >
                        متابعة
                    </button>
                @else
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-full bg-white text-rose-600 flex items-center justify-center text-2xl font-black shadow-sm shrink-0">
                            ✕
                        </div>
                        <div class="space-y-1">
                            <p class="text-lg font-black text-rose-800">إجابة غير صحيحة</p>
                            <p class="text-sm font-bold text-rose-700">
                                الإجابة الصحيحة: <span class="underline">{{ $feedbackCorrectAnswer }}</span>
                                @if($feedbackArabicExplanation)
                                    <span class="text-rose-600">({{ $feedbackArabicExplanation }})</span>
                                @endif
                            </p>
                            @if($feedbackHint)
                                <p class="text-xs font-semibold text-rose-600">💡 {{ $feedbackHint }}</p>
                            @endif
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="nextQuestion"
                        class="w-full sm:w-auto px-10 py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-500 border-b-4 border-rose-800 active:border-b-0 active:translate-y-1 text-white font-black text-base transition cursor-pointer shrink-0"
                    >
                        فهمت، متابعة
                    </button>
                @endif
            </div>
        </footer>
    @endif
</div>
