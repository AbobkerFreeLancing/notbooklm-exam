<div class="space-y-6 pb-12">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">استيراد المحاضرات وتوليد أسئلة الامتحان</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">ارفع ملف PDF أو الصق نص المحاضرة لاستخراج الشرائح والمصطلحات وتوليد مسودات أسئلة قابلة للتعديل قبل النشر.</p>
        </div>
        <a href="{{ route('learn') }}" class="self-start px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
            ← العودة لمسار الامتحان
        </a>
    </div>

    @if($statusMessage)
        <div class="rounded-xl bg-[#DCFCE7] border border-emerald-200 px-4 py-3.5 text-xs sm:text-sm font-bold text-[#15803D] flex items-center justify-between gap-3">
            <span>{{ $statusMessage }}</span>
            @if($savedLessonId)
                <a href="{{ route('learn') }}" class="underline font-extrabold shrink-0">عرض مسار الامتحان</a>
            @endif
        </div>
    @endif

    @if($errorMessage)
        <div class="rounded-xl bg-[#FEE2E2] border border-rose-200 px-4 py-3.5 text-xs sm:text-sm font-bold text-[#B91C1C]">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Mode Selector: Single Lecture vs Full Source-Segmented Notebook Bundle --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-2 inline-flex flex-wrap gap-2 shadow-2xs">
        <button
            type="button"
            wire:click="switchImportMode('single')"
            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer {{ $importMode === 'single' ? 'bg-[#5E4AE3] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            استيراد محاضرة / درس واحد
        </button>
        <button
            type="button"
            wire:click="switchImportMode('bundle')"
            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer {{ $importMode === 'bundle' ? 'bg-[#5E4AE3] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            استيراد دفتر كامل وتقسيمه حسب المصادر
        </button>
    </div>

    @if($importMode === 'bundle')
        {{-- Source-Segmented Notebook Bundle Import --}}
        <section class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
            <div class="space-y-1">
                <h2 class="text-base font-extrabold text-slate-900">استيراد دفتر NotebookLM كامل وتقسيمه حسب المصادر</h2>
                <p class="text-xs text-slate-500">أدخل عنوان الدفتر وقائمة المصادر (مثل PDF و PPTX وملفات المحاضرات) أو ارفع عدة ملفات دفعة واحدة، ليقوم النظام بإنشاء وحدة ومسار مستقل لكل مصدر.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">عنوان الدفتر (Notebook Title)</label>
                    <input type="text" wire:model="bundleNotebookTitle" placeholder="مثال: نظام إدارة قواعد البيانات (DBMS)" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-bold bg-[#F8F9FB]">
                    @error('bundleNotebookTitle') <p class="text-xs text-[#B91C1C] font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">مرجع الدفتر (اختياري)</label>
                    <input type="text" wire:model="bundleNotebookRef" dir="ltr" placeholder="e.g. notebooklm://dbms-midterm-bundle" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-tech bg-[#F8F9FB]">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">ملخص الدفتر العام أو نصوص الشرح</label>
                    <textarea
                        wire:model="bundleSummaryText"
                        rows="6"
                        dir="ltr"
                        placeholder="Paste the overall NotebookLM study summary covering all sources..."
                        class="w-full rounded-xl border border-slate-200 focus:border-[#5E4AE3] focus:outline-none p-3.5 text-xs sm:text-sm font-tech bg-[#F8F9FB]"
                    ></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">قائمة المصادر أو فواصل المحتوى (مصدر في كل سطر أو === Source ===)</label>
                    <textarea
                        wire:model="bundleSourcesInput"
                        rows="6"
                        dir="ltr"
                        placeholder="ch1_نسخة (1).pdf&#10;ch2_نسخة (1).pdf&#10;Lec07.pptx&#10;المحاضرة الثالثة.pdf"
                        class="w-full rounded-xl border border-slate-200 focus:border-[#5E4AE3] focus:outline-none p-3.5 text-xs sm:text-sm font-tech bg-[#F8F9FB]"
                    ></textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">أو رفع عدة ملفات دفعة واحدة (PDF / PPTX / TXT)</label>
                    <input
                        type="file"
                        wire:model="bundleFiles"
                        multiple
                        class="w-full rounded-xl border border-dashed border-slate-300 bg-[#F8F9FB] p-2.5 text-xs font-semibold text-slate-600 file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#EEF2FF] file:text-[#5E4AE3] file:font-bold"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">زاوية التركيز</label>
                    <select wire:model="bundleFocusAngle" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold bg-[#F8F9FB]">
                        @foreach(\App\Services\GeminiCurriculumService::FOCUS_ANGLES as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">دروس لكل مصدر</label>
                    <input type="number" wire:model="bundleLessonsPerSource" min="1" max="3" dir="ltr" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-tech bg-[#F8F9FB]">
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="button"
                    wire:click="importNotebookBundle"
                    wire:loading.attr="disabled"
                    class="px-6 py-2.5 rounded-xl bg-[#5E4AE3] hover:bg-[#4F46E5] text-white font-bold text-xs sm:text-sm shadow-xs transition cursor-pointer"
                >
                    <span wire:loading.remove wire:target="importNotebookBundle">استيراد الدفتر وتقسيم المصادر تلقائياً</span>
                    <span wire:loading wire:target="importNotebookBundle">جاري تقسيم المصادر وتوليد المسار...</span>
                </button>
            </div>

            @if($importedBundlePreview !== [])
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <h3 class="text-xs font-extrabold text-slate-700">المصادر التي تم تقسيمها في المسار ({{ count($importedBundlePreview) }}):</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($importedBundlePreview as $item)
                            <div class="rounded-xl bg-[#F8F9FB] border border-slate-200/90 p-3 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate" dir="ltr">{{ $item['source_name'] }}</p>
                                    <p class="text-[11px] text-slate-500">مصدر #{{ $item['source_order'] }} &bull; {{ $item['lessons_count'] }} مراحل</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-md bg-[#EEF2FF] text-[#5E4AE3] text-[10px] font-bold font-tech shrink-0">{{ $item['source_type'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @else
    {{-- Step 1: Upload PDF / Paste Text & Target Module --}}
    <section class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
        <h2 class="text-base font-extrabold text-slate-900">1. مصدر المحاضرة والوحدة المستهدفة</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">رفع ملف المحاضرة (PDF)</label>
                <input
                    type="file"
                    wire:model="pdfFile"
                    accept="application/pdf,.pdf"
                    class="w-full rounded-xl border border-dashed border-slate-300 bg-[#F8F9FB] p-3 text-xs font-semibold text-slate-600 file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#EEF2FF] file:text-[#4F46E5] file:font-bold"
                >
                @error('pdfFile')
                    <p class="text-xs font-semibold text-[#B91C1C] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">الفصل / الوحدة (Module)</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-[#4F46E5] cursor-pointer">
                        <input type="checkbox" wire:model.live="createNewModule" class="rounded border-slate-300">
                        <span>إنشاء وحدة جديدة</span>
                    </label>
                </div>

                @if($createNewModule)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" wire:model="newModuleTitle" dir="ltr" placeholder="Module English Title" class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-tech bg-[#F8F9FB]">
                        <input type="text" wire:model="newModuleTitleAr" placeholder="عنوان الوحدة بالعربية" class="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-[#F8F9FB]">
                    </div>
                @else
                    <select wire:model="moduleId" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold bg-[#F8F9FB]">
                        @foreach($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->title_ar }} ({{ $module->title }})</option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">أو الصق ملخص / نص مصدر NotebookLM أو المحاضرة مباشرة</label>
            <textarea
                wire:model="lectureText"
                rows="5"
                dir="ltr"
                placeholder="Paste NotebookLM summary, lecture slides, or exam notes here (e.g. Concurrency control, Schema definition, Two-tier architecture...)"
                class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none p-3.5 text-xs sm:text-sm font-tech bg-[#F8F9FB]"
            ></textarea>
        </div>

        {{-- NotebookLM Source & Gemini Regeneration Settings --}}
        <div class="rounded-2xl bg-[#F8F9FB] border border-slate-200/90 p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-extrabold text-slate-800">ربط مصدر NotebookLM وإعدادات التوليد بالذكاء الاصطناعي (Gemini)</p>
                    <p class="text-[11px] text-slate-500">تُحفَظ بيانات المصدر مع الوحدة لتوليد جولات أسئلة جديدة غير مكررة لاحقاً.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#4F46E5] cursor-pointer">
                    <input type="checkbox" wire:model="useGeminiGeneration" class="rounded border-slate-300">
                    <span>استخدام Gemini / المولّد الذكي</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">اسم الدفتر / المصدر (Notebook Title)</label>
                    <input type="text" wire:model="notebookTitle" dir="ltr" placeholder="e.g. DBMS Midterm Notebook" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm font-tech bg-white">
                    @error('notebookTitle') <p class="text-xs text-[#B91C1C] font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">مرجع المصدر / الرابط (Notebook Ref)</label>
                    <input type="text" wire:model="notebookRef" dir="ltr" placeholder="e.g. notebooklm://ch3-transactions" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm font-tech bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">زاوية التركيز</label>
                    <select wire:model="focusAngle" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm font-bold bg-white">
                        @foreach(\App\Services\GeminiCurriculumService::FOCUS_ANGLES as $angleKey => $angleLabel)
                            <option value="{{ $angleKey }}">{{ $angleLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">المستوى</label>
                        <select wire:model="difficulty" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-bold bg-white">
                            @foreach(\App\Services\GeminiCurriculumService::DIFFICULTIES as $diffKey => $diffLabel)
                                <option value="{{ $diffKey }}">{{ $diffLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">عدد المراحل</label>
                        <input type="number" wire:model="lessonsToGenerate" min="1" max="4" dir="ltr" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-tech bg-white">
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">اسم الدرس (إنجليزي — لغة الامتحان)</label>
                <input type="text" wire:model="lessonTitle" dir="ltr" placeholder="e.g. Normalization Basics" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-tech bg-[#F8F9FB]">
                @error('lessonTitle') <p class="text-xs text-[#B91C1C] font-semibold mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">اسم الدرس (عربي)</label>
                <input type="text" wire:model="lessonTitleAr" placeholder="مثال: أساسيات التطبيع" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-[#F8F9FB]">
                @error('lessonTitleAr') <p class="text-xs text-[#B91C1C] font-semibold mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">مكافأة النقاط (XP)</label>
                <input type="number" wire:model="xpReward" min="5" max="500" dir="ltr" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-tech bg-[#F8F9FB]">
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <button
                type="button"
                wire:click="generateNotebookPath"
                wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl bg-[#EEF2FF] hover:bg-indigo-100 border border-indigo-200 text-[#4F46E5] font-bold text-xs sm:text-sm transition cursor-pointer"
            >
                <span wire:loading.remove wire:target="generateNotebookPath">توليد مسار دروس جديد مباشرة من الدفتر</span>
                <span wire:loading wire:target="generateNotebookPath">جاري بناء مسار الدفتر...</span>
            </button>

            <button
                type="button"
                wire:click="extract"
                wire:loading.attr="disabled"
                class="px-6 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-xs transition cursor-pointer"
            >
                <span wire:loading.remove wire:target="extract">استخراج المحتوى وتوليد مسودة أسئلة</span>
                <span wire:loading wire:target="extract">جاري التحليل والاستخراج...</span>
            </button>
        </div>
    </section>

    {{-- Step 2: Review Extracted Chunks, Terms & Draft Questions --}}
    @if($hasExtracted)
        <section class="space-y-6">
            {{-- Extracted Slides / Chunks --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
                <h2 class="text-base font-extrabold text-slate-900">2. الشرائح المستخرجة ({{ count($chunks) }})</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1">
                    @foreach($chunks as $chunk)
                        <div class="rounded-xl bg-[#F8F9FB] border border-slate-200/80 p-3.5 space-y-1" dir="ltr">
                            <p class="text-xs font-bold text-[#4F46E5] font-tech">Slide {{ $chunk['index'] }}: {{ $chunk['title'] }}</p>
                            <p class="text-xs text-slate-600 font-tech whitespace-pre-line">{{ \Illuminate\Support\Str::limit($chunk['content'], 220) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Extracted Terms --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
                <h2 class="text-base font-extrabold text-slate-900">3. المصطلحات المستخرجة للقاموس ({{ count($draftTerms) }})</h2>
                <div class="space-y-3">
                    @forelse($draftTerms as $tIdx => $term)
                        <div class="rounded-xl border border-slate-200/90 bg-[#F8F9FB] p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-center" wire:key="draft-term-{{ $tIdx }}">
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">English Term</label>
                                <input type="text" wire:model="draftTerms.{{ $tIdx }}.english_term" dir="ltr" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-tech">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">الترجمة العربية</label>
                                <input type="text" wire:model="draftTerms.{{ $tIdx }}.arabic_translation" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-bold">
                            </div>
                            <div class="md:col-span-5 space-y-2">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الشرح المبسط بالعربية</label>
                                    <input type="text" wire:model="draftTerms.{{ $tIdx }}.explanation" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">مثال السياق</label>
                                    <input type="text" wire:model="draftTerms.{{ $tIdx }}.context_example" dir="ltr" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-tech">
                                </div>
                            </div>
                            <div class="md:col-span-1 flex justify-end">
                                <button type="button" wire:click="removeTerm({{ $tIdx }})" class="px-3 py-1.5 rounded-lg bg-[#FEE2E2] hover:bg-rose-200 text-[#B91C1C] text-xs font-bold cursor-pointer">
                                    حذف
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs sm:text-sm font-medium text-slate-400">لم يتم اكتشاف مصطلحات تلقائياً في النص؛ يمكنك إضافة الأسئلة يدوياً أدناه.</p>
                    @endforelse
                </div>
            </div>

            {{-- Editable Draft Questions --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">4. مراجعة وتعديل الأسئلة المولّدة ({{ count($draftQuestions) }})</h2>
                    <button type="button" wire:click="addQuestion" class="px-3.5 py-1.5 rounded-xl bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] text-xs font-bold cursor-pointer">
                        + إضافة سؤال
                    </button>
                </div>

                <div class="space-y-4">
                    @foreach($draftQuestions as $qIdx => $question)
                        <div class="rounded-xl border border-slate-200/90 bg-[#F8F9FB] p-4 space-y-3" wire:key="draft-q-{{ $qIdx }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 text-xs font-bold font-tech" dir="ltr">#{{ $qIdx + 1 }}</span>
                                    <select wire:model="draftQuestions.{{ $qIdx }}.type" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold bg-white">
                                        <option value="multiple_choice">multiple_choice</option>
                                        <option value="translation">translation</option>
                                        <option value="fill_blank">fill_blank</option>
                                        <option value="dictation">dictation</option>
                                        <option value="speaking">speaking</option>
                                        <option value="word_matching">word_matching</option>
                                    </select>
                                </div>
                                <button type="button" wire:click="removeQuestion({{ $qIdx }})" class="px-3 py-1 rounded-lg bg-[#FEE2E2] hover:bg-rose-200 text-[#B91C1C] text-xs font-bold cursor-pointer">
                                    حذف السؤال
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">نص السؤال (Prompt)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.prompt" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الإجابة الصحيحة (Correct Answer)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.correct_answer" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-bold text-[#15803D]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الخيارات مفصولة بفاصلة (,)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.options_text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-400 mb-1">الشرح بالعربية عند الخطأ (Hint / Explanation)</label>
                                    <input type="text" wire:model="draftQuestions.{{ $qIdx }}.hint" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-slate-200">
                    <button
                        type="button"
                        wire:click="saveDraft"
                        class="px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs sm:text-sm transition cursor-pointer"
                    >
                        حفظ كمسودة للمراجعة
                    </button>
                    <button
                        type="button"
                        wire:click="publish"
                        class="px-6 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-xs transition cursor-pointer"
                    >
                        اعتماد ونشر الدرس في المسار
                    </button>
                </div>
            </div>
        </section>
    @endif
    @endif

    {{-- Draft Lessons Queue --}}
    @if($draftLessons->isNotEmpty())
        <section class="bg-white rounded-2xl border border-amber-200 p-6 space-y-4 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900">مسودات الدروس غير المنشورة ({{ $draftLessons->count() }})</h2>
            <div class="space-y-3">
                @foreach($draftLessons as $draft)
                    <div class="rounded-xl bg-[#FEF3C7]/40 border border-amber-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ $draft->title_ar }} <span class="text-xs font-tech text-slate-400" dir="ltr">({{ $draft->title }})</span></p>
                            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                                {{ $draft->module?->title_ar }} &bull; {{ $draft->questions_count }} أسئلة
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="publishExistingLesson({{ $draft->id }})"
                                class="px-4 py-1.5 rounded-lg bg-[#4F46E5] hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer"
                            >
                                نشر الآن
                            </button>
                            <button
                                type="button"
                                wire:click="deleteDraftLesson({{ $draft->id }})"
                                class="px-4 py-1.5 rounded-lg bg-[#FEE2E2] hover:bg-rose-200 text-[#B91C1C] text-xs font-bold cursor-pointer"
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
