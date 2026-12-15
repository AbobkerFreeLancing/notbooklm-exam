<div class="space-y-6 max-w-2xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">🧠 المراجعة الذكية (SM-2)</h1>
            <p class="text-sm text-slate-500 mt-1">راجع المصطلحات المستحقة اليوم وقيم مدى تذكرك لها.</p>
        </div>
        <span class="px-3.5 py-1.5 rounded-xl bg-amber-100 text-amber-800 text-xs font-black font-tech" dir="ltr">
            {{ $dueCount }} due
        </span>
    </div>

    @if($lastScheduledLabel)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-bold text-emerald-700">
            ✓ {{ $lastScheduledLabel }}
        </div>
    @endif

    @if($currentCard && $currentCard->term)
        @php
            $term = $currentCard->term;
        @endphp

        <div class="bg-white rounded-3xl border-2 border-slate-200 shadow-sm overflow-hidden">
            {{-- Flashcard Header --}}
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span class="text-xs font-extrabold text-slate-500">
                    {{ $term->module?->title_ar ?? 'مصطلح تقني' }}
                </span>
                <span class="text-xs font-bold text-slate-400 font-tech" dir="ltr">
                    Rep: {{ $currentCard->repetitions }} &bull; EF: {{ number_format($currentCard->ease_factor, 2) }}
                </span>
            </div>

            {{-- Flashcard Body --}}
            <div class="p-8 text-center space-y-5">
                <div class="space-y-2" dir="ltr">
                    <h2 class="text-3xl font-black text-slate-900 font-tech">{{ $term->english_term }}</h2>
                    @if($term->phonetic)
                        <p class="text-sm text-slate-400 font-tech">/{{ $term->phonetic }}/</p>
                    @endif
                </div>

                <div>
                    <button
                        type="button"
                        onclick="speakEnglish(@js($term->english_term))"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-sky-100 hover:bg-sky-200 text-sky-700 border-b-2 border-sky-300 font-bold text-sm cursor-pointer transition"
                    >
                        <span>🔊</span>
                        <span>نطق المصطلح</span>
                    </button>
                </div>

                @if(! $revealed)
                    <div class="pt-4">
                        <button
                            type="button"
                            wire:click="reveal"
                            class="w-full sm:w-auto px-10 py-3.5 rounded-2xl bg-amber-500 hover:bg-amber-400 border-b-4 border-amber-700 active:border-b-0 active:translate-y-1 text-white font-black transition cursor-pointer"
                        >
                            اكشف الترجمة
                        </button>
                    </div>
                @else
                    <div class="pt-4 border-t border-slate-200 space-y-4">
                        <div>
                            <p class="text-xs font-bold text-slate-400">الترجمة العربية</p>
                            <p class="text-2xl font-black text-emerald-700 mt-1">{{ $term->arabic_translation }}</p>
                        </div>

                        @if($term->context_example)
                            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-left" dir="ltr">
                                <p class="text-xs font-bold text-slate-400 mb-1">Context Example</p>
                                <p class="text-sm text-slate-700 font-tech">{{ $term->context_example }}</p>
                            </div>
                        @endif

                        <div class="pt-2">
                            <p class="text-xs font-extrabold text-slate-500 mb-3">كيف كان تذكرك لهذا المصطلح؟</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <button
                                    type="button"
                                    wire:click="rate({{ $term->id }}, 'again')"
                                    class="py-3 px-3 rounded-2xl bg-rose-500 hover:bg-rose-400 border-b-4 border-rose-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm cursor-pointer transition"
                                >
                                    إعادة
                                    <span class="block text-[11px] font-normal opacity-90">10 دقائق</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="rate({{ $term->id }}, 'hard')"
                                    class="py-3 px-3 rounded-2xl bg-amber-500 hover:bg-amber-400 border-b-4 border-amber-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm cursor-pointer transition"
                                >
                                    صعب
                                    <span class="block text-[11px] font-normal opacity-90">فاصل أقصر</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="rate({{ $term->id }}, 'good')"
                                    class="py-3 px-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm cursor-pointer transition"
                                >
                                    جيد
                                    <span class="block text-[11px] font-normal opacity-90">SM-2</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="rate({{ $term->id }}, 'easy')"
                                    class="py-3 px-3 rounded-2xl bg-sky-500 hover:bg-sky-400 border-b-4 border-sky-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm cursor-pointer transition"
                                >
                                    سهل
                                    <span class="block text-[11px] font-normal opacity-90">فاصل أطول</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="bg-white rounded-3xl border-2 border-emerald-200 p-10 text-center space-y-4">
            <div class="text-5xl">🎉</div>
            <h2 class="text-2xl font-black text-slate-800">لا توجد مصطلحات مستحقة للمراجعة الآن!</h2>
            <p class="text-sm text-slate-500 font-semibold">
                @if($reviewedCount > 0)
                    لقد راجعت {{ $reviewedCount }} مصطلحاً في هذه الجلسة. أكمل دروساً جديدة لإضافة مصطلحات أخرى.
                @else
                    أكمل الدروس في المسار التعليمي لتبدأ جدولة المصطلحات للمراجعة الذكية.
                @endif
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-3 pt-2">
                <a href="{{ route('learn') }}" class="px-6 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 text-white font-black text-sm transition">
                    العودة للمسار التعليمي
                </a>
                <a href="{{ route('glossary') }}" class="px-6 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 border-b-4 border-slate-300 text-slate-700 font-black text-sm transition">
                    تصفح القاموس
                </a>
            </div>
        </div>
    @endif
</div>
