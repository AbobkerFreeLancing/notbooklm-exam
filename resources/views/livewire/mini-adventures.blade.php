<div class="space-y-6 pb-8" x-data @feedback-tone.window="window.playFeedbackTone($event.detail.isCorrect)">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">مهام وبوابات الامتحان (Mini Adventures)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">اجتز كل بوابة عبر كشف الخطأ الامتحاني الشائع لفتح البوابة التالية وكسب النقاط.</p>
        </div>
        <span class="self-start px-3 py-1.5 rounded-xl bg-[#EEF2FF] text-[#4F46E5] text-xs font-bold font-tech" dir="ltr">
            +{{ $totalSessionXp }} XP
        </span>
    </div>

    {{-- Sequential Gate Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach($gates as $gateId => $gate)
            @php
                $isUnlocked = in_array($gateId, $unlockedGates, true);
                $isCompleted = in_array($gateId, $completedGates, true);
                $isActive = $activeGate === $gateId;
            @endphp
            <button
                type="button"
                wire:click="openGate({{ $gateId }})"
                @disabled(! $isUnlocked)
                class="text-right p-4 rounded-2xl border transition {{ ! $isUnlocked ? 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed' : ($isActive ? 'bg-[#EEF2FF] border-[#4F46E5] text-slate-900 cursor-pointer' : 'bg-white border-slate-200/90 hover:border-indigo-300 text-slate-800 cursor-pointer') }}"
            >
                <div class="flex items-center justify-between text-xs font-bold mb-1">
                    <span class="font-tech" dir="ltr">Gate {{ $gateId }}</span>
                    <span class="px-2 py-0.5 rounded-md {{ $isCompleted ? 'bg-[#DCFCE7] text-[#15803D]' : ($isUnlocked ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-white text-slate-400') }}">
                        {{ $isCompleted ? 'مكتملة' : ($isUnlocked ? 'مفتوحة' : 'مغلقة') }}
                    </span>
                </div>
                <p class="text-sm font-extrabold">{{ $gate['title'] }}</p>
            </button>
        @endforeach
    </div>

    {{-- Active Gate Challenge --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 space-y-5 shadow-xs">
        <div class="space-y-2">
            <span class="inline-block px-2.5 py-0.5 rounded-lg bg-[#EEF2FF] text-[#4F46E5] text-xs font-bold">
                الشارة: {{ $currentGate['badge'] }}
            </span>
            <h2 class="text-lg font-extrabold text-slate-900">{{ $currentGate['scenario_ar'] }}</h2>
            <p class="text-xs sm:text-sm font-tech text-slate-700 bg-[#F8F9FB] border border-slate-200/80 rounded-xl p-3 text-left" dir="ltr">
                {{ $currentGate['scenario_en'] }}
            </p>
        </div>

        <div class="space-y-2.5">
            @foreach($currentGate['options'] as $opt)
                @php
                    $isSelected = $selectedOption === $opt;
                    $isCorrectOption = $opt === $currentGate['correct'];
                @endphp
                <button
                    type="button"
                    wire:click="submitGate(@js($opt))"
                    class="w-full text-right p-4 rounded-2xl border text-sm font-bold transition cursor-pointer {{ $lastGatePassed !== null && $isSelected && $isCorrectOption ? 'bg-[#DCFCE7] border-emerald-300 text-[#15803D]' : ($lastGatePassed === false && $isSelected ? 'bg-[#FEE2E2] border-rose-300 text-[#B91C1C]' : 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-[#F8F9FB] text-slate-800') }}"
                >
                    {{ $opt }}
                </button>
            @endforeach
        </div>

        @if($lastGatePassed === true)
            <div class="rounded-2xl bg-[#DCFCE7] border border-emerald-200 p-4 text-xs sm:text-sm font-bold text-[#15803D]">
                أحسنت! تم فتح البوابة التالية. {{ $currentGate['explanation'] }}
            </div>
        @elseif($lastGatePassed === false)
            <div class="rounded-2xl bg-[#FEE2E2] border border-rose-200 p-4 text-xs sm:text-sm font-bold text-[#B91C1C]">
                إجابة غير صحيحة — أعد قراءة الادعاء الامتحاني وجرّب مرة أخرى.
            </div>
        @endif
    </section>
</div>
