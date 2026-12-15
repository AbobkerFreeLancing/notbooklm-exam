<div class="space-y-8 pb-8">
    {{-- Page Intro & Smart Review Quick Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] border border-amber-200/80 text-[#B45309] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                    <path d="M9 18h6"/>
                    <path d="M10 22h4"/>
                </svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">المراجعة الذكية للامتحان (SM-2)</h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $dueQuestionsCount > 0 ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#DCFCE7] text-[#15803D]' }} font-tech" dir="ltr">
                        {{ $dueQuestionsCount }} due
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    @if($dueQuestionsCount > 0)
                        لديك {{ $dueQuestionsCount }} سؤالاً مستحقاً للمراجعة الآن لتثبيت مصطلحات لغة الامتحان.
                    @else
                        لا توجد أسئلة متأخرة حالياً — يمكنك التقدم في دفاتر المسار أدناه.
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-center shrink-0">
            <a
                href="{{ route('admin.lectures.import') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-[#F8F9FB] hover:bg-[#EEF2FF] border border-slate-200/90 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] font-bold text-xs transition"
            >
                <span>+ مصدر NotebookLM</span>
            </a>

            <a
                href="{{ route('review') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-xs transition"
            >
                <span>ابدأ المراجعة</span>
                <span class="px-2 py-0.5 rounded-lg bg-white/15 text-white text-xs font-tech" dir="ltr">
                    {{ $dueQuestionsCount }}
                </span>
            </a>
        </div>
    </div>

    {{-- Interactive Challenges Quick Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-2.5 px-1">
            <span class="text-xs font-bold text-slate-600">تحديات التدريب التفاعلي</span>
            <span class="text-[11px] font-medium text-slate-400">تُمنح نقاط XP وتُحدّث جدول المراجعة</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('stories') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200/80 hover:border-indigo-200 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                <span>قصص أكاديمية</span>
            </a>
            <a href="{{ route('match-madness') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200/80 hover:border-indigo-200 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                <span>المطابقة السريعة</span>
            </a>
            <a href="{{ route('roleplay') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200/80 hover:border-indigo-200 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>المحادثة الذكية</span>
            </a>
            <a href="{{ route('adventures') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200/80 hover:border-indigo-200 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                <span>الألعاب المصغرة</span>
            </a>
            <a href="{{ route('radio') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-[#EEF2FF] text-slate-700 hover:text-[#4F46E5] border border-slate-200/80 hover:border-indigo-200 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/></svg>
                <span>الراديو والبودكاست</span>
            </a>
        </div>
    </div>

    @php
        $zigZagOffsets = [
            'md:translate-x-0',
            'md:translate-x-8',
            'md:translate-x-0',
            'md:-translate-x-8',
        ];
        $globalLessonCounter = 0;
    @endphp

    {{-- Exam Prep Notebooks (Modules & Lessons) --}}
    @forelse($modules as $module)
        <section class="space-y-5">
            {{-- Notebook Module Header --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-[11px] font-bold font-tech" dir="ltr">
                                Notebook {{ $module->order_index }}
                            </span>
                            @if($module->notebook_title)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-[#DCFCE7] text-[#15803D] text-[11px] font-bold font-tech" dir="ltr">
                                    Source: {{ $module->notebook_title }}
                                </span>
                            @endif
                            <span class="text-xs font-semibold text-slate-400 font-tech" dir="ltr">
                                Exam Focus: {{ $module->title }}
                            </span>
                        </div>
                        <h1 class="text-xl font-extrabold text-slate-900">{{ $module->title_ar }}</h1>
                        @if($module->source_excerpt)
                            <p class="text-xs text-slate-500 font-tech leading-relaxed" dir="ltr">{{ $module->source_excerpt }}</p>
                        @elseif($module->description)
                            <p class="text-xs text-slate-500 font-tech" dir="ltr">{{ $module->description }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                        <span class="px-2.5 py-1.5 rounded-xl bg-[#F8F9FB] border border-slate-200/80 text-xs font-bold text-slate-600">
                            {{ $module->terms_count }} مصطلح
                        </span>
                        <a href="{{ route('glossary', ['module' => $module->id]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-[#EEF2FF] border border-slate-200/90 hover:border-indigo-200 text-xs font-bold text-slate-700 hover:text-[#4F46E5] transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                            <span>مصطلحات الوحدة</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Connected Zig-Zag Exam Stage Cards --}}
            <div class="relative flex flex-col items-center gap-4 py-1">
                @foreach($module->lessons as $lesson)
                    @php
                        $state = $lessonStates[$lesson->id] ?? ['status' => 'locked', 'score' => 0];
                        $status = $state['status'];
                        $offsetClass = $zigZagOffsets[$globalLessonCounter % count($zigZagOffsets)];
                        $globalLessonCounter++;
                    @endphp

                    <div class="w-full max-w-md {{ $offsetClass }} transition-transform">
                        @if($status === 'locked')
                            <div class="rounded-2xl bg-slate-100/80 border border-slate-200/90 p-4 flex items-center justify-between gap-4 opacity-75">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-slate-400 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-600 truncate">{{ $lesson->title_ar }}</p>
                                        <p class="text-xs text-slate-400 font-tech truncate" dir="ltr">{{ $lesson->title }}</p>
                                        <p class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                            {{ $lesson->questions_count }} أسئلة &bull; +{{ $lesson->xp_reward }} XP
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-slate-400 shrink-0">
                                    مغلق
                                </span>
                            </div>
                        @elseif($status === 'completed')
                            <div class="rounded-2xl bg-white border border-slate-200/90 hover:border-emerald-300 p-4 shadow-xs transition space-y-3">
                                <a href="{{ route('lesson.play', $lesson) }}" class="flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-[#DCFCE7] border border-emerald-200 text-[#15803D] flex items-center justify-center shrink-0">
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-extrabold text-slate-900 truncate">{{ $lesson->title_ar }}</p>
                                            <p class="text-xs text-slate-500 font-tech truncate" dir="ltr">{{ $lesson->title }}</p>
                                            <p class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                                {{ $lesson->questions_count }} أسئلة &bull; +{{ $lesson->xp_reward }} XP
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-left shrink-0">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#DCFCE7] text-[#15803D] text-xs font-bold font-tech" dir="ltr">
                                            {{ $state['score'] }}%
                                        </span>
                                        <span class="block text-[10px] font-bold text-slate-400 mt-1 text-center">مكتمل</span>
                                    </div>
                                </a>
                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <a href="{{ route('lesson.play', $lesson) }}" class="text-[11px] font-bold text-slate-500 hover:text-slate-800">
                                        إعادة الأسئلة الحالية
                                    </a>
                                    <a href="{{ route('lesson.play', ['lesson' => $lesson, 'fresh' => 1]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] text-[11px] font-bold transition">
                                        <span>جولة أسئلة متجددة</span>
                                    </a>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('lesson.play', $lesson) }}"
                               class="block rounded-2xl bg-white border-2 border-[#4F46E5] p-4 shadow-sm ring-4 ring-[#EEF2FF] hover:bg-[#F8F9FB] transition">
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-[#EEF2FF] border border-indigo-200 text-[#4F46E5] flex items-center justify-center shrink-0 animate-pulse">
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <polygon points="6 3 20 12 6 21 6 3"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="text-sm font-extrabold text-slate-900 truncate">{{ $lesson->title_ar }}</p>
                                            </div>
                                            <p class="text-xs text-[#4F46E5] font-tech font-semibold truncate" dir="ltr">Exam Topic: {{ $lesson->title }}</p>
                                            <p class="text-[11px] font-semibold text-slate-500 mt-0.5">
                                                {{ $lesson->questions_count }} أسئلة &bull; +{{ $lesson->xp_reward }} XP
                                            </p>
                                        </div>
                                    </div>
                                    <span class="px-3.5 py-1.5 rounded-xl bg-[#4F46E5] text-white text-xs font-bold shrink-0">
                                        ابدأ
                                    </span>
                                </div>
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="rounded-2xl bg-white border border-slate-200/90 p-10 text-center shadow-xs">
            <p class="text-base font-bold text-slate-600">لا توجد وحدات منشورة حالياً.</p>
        </div>
    @endforelse
</div>
