<div class="space-y-8 pb-8">
    {{-- Quick Smart Review Entry Banner --}}
    <div class="rounded-3xl bg-gradient-to-l from-amber-500 to-orange-500 border-b-4 border-amber-700 text-white p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">
                🧠
            </div>
            <div>
                <h2 class="text-lg font-black">المراجعة الذكية (SM-2)</h2>
                <p class="text-xs sm:text-sm text-white/90 font-semibold">
                    @if($dueQuestionsCount > 0)
                        لديك {{ $dueQuestionsCount }} سؤالاً مستحقاً للمراجعة الآن لتثبيت المصطلحات.
                    @else
                        لا توجد أسئلة متأخرة حالياً — استمر في إكمال دروس جديدة!
                    @endif
                </p>
            </div>
        </div>
        <a
            href="{{ route('review') }}"
            class="self-start sm:self-center shrink-0 inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white text-amber-700 hover:bg-amber-50 border-b-4 border-amber-200 active:border-b-0 active:translate-y-0.5 font-black text-sm transition"
        >
            <span>ابدأ المراجعة</span>
            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-tech" dir="ltr">
                {{ $dueQuestionsCount }}
            </span>
        </a>
    </div>

    @php
        $bannerThemes = [
            'bg-emerald-500 border-emerald-700',
            'bg-sky-500 border-sky-700',
            'bg-violet-500 border-violet-700',
        ];
        $zigZagOffsets = [
            'translate-x-0',
            'translate-x-10 sm:translate-x-14',
            'translate-x-0',
            '-translate-x-10 sm:-translate-x-14',
        ];
        $globalLessonCounter = 0;
    @endphp

    @forelse($modules as $moduleIndex => $module)
        @php
            $theme = $bannerThemes[$moduleIndex % count($bannerThemes)];
        @endphp

        <section class="space-y-8">
            {{-- Module Header Card --}}
            <div class="rounded-3xl {{ $theme }} border-b-4 text-white p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-white/80 font-tech" dir="ltr">
                            Module {{ $module->order_index }} &bull; {{ $module->title }}
                        </p>
                        <h1 class="text-2xl font-black mt-1">{{ $module->title_ar }}</h1>
                        @if($module->description)
                            <p class="text-sm text-white/90 mt-1 font-tech" dir="ltr">{{ $module->description }}</p>
                        @endif
                    </div>
                    <a href="{{ route('glossary', ['module' => $module->id]) }}"
                       class="self-start sm:self-center shrink-0 px-4 py-2 rounded-2xl bg-white/20 hover:bg-white/30 font-bold text-sm transition">
                        📖 مصطلحات الوحدة
                    </a>
                </div>
            </div>

            {{-- Zig-Zag Lesson Path --}}
            <div class="flex flex-col items-center gap-8 py-2">
                @foreach($module->lessons as $lesson)
                    @php
                        $state = $lessonStates[$lesson->id] ?? ['status' => 'locked', 'score' => 0];
                        $status = $state['status'];
                        $offsetClass = $zigZagOffsets[$globalLessonCounter % count($zigZagOffsets)];
                        $globalLessonCounter++;
                    @endphp

                    <div class="relative flex flex-col items-center {{ $offsetClass }} transition-transform">
                        @if($status === 'unlocked')
                            <div class="mb-2 px-3 py-1 rounded-xl bg-white border-2 border-emerald-400 text-emerald-600 text-xs font-black shadow-sm animate-bounce">
                                ابدأ
                            </div>
                        @endif

                        @if($status === 'locked')
                            <button
                                type="button"
                                disabled
                                title="أكمل الدرس السابق لفتح هذا الدرس"
                                class="w-20 h-20 rounded-full bg-slate-200 border-b-4 border-slate-300 text-slate-400 flex items-center justify-center text-2xl cursor-not-allowed shadow-sm"
                            >
                                🔒
                            </button>
                        @elseif($status === 'completed')
                            <a
                                href="{{ route('lesson.play', $lesson) }}"
                                class="w-20 h-20 rounded-full bg-amber-400 hover:bg-amber-300 border-b-4 border-amber-600 active:border-b-0 active:translate-y-1 text-white flex flex-col items-center justify-center shadow-md transition"
                            >
                                <span class="text-2xl font-black leading-none">✓</span>
                                <span class="text-[11px] font-black font-tech mt-0.5" dir="ltr">{{ $state['score'] }}%</span>
                            </a>
                        @else
                            <a
                                href="{{ route('lesson.play', $lesson) }}"
                                class="relative w-20 h-20 rounded-full bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white flex items-center justify-center text-3xl shadow-lg ring-4 ring-emerald-200 animate-pulse transition"
                            >
                                ▶
                            </a>
                        @endif

                        <div class="mt-2 text-center max-w-44">
                            <p class="text-sm font-extrabold text-slate-800">{{ $lesson->title_ar }}</p>
                            <p class="text-xs text-slate-400 font-tech" dir="ltr">{{ $lesson->title }} &bull; +{{ $lesson->xp_reward }} XP</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="rounded-3xl bg-white border border-slate-200 p-10 text-center">
            <p class="text-lg font-bold text-slate-600">لا توجد وحدات منشورة حالياً.</p>
        </div>
    @endforelse
</div>
