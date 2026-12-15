<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">قاموس مصطلحات الامتحان</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">ابحث في المصطلح الإنجليزي (لغة الامتحان) أو الترجمة العربية أو الشرح، وتدرّب على أي مصطلح فوراً.</p>
        </div>
        <span class="self-start px-3 py-1.5 rounded-xl bg-[#EEF2FF] border border-indigo-200/80 text-[#4F46E5] text-xs font-bold font-tech" dir="ltr">
            {{ $terms->count() }} terms
        </span>
    </div>

    {{-- Calm Android WebView / TTS Fallback Notice --}}
    <div
        x-data="{ speechNotice: '' }"
        @speech-notice.window="speechNotice = ($event.detail && $event.detail.message) ? $event.detail.message : ''; setTimeout(() => { speechNotice = ''; }, 5000);"
        x-show="speechNotice !== ''"
        x-cloak
        class="rounded-2xl bg-[#FEF3C7] border border-amber-200 px-4 py-3 text-xs font-bold text-[#B45309] flex items-center justify-between gap-2"
    >
        <span x-text="speechNotice"></span>
        <button type="button" @click="speechNotice = ''" class="text-xs font-extrabold underline cursor-pointer">إغلاق</button>
    </div>

    {{-- Search & Module Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 space-y-4 shadow-xs">
        <div class="relative">
            <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                placeholder="ابحث بالمصطلح الإنجليزي أو الترجمة العربية أو الشرح..."
                class="w-full rounded-xl border border-slate-200 focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-100 focus:outline-none pr-10 pl-4 py-2.5 text-sm bg-[#F8F9FB]"
            >
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                wire:click="selectModule(null)"
                class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $selectedModuleId === null ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-[#F8F9FB] text-slate-600 border-slate-200 hover:bg-slate-100' }}"
            >
                الكل
            </button>
            @foreach($modules as $module)
                <button
                    type="button"
                    wire:click="selectModule({{ $module->id }})"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $selectedModuleId === $module->id ? 'bg-[#4F46E5] text-white border-[#4F46E5]' : 'bg-[#F8F9FB] text-slate-600 border-slate-200 hover:bg-slate-100' }}"
                >
                    {{ $module->title_ar }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Terms Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($terms as $term)
            @php
                $sr = $term->spacedRepetitions->first();
                $reviewCount = $sr?->repetitions ?? 0;
            @endphp
            <article class="bg-white rounded-2xl border border-slate-200/90 p-5 flex flex-col justify-between gap-3.5 hover:border-indigo-300 transition shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div dir="ltr" class="text-left">
                        <span class="inline-block text-[10px] font-bold text-[#4F46E5] bg-[#EEF2FF] px-2 py-0.5 rounded-md font-tech mb-1">
                            Exam Term
                        </span>
                        <h2 class="text-base font-bold text-slate-900 font-tech">{{ $term->english_term }}</h2>
                        @if($term->phonetic)
                            <p class="text-xs text-slate-400 font-tech mt-0.5">/{{ $term->phonetic }}/</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="window.speakEnglish(@js($term->english_term), 0.95, @js($term->audio_url))"
                            title="استمع للنطق العادي"
                            class="w-9 h-9 rounded-xl bg-[#EEF2FF] hover:bg-indigo-100 text-[#4F46E5] border border-indigo-200/80 flex items-center justify-center transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="window.speakEnglish(@js($term->english_term), 0.6, @js($term->audio_url))"
                            title="استمع ببطء"
                            class="w-9 h-9 rounded-xl bg-[#F8F9FB] hover:bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-extrabold text-[#15803D]">{{ $term->arabic_translation }}</p>

                    @if($term->explanation)
                        <p class="text-xs font-medium text-slate-600 leading-relaxed">
                            {{ $term->explanation }}
                        </p>
                    @endif

                    @if($term->context_example)
                        <p class="text-xs text-slate-500 leading-relaxed bg-[#F8F9FB] border border-slate-200/70 rounded-xl p-2.5 font-tech" dir="ltr">
                            {{ $term->context_example }}
                        </p>
                    @endif
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($term->module)
                            <span class="inline-block px-2.5 py-1 rounded-lg bg-[#F8F9FB] border border-slate-200/80 text-slate-500 text-[11px] font-semibold">
                                {{ $term->module->title_ar }}
                            </span>
                        @endif
                        <span class="inline-block px-2.5 py-1 rounded-lg bg-[#FEF3C7] text-[#B45309] text-[11px] font-bold">
                            تمت مراجعته: {{ $reviewCount }} مرة
                        </span>
                    </div>

                    @if($term->questions_count > 0)
                        <a
                            href="{{ route('review', ['term' => $term->id]) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white text-xs font-bold transition"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                            <span>تدريب سريع</span>
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200/90 p-10 text-center shadow-xs">
                <p class="text-sm font-bold text-slate-500">لم يتم العثور على مصطلحات مطابقة لبحثك.</p>
            </div>
        @endforelse
    </div>
</div>
