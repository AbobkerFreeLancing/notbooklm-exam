<div class="space-y-6 pb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">راديو الامتحان والبودكاست (Exam Radio)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">استمع لشرح صوتي قصير للمفهوم التقني دون نص مسبق، ثم أجب عن سؤال الفهم السمعي.</p>
        </div>
        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
            ← العودة لمسار الامتحان
        </a>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach($episodes as $idx => $ep)
            <button
                type="button"
                wire:click="selectEpisode({{ $idx }})"
                class="px-4 py-2 rounded-xl text-xs font-bold border transition cursor-pointer {{ $episodeIndex === $idx ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-white text-slate-600 border-slate-200/90 hover:bg-slate-50' }}"
            >
                {{ $ep['title'] }}
            </button>
        @endforeach
    </div>

    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 space-y-5 shadow-xs" x-data="{ slow: false, playing: false }">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $activeEpisode['title'] }}</h2>
                <p class="text-xs text-slate-400 font-semibold mt-0.5">المدة التقريبية: {{ $activeEpisode['duration'] }}</p>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="
                        $wire.markListened();
                        window.speakSentence(@js($activeEpisode['script_en']), {
                            slow: slow,
                            onStateChange: (s) => { playing = s; }
                        });
                    "
                    :class="playing ? 'bg-[#4F46E5] text-white' : 'bg-[#EEF2FF] text-[#4F46E5] hover:bg-indigo-100'"
                    class="px-4 py-2.5 rounded-xl border border-indigo-200 text-xs sm:text-sm font-bold cursor-pointer transition"
                >
                    <span x-text="playing ? 'إيقاف البث' : 'تشغيل الحلقة الصوتية'">تشغيل الحلقة الصوتية</span>
                </button>

                <button
                    type="button"
                    @click="slow = !slow"
                    :class="slow ? 'bg-[#FEF3C7] border-amber-300 text-[#B45309]' : 'bg-[#F8F9FB] border-slate-200 text-slate-600'"
                    class="px-3 py-2.5 rounded-xl border text-xs font-bold cursor-pointer transition"
                >
                    بطيء
                </button>
            </div>
        </div>

        @if(! $answered)
            <div class="rounded-2xl bg-[#F8F9FB] border border-dashed border-slate-300 p-4 text-xs font-semibold text-slate-500 text-center">
                النص المكتوب مخفي أثناء الاستماع لقياس الفهم السمعي — سيظهر بعد إجابتك عن السؤال.
            </div>
        @elseif($showTranscript)
            <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/80 p-4 text-left" dir="ltr">
                <p class="text-xs font-bold text-[#4F46E5] mb-1">Episode Transcript</p>
                <p class="text-sm font-tech text-slate-800 leading-relaxed">{{ $activeEpisode['script_en'] }}</p>
            </div>
        @endif

        <div class="space-y-3 pt-2">
            <h3 class="text-sm font-extrabold text-slate-900">{{ $activeEpisode['question']['prompt'] }}</h3>
            <div class="space-y-2.5">
                @foreach($activeEpisode['question']['options'] as $opt)
                    @php
                        $isSelected = $selectedOption === $opt;
                        $isCorrectOption = $opt === $activeEpisode['question']['correct'];
                    @endphp
                    <button
                        type="button"
                        wire:click="submitAnswer(@js($opt))"
                        @disabled($answered)
                        class="w-full text-right p-3.5 rounded-xl border text-xs sm:text-sm font-bold transition {{ $answered && $isCorrectOption ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D]' : ($answered && $isSelected && ! $isCorrectOption ? 'bg-[#FEE2E2] border-rose-300 text-[#B91C1C]' : 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-800 cursor-pointer') }}"
                    >
                        {{ $opt }}
                    </button>
                @endforeach
            </div>

            @if($answered)
                <div class="rounded-xl px-4 py-3 text-xs sm:text-sm font-bold {{ $isCorrect ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                    {{ $isCorrect ? 'فهم سمعي ممتاز!' : 'تم إظهار النص الإنجليزي أعلاه لمراجعة النقاط التي فاتتك.' }}
                    @if($xpAwarded > 0)
                        <span class="font-tech mx-1" dir="ltr">(+{{ $xpAwarded }} XP)</span>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>
