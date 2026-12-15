<div class="space-y-8 pb-12">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">📥 استيراد المحاضرات وتوليد الأسئلة</h1>
            <p class="text-sm text-slate-500 mt-1">ارفع ملف PDF أو الصق نص المحاضرة لاستخراج الشرائح والمصطلحات وتوليد مسودات أسئلة قابلة للتعديل قبل النشر.</p>
        </div>
        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition">
            ← العودة للمسار
        </a>
    </div>

    @if($statusMessage)
        <div class="rounded-2xl bg-emerald-50 border-2 border-emerald-200 px-5 py-4 text-sm font-bold text-emerald-800 flex items-center justify-between gap-3">
            <span>✓ {{ $statusMessage }}</span>
            @if($savedLessonId)
                <a href="{{ route('learn') }}" class="underline font-black text-emerald-700 shrink-0">عرض المسار التعليمي</a>
            @endif
        </div>
    @endif

    @if($errorMessage)
        <div class="rounded-2xl bg-rose-50 border-2 border-rose-200 px-5 py-4 text-sm font-bold text-rose-800">
            ✕ {{ $errorMessage }}
        </div>
    @endif

    {{-- Step 1: Upload PDF / Paste Text & Target Module --}}
    <section class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-6 shadow-sm">
        <h2 class="text-lg font-black text-slate-800">1. مصدر المحاضرة والوحدة المستهدفة</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">رفع ملف المحاضرة (PDF)</label>
                <input
                    type="file"
                    wire:model="pdfFile"
                    accept="application/pdf,.pdf"
                    class="w-full rounded-2xl border-2 border-dashed border-slate-300 p-3 text-sm font-semibold text-slate-600 file:ml-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-sky-50 file:text-sky-700 file:font-bold"
                >
                @error('pdfFile')
                    <p class="text-xs font-bold text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-slate-700">الفصل / الوحدة (Module)</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-sky-600 cursor-pointer">
                        <input type="checkbox" wire:model.live="createNewModule" class="rounded">
                        <span>إنشاء وحدة جديدة</span>
                    </label>
                </div>

                @if($createNewModule)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" wire:model="newModuleTitle" dir="ltr" placeholder="Module English Title" class="rounded-xl border-2 border-slate-200 px-3 py-2.5 text-sm font-tech">
                        <input type="text" wire:model="newModuleTitleAr" placeholder="عنوان الوحدة بالعربية" class="rounded-xl border-2 border-slate-200 px-3 py-2.5 text-sm font-semibold">
                    </div>
                @else
                    <select wire:model="moduleId" class="w-full rounded-2xl border-2 border-slate-200 px-4 py-3 text-sm font-bold bg-white">
                        @foreach($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->title_ar }} ({{ $module->title }})</option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">أو الصق نص المحاضرة مباشرة</label>
            <textarea
                wire:model="lectureText"
                rows="5"
                dir="ltr"
                placeholder="Paste lecture slides or text here (e.g. Concurrency control, Schema definition, Two-tier architecture...)"
                class="w-full rounded-2xl border-2 border-slate-200 focus:border-sky-500 focus:outline-none p-4 text-sm font-tech"
            ></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">اسم الدرس (إنجليزي)</label>
                <input type="text" wire:model="lessonTitle" dir="ltr" placeholder="e.g. Normalization Basics" class="w-full rounded-xl border-2 border-slate-200 px-3 py-2.5 text-sm font-tech">
                @error('lessonTitle') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">اسم الدرس (عربي)</label>
                <input type="text" wire:model="lessonTitleAr" placeholder="مثال: أساسيات التطبيع" class="w-full rounded-xl border-2 border-slate-200 px-3 py-2.5 text-sm font-semibold">
                @error('lessonTitleAr') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">مكافأة النقاط (XP)</label>
                <input type="number" wire:model="xpReward" min="5" max="500" dir="ltr" class="w-full rounded-xl border-2 border-slate-200 px-3 py-2.5 text-sm font-tech">
            </div>
        </div>

        <div class="flex justify-end">
            <button
                type="button"
                wire:click="extract"
                wire:loading.attr="disabled"
                class="px-8 py-3.5 rounded-2xl bg-sky-500 hover:bg-sky-400 border-b-4 border-sky-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm transition cursor-pointer"
            >
                <span wire:loading.remove wire:target="extract">⚡ استخراج المحتوى وتوليد الأسئلة</span>
                <span wire:loading wire:target="extract">جاري التحليل والاستخراج...</span>
            </button>
        </div>
    </section>

    {{-- Step 2: Review Extracted Chunks, Terms & Draft Questions --}}
    @if($hasExtracted)
        <section class="space-y-6">
            {{-- Extracted Slides / Chunks --}}
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4">
                <h2 class="text-lg font-black text-slate-800">2. الشرائح المستخرجة ({{ count($chunks) }})</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1">
                    @foreach($chunks as $chunk)
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-1" dir="ltr">
                            <p class="text-xs font-black text-sky-600 font-tech">Slide {{ $chunk['index'] }}: {{ $chunk['title'] }}</p>
                            <p class="text-xs text-slate-600 font-tech whitespace-pre-line">{{ \Illuminate\Support\Str::limit($chunk['content'], 220) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Extracted Terms --}}
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4">
                <h2 class="text-lg font-black text-slate-800">3. المصطلحات المستخرجة للقاموس ({{ count($draftTerms) }})</h2>
                <div class="space-y-3">
                    @forelse($draftTerms as $tIdx => $term)
                        <div class="rounded-2xl border border-slate-200 p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-center" wire:key="draft-term-{{ $tIdx }}">
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-400">English Term</label>
                                <input type="text" wire:model="draftTerms.{{ $tIdx }}.english_term" dir="ltr" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-tech">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-400">الترجمة العربية</label>
                                <input type="text" wire:model="draftTerms.{{ $tIdx }}.arabic_translation" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold">
                            </div>
                            <div class="md:col-span-5 space-y-2">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400">الشرح المبسط بالعربية</label>
                                    <input type="text" wire:model="draftTerms.{{ $tIdx }}.explanation" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400">مثال السياق</label>
                                    <input type="text" wire:model="draftTerms.{{ $tIdx }}.context_example" dir="ltr" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-tech">
                                </div>
                            </div>
                            <div class="md:col-span-1 flex justify-end">
                                <button type="button" wire:click="removeTerm({{ $tIdx }})" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-black cursor-pointer">
                                    حذف
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm font-semibold text-slate-400">لم يتم اكتشاف مصطلحات تلقائياً في النص؛ يمكنك إضافة الأسئلة يدوياً أدناه.</p>
                    @endforelse
                </div>
            </div>

            {{-- Editable Draft Questions --}}
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-black text-slate-800">4. مراجعة وتعديل الأسئلة المولّدة ({{ count($draftQuestions) }})</h2>
                    <button type="button" wire:click="addQuestion" class="px-4 py-2 rounded-xl bg-violet-100 hover:bg-violet-200 text-violet-700 text-xs font-black cursor-pointer">
                        + إضافة سؤال
                    </button>
                </div>

                <div class="space-y-4">
                    @foreach($draftQuestions as $qIdx => $question)
                        <div class="rounded-2xl border-2 border-slate-200 p-4 space-y-3" wire:key="draft-q-{{ $qIdx }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-black font-tech" dir="ltr">#{{ $qIdx + 1 }}</span>
                                    <select wire:model="draftQuestions.{{ $qIdx }}.type" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold bg-white">
                                        <option value="multiple_choice">multiple_choice</option>
                                        <option value="translation">translation</option>
                                        <option value="fill_blank">fill_blank</option>
                                    </select>
                                </div>
                                <button type="button" wire:click="removeQuestion({{ $qIdx }})" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-black cursor-pointer">
                                    حذف السؤال
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">نص السؤال (Prompt)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.prompt" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الإجابة الصحيحة (Correct Answer)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.correct_answer" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-emerald-700">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الخيارات مفصولة بفاصلة (,)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.options_text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الشرح بالعربية عند الخطأ (Hint / Explanation)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.hint" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-slate-200">
                    <button
                        type="button"
                        wire:click="saveDraft"
                        class="px-6 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 border-b-4 border-slate-300 active:border-b-0 active:translate-y-1 text-slate-700 font-black text-sm transition cursor-pointer"
                    >
                        حفظ كمسودة للمراجعة
                    </button>
                    <button
                        type="button"
                        wire:click="publish"
                        class="px-8 py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-b-4 border-emerald-700 active:border-b-0 active:translate-y-1 text-white font-black text-sm transition cursor-pointer"
                    >
                        ✓ اعتماد ونشر الدرس في المسار
                    </button>
                </div>
            </div>
        </section>
    @endif

    {{-- Draft Lessons Queue --}}
    @if($draftLessons->isNotEmpty())
        <section class="bg-white rounded-3xl border-2 border-amber-200 p-6 space-y-4">
            <h2 class="text-lg font-black text-slate-800">📝 مسودات الدروس غير المنشورة ({{ $draftLessons->count() }})</h2>
            <div class="space-y-3">
                @foreach($draftLessons as $draft)
                    <div class="rounded-2xl bg-amber-50/60 border border-amber-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="font-black text-slate-800">{{ $draft->title_ar }} <span class="text-xs font-tech text-slate-400" dir="ltr">({{ $draft->title }})</span></p>
                            <p class="text-xs font-bold text-slate-500">
                                {{ $draft->module?->title_ar }} &bull; {{ $draft->questions_count }} أسئلة
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="publishExistingLesson({{ $draft->id }})"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 border-b-2 border-emerald-700 text-white text-xs font-black cursor-pointer"
                            >
                                نشر الآن
                            </button>
                            <button
                                type="button"
                                wire:click="deleteDraftLesson({{ $draft->id }})"
                                class="px-4 py-2 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-black cursor-pointer"
                            >
                                حذف
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
