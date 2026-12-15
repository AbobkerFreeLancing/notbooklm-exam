<div class="pb-16 lg:pb-8">
    @if($checkpointNotice)
        <div class="mb-5 rounded-2xl bg-[#EEF2FF] border border-indigo-200 px-4 py-3 text-xs sm:text-sm font-bold text-[#4F46E5] flex items-center justify-between gap-3">
            <span>{{ $checkpointNotice }}</span>
            <button type="button" wire:click="$set('checkpointNotice', null)" class="text-xs font-extrabold hover:underline cursor-pointer">إغلاق</button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_18.5rem] xl:grid-cols-[minmax(0,1fr)_20rem] gap-6 items-start">
        {{-- Center Learning Path Column --}}
        <div class="min-w-0 space-y-6">
            {{-- Interactive Challenges Quick Bar --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-2.5 px-1">
                    <span class="text-xs font-bold text-slate-600">تحديات التدريب التفاعلي</span>
                    <span class="text-[11px] font-medium text-slate-400">تُمنح نقاط XP وتُحدّث جدول المراجعة</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('stories') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F8F9FB] hover:bg-[#EEF2FF] text-slate-700 hover:text-[#5E4AE3] border border-slate-200/80 hover:border-indigo-200 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                        <span>قصص أكاديمية</span>
                    </a>
                    <a href="{{ route('match-madness') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F8F9FB] hover:bg-[#EEF2FF] text-slate-700 hover:text-[#5E4AE3] border border-slate-200/80 hover:border-indigo-200 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        <span>المطابقة السريعة</span>
                    </a>
                    <a href="{{ route('roleplay') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F8F9FB] hover:bg-[#EEF2FF] text-slate-700 hover:text-[#5E4AE3] border border-slate-200/80 hover:border-indigo-200 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span>المحادثة الذكية</span>
                    </a>
                    <a href="{{ route('adventures') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F8F9FB] hover:bg-[#EEF2FF] text-slate-700 hover:text-[#5E4AE3] border border-slate-200/80 hover:border-indigo-200 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                        <span>الألعاب المصغرة</span>
                    </a>
                    <a href="{{ route('radio') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F8F9FB] hover:bg-[#EEF2FF] text-slate-700 hover:text-[#5E4AE3] border border-slate-200/80 hover:border-indigo-200 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/></svg>
                        <span>الراديو والبودكاست</span>
                    </a>
                </div>
            </div>

            @php
                $zigZagOffsets = [
                    'sm:translate-x-0',
                    'sm:translate-x-10',
                    'sm:translate-x-0',
                    'sm:-translate-x-10',
                ];
                $globalLessonCounter = 0;
                $previousNotebookId = null;
            @endphp

            {{-- Exam Prep Notebooks (Modules & Source-Segmented Tracks) --}}
            @forelse($modules as $module)
                @php
                    $checkpoint = $checkpointStates[$module->id] ?? ['unlocked' => false, 'claimed' => false];
                    $sourceMeta = $sourceStates[$module->id] ?? ['status' => 'pending', 'completed' => 0, 'total' => 0, 'questions_total' => 0];
                    $isCollapsed = (bool) ($collapsedModules[$module->id] ?? false);
                    $firstModuleLesson = $module->lessons->first();
                    $showNotebookHeader = $module->notebook_id && $module->notebook_id !== $previousNotebookId;
                    $previousNotebookId = $module->notebook_id;
                    $nbStat = $module->notebook_id ? ($notebookStats[$module->notebook_id] ?? ['sources_count' => 1, 'completed_sources' => 0]) : null;
                @endphp

                @if($showNotebookHeader && $module->notebook)
                    <div class="rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#5E4AE3] text-[11px] font-bold">
                                    دفتر المصادر المتكامل
                                </span>
                                <span class="text-xs font-bold text-slate-500 font-tech" dir="ltr">
                                    {{ $nbStat['sources_count'] ?? 1 }} sources
                                </span>
                            </div>
                            <h2 class="text-lg font-extrabold text-slate-900 truncate">{{ $module->notebook->title_ar ?: $module->notebook->title }}</h2>
                            @if($module->notebook->description)
                                <p class="text-xs text-slate-500 line-clamp-2">{{ $module->notebook->description }}</p>
                            @endif
                        </div>
                        <div class="shrink-0 flex items-center gap-2">
                            <span class="px-3 py-1.5 rounded-xl bg-[#F8F9FB] border border-slate-200/90 text-xs font-bold text-slate-700 font-tech" dir="ltr">
                                {{ $nbStat['completed_sources'] ?? 0 }}/{{ $nbStat['sources_count'] ?? 1 }} مكتمل
                            </span>
                        </div>
                    </div>
                @endif

                <section class="space-y-6">
                    {{-- Prominent Academic Notebook / Source Module Header --}}
                    <div class="rounded-2xl bg-[#5E4AE3] text-white border border-indigo-400/30 p-5 sm:p-6 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-white/15 text-white text-[11px] font-bold font-tech" dir="ltr">
                                        Notebook {{ $module->order_index }}
                                    </span>
                                    @if($module->source_type)
                                        <span class="px-2 py-0.5 rounded-md bg-white text-[#5E4AE3] text-[10px] font-extrabold font-tech" dir="ltr">
                                            {{ $module->source_type }}
                                        </span>
                                    @endif
                                    @if($module->source_name)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-[11px] font-bold font-tech" dir="ltr">
                                            {{ $module->source_name }}
                                        </span>
                                    @elseif($module->notebook_title)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-[#DCFCE7] text-[#15803D] text-[11px] font-bold font-tech" dir="ltr">
                                            Source: {{ $module->notebook_title }}
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $sourceMeta['status'] === 'completed' ? 'bg-[#DCFCE7] text-[#15803D]' : ($sourceMeta['status'] === 'in_progress' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-white/15 text-white') }}">
                                        {{ $sourceMeta['status'] === 'completed' ? 'مصدر مكتمل' : ($sourceMeta['status'] === 'in_progress' ? 'قيد التدريب' : 'جديد') }}
                                    </span>
                                </div>
                                <h1 class="text-xl font-extrabold text-white">{{ $module->title_ar }}</h1>
                                <p class="text-[11px] font-bold text-indigo-100/90">
                                    {{ $module->terms_count }} مصطلح &bull; {{ $sourceMeta['questions_total'] }} أسئلة &bull;
                                    <span class="font-tech" dir="ltr">{{ $module->title }}</span>
                                </p>
                                @if($module->source_excerpt)
                                    <p class="text-xs text-indigo-100/90 font-tech leading-relaxed line-clamp-2" dir="ltr">{{ $module->source_excerpt }}</p>
                                @elseif($module->description)
                                    <p class="text-xs text-indigo-100/90 font-tech" dir="ltr">{{ $module->description }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 self-start sm:self-center shrink-0">
                                <a href="{{ route('glossary', ['module' => $module->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs font-bold text-white transition">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                    </svg>
                                    <span>الدليل / المصطلحات ({{ $module->terms_count }})</span>
                                </a>

                                @if($firstModuleLesson)
                                    <a href="{{ route('lesson.play', ['lesson' => $firstModuleLesson, 'fresh' => 1]) }}"
                                       class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white text-[#5E4AE3] hover:bg-[#EEF2FF] text-xs font-bold transition">
                                        <span>جولة متجددة</span>
                                    </a>
                                @endif

                                <button
                                    type="button"
                                    wire:click="toggleModuleCollapse({{ $module->id }})"
                                    class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-bold text-white transition cursor-pointer"
                                >
                                    <span>{{ $isCollapsed ? 'فتح' : 'طي' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    @unless($isCollapsed)
                    {{-- Connected Zig-Zag Path with Circular Nodes & Sub-Group Dividers --}}
                    <div class="relative flex flex-col items-center gap-5 py-2">
                        @foreach($module->lessons as $lessonIndex => $lesson)
                            @php
                                $state = $lessonStates[$lesson->id] ?? ['status' => 'locked', 'score' => 0];
                                $status = $state['status'];
                                $offsetClass = $zigZagOffsets[$globalLessonCounter % count($zigZagOffsets)];
                                $globalLessonCounter++;
                            @endphp

                            @if($lessonIndex > 0 && $lessonIndex % 2 === 0)
                                <div class="w-full flex items-center gap-3 px-2 py-1">
                                    <div class="flex-1 h-px bg-slate-200"></div>
                                    <span class="px-3 py-1 rounded-full bg-white border border-slate-200/90 text-[11px] font-bold text-slate-500">
                                        تطبيقات ومفاهيم متقدمة
                                    </span>
                                    <div class="flex-1 h-px bg-slate-200"></div>
                                </div>
                            @endif

                            <div class="flex flex-col items-center gap-2.5 w-full max-w-xs {{ $offsetClass }} transition-transform">
                                @if($status === 'locked')
                                    <div class="w-16 h-16 rounded-full bg-slate-200/90 border border-slate-300 border-b-4 text-slate-500 flex items-center justify-center opacity-80">
                                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                    </div>
                                    <div class="w-full rounded-2xl bg-slate-100/90 border border-slate-200/90 px-4 py-2.5 text-center opacity-80">
                                        <p class="text-xs sm:text-sm font-bold text-slate-600 truncate">{{ $lesson->title_ar }}</p>
                                        <p class="text-[11px] text-slate-400 font-tech truncate" dir="ltr">{{ $lesson->title }}</p>
                                        <p class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                            مغلق &bull; {{ $lesson->questions_count }} أسئلة
                                        </p>
                                    </div>
                                @elseif($status === 'completed')
                                    <a href="{{ route('lesson.play', $lesson) }}"
                                       class="w-16 h-16 rounded-full bg-[#DCFCE7] border-2 border-[#15803D]/30 border-b-4 text-[#15803D] hover:brightness-95 active:border-b-2 active:translate-y-0.5 flex items-center justify-center shadow-xs transition">
                                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    </a>
                                    <div class="w-full rounded-2xl bg-white border border-slate-200/90 hover:border-emerald-300 px-4 py-3 shadow-xs text-center space-y-2">
                                        <div>
                                            <div class="flex items-center justify-center gap-1.5">
                                                <p class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">{{ $lesson->title_ar }}</p>
                                                <span class="px-2 py-0.5 rounded-md bg-[#DCFCE7] text-[#15803D] text-[10px] font-bold font-tech" dir="ltr">
                                                    {{ $state['score'] }}%
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 font-tech truncate mt-0.5" dir="ltr">{{ $lesson->title }}</p>
                                        </div>
                                        <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                            <a href="{{ route('lesson.play', $lesson) }}" class="text-[11px] font-bold text-slate-500 hover:text-slate-800">
                                                إعادة الدرس
                                            </a>
                                            <a href="{{ route('lesson.play', ['lesson' => $lesson, 'fresh' => 1]) }}" class="px-2.5 py-1 rounded-lg bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] text-[11px] font-bold transition">
                                                جولة أسئلة متجددة
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <div class="relative flex flex-col items-center">
                                        <span class="mb-1.5 px-3 py-0.5 rounded-full bg-white border border-indigo-200 text-[#5E4AE3] text-[11px] font-extrabold shadow-2xs">
                                            ابدأ الآن
                                        </span>
                                        <a href="{{ route('lesson.play', $lesson) }}"
                                           class="w-16 h-16 rounded-full bg-[#5E4AE3] hover:bg-[#4F46E5] border-b-4 border-indigo-900/40 active:border-b-0 active:translate-y-1 text-white ring-4 ring-[#EEF2FF] flex items-center justify-center shadow-sm transition">
                                            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <polygon points="6 3 20 12 6 21 6 3"/>
                                            </svg>
                                        </a>
                                    </div>
                                    <a href="{{ route('lesson.play', $lesson) }}"
                                       class="w-full rounded-2xl bg-white border-2 border-[#5E4AE3]/80 px-4 py-3 shadow-xs text-center hover:bg-[#F8F9FB] transition">
                                        <p class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">{{ $lesson->title_ar }}</p>
                                        <p class="text-[11px] text-[#5E4AE3] font-tech font-semibold truncate mt-0.5" dir="ltr">Exam Topic: {{ $lesson->title }}</p>
                                        <p class="text-[11px] font-semibold text-slate-500 mt-1">
                                            {{ $lesson->questions_count }} أسئلة &bull; +{{ $lesson->xp_reward }} XP
                                        </p>
                                    </a>
                                @endif
                            </div>
                        @endforeach

                        {{-- Interactive Checkpoint / Bonus Treasure Card --}}
                        <div class="w-full max-w-sm mt-2 rounded-2xl bg-white border border-slate-200/90 p-4 shadow-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $checkpoint['claimed'] ? 'bg-[#DCFCE7] text-[#15803D]' : ($checkpoint['unlocked'] ? 'bg-[#EEF2FF] text-[#5E4AE3]' : 'bg-slate-100 text-slate-400') }}">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 12v10H4V12"/>
                                        <path d="M2 7h20v5H2z"/>
                                        <path d="M12 22V7"/>
                                        <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/>
                                        <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900">صندوق نقطة تفتيش الامتحان</p>
                                    <p class="text-[11px] text-slate-500 truncate">مكافأة +15 XP عند إتمام درس بالوحدة</p>
                                </div>
                            </div>

                            @if($checkpoint['claimed'])
                                <span class="px-3 py-1.5 rounded-xl bg-[#DCFCE7] text-[#15803D] text-[11px] font-bold shrink-0">
                                    تم الاستلام
                                </span>
                            @elseif($checkpoint['unlocked'])
                                <button
                                    type="button"
                                    wire:click="claimCheckpointBonus({{ $module->id }})"
                                    class="px-3.5 py-1.5 rounded-xl bg-[#5E4AE3] hover:bg-[#4F46E5] text-white text-xs font-bold shrink-0 shadow-xs transition cursor-pointer"
                                >
                                    افتح (+15 XP)
                                </button>
                            @else
                                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 text-[11px] font-bold shrink-0">
                                    مغلق
                                </span>
                            @endif
                        </div>
                    </div>
                    @endunless
                </section>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/90 p-10 text-center shadow-xs">
                    <p class="text-base font-bold text-slate-600">لا توجد وحدات منشورة حالياً.</p>
                </div>
            @endforelse
        </div>

        {{-- Left Secondary Sidebar Column (Desktop Sticky, Mobile Stacked Below) --}}
        <aside class="w-full space-y-5 lg:sticky lg:top-20">
            {{-- Card 1: NotebookLM Exam Focus & Sources --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#EEF2FF] text-[#5E4AE3] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                <path d="M8 7h8"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">تركيز الامتحان / دفتر المصادر</h2>
                            <p class="text-[11px] text-slate-500">NotebookLM Exam Readiness</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold font-tech {{ $dueQuestionsCount > 0 ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#DCFCE7] text-[#15803D]' }}" dir="ltr">
                        {{ $dueQuestionsCount }} due
                    </span>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    @if($dueQuestionsCount > 0)
                        لديك {{ $dueQuestionsCount }} مصطلحاً مستحقاً للمراجعة اليوم قبل الامتحان. ثبّت المفاهيم الإنجليزية أو ولّد جولة أسئلة متجددة.
                    @else
                        جدول المراجعة الذكية محدث بالكامل! يمكنك توليد جولة أسئلة متجددة أو إضافة مصدر NotebookLM جديد.
                    @endif
                </p>

                <div class="space-y-2">
                    <a href="{{ route('review') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#5E4AE3] hover:bg-[#4F46E5] text-white text-xs font-bold shadow-xs transition">
                        <span>ابدأ المراجعة الذكية</span>
                        <span class="px-2 py-0.5 rounded-md bg-white/15 font-tech" dir="ltr">{{ $dueQuestionsCount }}</span>
                    </a>

                    @if($activeLesson)
                        <a href="{{ route('lesson.play', ['lesson' => $activeLesson, 'fresh' => 1]) }}"
                           class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] text-xs font-bold border border-indigo-200/80 transition">
                            <span>توليد جولة أسئلة متجددة</span>
                        </a>
                    @endif

                    <a href="{{ route('admin.lectures.import') }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 border border-slate-200/90 text-slate-700 text-xs font-bold transition">
                        <span>+ إضافة مصدر NotebookLM</span>
                    </a>

                    <button
                        type="button"
                        x-data="{ syncing: false }"
                        @click="if (!syncing && window.DataLingoOffline) { syncing = true; window.DataLingoOffline.syncNow({ refreshQuestions: true }).finally(() => { syncing = false; }); }"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-[#DCFCE7]/50 border border-slate-200/90 text-[#15803D] text-xs font-bold cursor-pointer transition"
                    >
                        <span x-text="syncing ? 'جاري مزامنة الدفتر...' : 'مزامنة التقدم وتحديث الأسئلة'">مزامنة التقدم وتحديث الأسئلة</span>
                    </button>
                </div>
            </div>

            {{-- Card 2: Mastery & Level Progress --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">تقدم الإتقان والمستوى</h2>
                    <span class="px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#5E4AE3] text-xs font-extrabold font-tech" dir="ltr">
                        Lv.{{ $userLevel }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl bg-[#F8F9FB] border border-slate-200/80 p-3">
                        <p class="text-[11px] font-bold text-slate-500">المصطلحات المتقنة</p>
                        <p class="text-lg font-extrabold text-[#15803D] font-tech mt-0.5" dir="ltr">{{ $masteredTermsCount }}</p>
                    </div>
                    <div class="rounded-xl bg-[#F8F9FB] border border-slate-200/80 p-3">
                        <p class="text-[11px] font-bold text-slate-500">مراحل الامتحان</p>
                        <p class="text-lg font-extrabold text-slate-900 font-tech mt-0.5" dir="ltr">{{ $completedLessonsCount }}/{{ $totalLessonsCount }}</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="text-slate-600">الهدف اليومي للخبرة</span>
                        <span class="font-tech text-[#5E4AE3]" dir="ltr">{{ $dailyXpEarned }} / {{ $dailyGoalXp }} XP</span>
                    </div>
                    <div class="h-2.5 bg-slate-200 rounded-full overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-500 {{ $dailyXpEarned >= $dailyGoalXp ? 'bg-[#15803D]' : 'bg-[#5E4AE3]' }}"
                            @style(['width: '.$dailyProgressPct.'%'])
                        ></div>
                    </div>
                </div>
            </div>

            {{-- Card 3: Daily Quests --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">المهام اليومية</h2>
                    <span class="text-[11px] font-bold text-slate-400 font-tech" dir="ltr">Daily Quests</span>
                </div>

                <div class="space-y-3">
                    @foreach($dailyQuests as $quest)
                        @php
                            $questPct = min(100, (int) round(($quest['current'] / max(1, $quest['target'])) * 100));
                        @endphp
                        <div class="rounded-xl bg-[#F8F9FB] border border-slate-200/80 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold {{ $quest['completed'] ? 'text-[#15803D]' : 'text-slate-700' }}">
                                    {{ $quest['title'] }}
                                </span>
                                <span class="text-[11px] font-bold font-tech {{ $quest['completed'] ? 'text-[#15803D]' : 'text-slate-500' }}" dir="ltr">
                                    {{ $quest['current'] }}/{{ $quest['target'] }}
                                </span>
                            </div>
                            <div class="h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500 {{ $quest['completed'] ? 'bg-[#15803D]' : 'bg-[#5E4AE3]' }}"
                                    @style(['width: '.$questPct.'%'])
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>

    {{-- Mobile Floating Quick Review Bar --}}
    @if($dueQuestionsCount > 0)
        <div class="lg:hidden fixed bottom-20 left-4 z-20">
            <a href="{{ route('review') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#5E4AE3] hover:bg-[#4F46E5] text-white text-xs font-extrabold shadow-md border border-indigo-400/40 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                    <path d="M9 18h6"/>
                </svg>
                <span>المراجعة الذكية ({{ $dueQuestionsCount }})</span>
            </a>
        </div>
    @endif
</div>
