<div
    class="space-y-6 pb-8"
    x-data
    @speak-term.window="window.speakEnglish($event.detail.text, 0.95)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">قصص وحوارات الامتحان الأكاديمية</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">اقرأ واستمع لحوارات دراسية قصيرة بلغة الامتحان، وانقر على أي كلمة إنجليزية لترجمتها ونطقها.</p>
        </div>
        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
            ← العودة لمسار الامتحان
        </a>
    </div>

    {{-- Story Selector Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach($stories as $idx => $story)
            <button
                type="button"
                wire:click="selectStory({{ $idx }})"
                class="px-4 py-2 rounded-xl text-xs font-bold border transition cursor-pointer {{ $selectedStoryIndex === $idx ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-white text-slate-600 border-slate-200/90 hover:bg-slate-50' }}"
            >
                {{ $story['title_ar'] }}
            </button>
        @endforeach
    </div>

    {{-- Active Story Notebook Card --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <span class="inline-block text-[11px] font-bold text-[#4F46E5] bg-[#EEF2FF] px-2.5 py-0.5 rounded-lg font-tech" dir="ltr">
                    {{ $activeStory['title'] }}
                </span>
                <h2 class="text-lg font-extrabold text-slate-900 mt-1">{{ $activeStory['title_ar'] }}</h2>
                <p class="text-xs text-slate-500">{{ $activeStory['subtitle'] }}</p>
            </div>
        </div>

        {{-- Dialogue Lines --}}
        <div class="space-y-3.5">
            @foreach($tokenizedLines as $line)
                <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/80 p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-[#4F46E5]">{{ $line['speaker'] }}</span>
                        <button
                            type="button"
                            onclick="speakEnglish(@js($line['en']), 0.95)"
                            title="استمع للجملة"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 text-[#4F46E5] text-[11px] font-bold cursor-pointer"
                        >
                            <span>استمع</span>
                        </button>
                    </div>
                    <p class="text-sm sm:text-base font-bold font-tech text-slate-900 text-left" dir="ltr" style="unicode-bidi: isolate;">
                        @foreach($line['tokens'] as $tok)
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
                    <p class="text-xs text-slate-500">{{ $line['ar'] }}</p>
                </div>
            @endforeach
        </div>

        @if($inspectedWord)
            <div x-data @click.outside="$wire.closeWordPopover()" class="rounded-2xl bg-white border border-indigo-200 shadow-md p-4 space-y-1">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold font-tech text-[#4F46E5]" dir="ltr">{{ $inspectedWord['word'] }}</span>
                        <span class="text-slate-300">&bull;</span>
                        <span class="text-sm font-extrabold text-[#15803D]">{{ $inspectedWord['translation'] }}</span>
                    </div>
                    <button type="button" wire:click="closeWordPopover" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                </div>
                <p class="text-xs text-slate-600">{{ $inspectedWord['explanation'] }}</p>
            </div>
        @endif

        {{-- Comprehension Check --}}
        <div class="pt-4 border-t border-slate-100 space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900">{{ $activeStory['question']['prompt'] }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($activeStory['question']['options'] as $opt)
                    @php
                        $isSelected = $selectedOption === $opt;
                        $isCorrectOption = $opt === $activeStory['question']['correct'];
                    @endphp
                    <button
                        type="button"
                        wire:click="submitComprehension(@js($opt))"
                        @disabled($answered)
                        class="text-right p-3.5 rounded-xl border text-xs sm:text-sm font-bold transition {{ $answered && $isCorrectOption ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D]' : ($answered && $isSelected && ! $isCorrectOption ? 'bg-[#FEE2E2] border-rose-300 text-[#B91C1C]' : 'bg-white border-slate-200 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-700 cursor-pointer') }}"
                    >
                        {{ $opt }}
                    </button>
                @endforeach
            </div>

            @if($answered)
                <div class="rounded-xl px-4 py-3 text-xs sm:text-sm font-bold {{ $isCorrect ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                    {{ $isCorrect ? 'إجابة صحيحة! أحسنت فهم السياق.' : 'راجع الإجابة الصحيحة المظللة بالأخضر أعلاه.' }}
                    @if($xpAwarded > 0)
                        <span class="font-tech mx-1" dir="ltr">(+{{ $xpAwarded }} XP)</span>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>
