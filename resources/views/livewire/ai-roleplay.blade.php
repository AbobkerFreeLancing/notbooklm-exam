<div class="space-y-6 pb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">المحادثة التفاعلية الذكية (Exam Roleplay)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">تدرب على الإجابة الشفهية والكتابية لمواقف وأسئلة الامتحان مع تلميحات لغوية فورية.</p>
        </div>
        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
            ← العودة لمسار الامتحان
        </a>
    </div>

    {{-- Scenario Selector --}}
    <div class="flex flex-wrap gap-2">
        @foreach($scenarios as $idx => $scenario)
            <button
                type="button"
                wire:click="selectScenario({{ $idx }})"
                class="px-4 py-2 rounded-xl text-xs font-bold border transition cursor-pointer {{ $scenarioIndex === $idx ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-white text-slate-600 border-slate-200/90 hover:bg-slate-50' }}"
            >
                {{ $scenario['title'] }}
            </button>
        @endforeach
    </div>

    {{-- Chat Workspace --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <span class="text-xs font-bold font-tech text-[#4F46E5]" dir="ltr">{{ $activeScenario['subtitle'] }}</span>
            @if(! $completed && $currentHint)
                <button type="button" wire:click="toggleHint" class="px-3 py-1 rounded-lg bg-[#FEF3C7] text-[#B45309] text-xs font-bold cursor-pointer">
                    {{ $showHint ? 'إخفاء التلميح' : 'تلميح لغوي' }}
                </button>
            @endif
        </div>

        @if($showHint && $currentHint)
            <div class="rounded-xl bg-amber-50/80 border border-amber-200 px-4 py-2.5 text-xs font-bold text-amber-900">
                {{ $currentHint }}
            </div>
        @endif

        <div class="space-y-3 max-h-96 overflow-y-auto">
            @foreach($messages as $msg)
                <div class="flex {{ $msg['sender'] === 'student' ? 'justify-start' : 'justify-end' }}">
                    <div class="max-w-lg rounded-2xl p-4 space-y-1.5 {{ $msg['sender'] === 'student' ? 'bg-[#EEF2FF] border border-indigo-200 text-slate-900' : 'bg-[#F8F9FB] border border-slate-200/90 text-slate-800' }}">
                        <p class="text-xs sm:text-sm font-semibold leading-relaxed">{{ $msg['text'] }}</p>
                        @if(! empty($msg['en_text']))
                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/60" dir="ltr">
                                <span class="text-xs font-tech text-[#4F46E5]">{{ $msg['en_text'] }}</span>
                                <button
                                    type="button"
                                    onclick="speakEnglish(@js($msg['en_text']), 0.95)"
                                    class="text-[11px] font-bold text-slate-500 hover:text-[#4F46E5] cursor-pointer shrink-0"
                                >
                                    استمع
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($completed)
            <div class="rounded-2xl bg-[#DCFCE7] border border-emerald-200 p-4 flex flex-wrap items-center justify-between gap-3">
                <span class="text-sm font-bold text-[#15803D]">
                    اكتملت جلسة المحادثة بنجاح! (+{{ $xpAwarded }} XP)
                </span>
                <button type="button" wire:click="selectScenario({{ $scenarioIndex }})" class="px-4 py-2 rounded-xl bg-[#15803D] text-white text-xs font-bold cursor-pointer">
                    إعادة المحادثة
                </button>
            </div>
        @else
            <form
                wire:submit="sendReply"
                class="flex flex-col sm:flex-row gap-2.5 pt-2 border-t border-slate-100"
                x-data="{
                    listening: false,
                    micInput() {
                        this.listening = true;
                        window.startSpeechRecognition({
                            onResult: (t) => { this.listening = false; $wire.set('userMessage', t); },
                            onError: () => { this.listening = false; },
                            onUnsupported: () => { this.listening = false; },
                            onEnd: () => { this.listening = false; }
                        });
                    }
                }"
            >
                <input
                    type="text"
                    wire:model="userMessage"
                    placeholder="اكتب إجابتك بالعربية أو الإنجليزية (أو استخدم الميكروفون)..."
                    class="flex-1 rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none px-4 py-2.5 text-sm bg-[#F8F9FB]"
                >
                <button
                    type="button"
                    @click="micInput()"
                    title="إدخال صوتي"
                    class="px-4 py-2.5 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold cursor-pointer"
                >
                    <span x-text="listening ? 'جاري الاستماع...' : 'تحدث'">تحدث</span>
                </button>
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-sm cursor-pointer transition"
                >
                    إرسال
                </button>
            </form>
        @endif
    </section>
</div>
