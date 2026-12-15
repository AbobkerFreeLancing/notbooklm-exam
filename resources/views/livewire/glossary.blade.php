<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">📖 قاموس المصطلحات التقنية</h1>
            <p class="text-sm text-slate-500 mt-1">ابحث في المصطلح الإنجليزي أو الترجمة العربية أو الشرح، وتدرّب على أي مصطلح فوراً.</p>
        </div>
        <span class="self-start px-3 py-1.5 rounded-xl bg-violet-100 text-violet-700 text-xs font-black font-tech" dir="ltr">
            {{ $terms->count() }} terms
        </span>
    </div>

    {{-- Search & Module Filter --}}
    <div class="bg-white rounded-3xl border border-slate-200 p-4 space-y-4 shadow-sm">
        <div class="relative">
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                placeholder="ابحث بالمصطلح الإنجليزي أو الترجمة العربية أو الشرح..."
                class="w-full rounded-2xl border-2 border-slate-200 focus:border-violet-500 focus:outline-none px-4 py-3 text-sm font-semibold"
            >
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                wire:click="selectModule(null)"
                class="px-4 py-2 rounded-xl text-xs font-extrabold border-b-2 transition cursor-pointer {{ $selectedModuleId === null ? 'bg-violet-600 text-white border-violet-800' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
            >
                الكل
            </button>
            @foreach($modules as $module)
                <button
                    type="button"
                    wire:click="selectModule({{ $module->id }})"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold border-b-2 transition cursor-pointer {{ $selectedModuleId === $module->id ? 'bg-violet-600 text-white border-violet-800' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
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
            <article class="bg-white rounded-3xl border-2 border-slate-200 p-5 flex flex-col justify-between gap-3 hover:border-violet-300 transition shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div dir="ltr" class="text-left">
                        <h2 class="text-lg font-black text-slate-900 font-tech">{{ $term->english_term }}</h2>
                        @if($term->phonetic)
                            <p class="text-xs text-slate-400 font-tech mt-0.5">/{{ $term->phonetic }}/</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            onclick="speakEnglish(@js($term->english_term), 0.95, @js($term->audio_url))"
                            title="استمع للنطق العادي"
                            class="w-10 h-10 rounded-2xl bg-sky-100 hover:bg-sky-200 text-sky-600 border-b-2 border-sky-300 active:border-b-0 active:translate-y-0.5 flex items-center justify-center transition cursor-pointer"
                        >
                            🔊
                        </button>
                        <button
                            type="button"
                            onclick="speakEnglish(@js($term->english_term), 0.6, @js($term->audio_url))"
                            title="استمع ببطء"
                            class="w-10 h-10 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 border-b-2 border-slate-300 active:border-b-0 active:translate-y-0.5 flex items-center justify-center text-sm transition cursor-pointer"
                        >
                            🐢
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="text-base font-extrabold text-emerald-700">{{ $term->arabic_translation }}</p>

                    @if($term->explanation)
                        <p class="text-xs font-semibold text-slate-600 leading-relaxed">
                            💡 {{ $term->explanation }}
                        </p>
                    @endif

                    @if($term->context_example)
                        <p class="text-xs text-slate-500 leading-relaxed bg-slate-50 rounded-xl p-2.5 font-tech" dir="ltr">
                            {{ $term->context_example }}
                        </p>
                    @endif
                </div>

                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($term->module)
                            <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-bold">
                                {{ $term->module->title_ar }}
                            </span>
                        @endif
                        <span class="inline-block px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-bold">
                            تمت مراجعته: {{ $reviewCount }} مرة
                        </span>
                    </div>

                    @if($term->questions_count > 0)
                        <a
                            href="{{ route('review', ['term' => $term->id]) }}"
                            class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 border-b-2 border-emerald-700 active:border-b-0 active:translate-y-0.5 text-white text-xs font-black transition"
                        >
                            🎯 تدريب سريع
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="md:col-span-2 bg-white rounded-3xl border border-slate-200 p-10 text-center">
                <p class="text-slate-500 font-bold">لم يتم العثور على مصطلحات مطابقة لبحثك.</p>
            </div>
        @endforelse
    </div>
</div>
