<div class="space-y-10 pb-8">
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
                                <span class="text-2xl leading-none">★</span>
                                <span class="text-[11px] font-black font-tech mt-0.5" dir="ltr">{{ $state['score'] }}%</span>
                            </a>
                        @else
                            <a
                                href="{{ route('lesson.play', $lesson) }}"
                                class="relative w-20 h-20 rounded-full bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white flex items-center justify-center text-3xl shadow-lg ring-4 ring-emerald-200 transition"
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
