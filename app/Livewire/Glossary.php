<?php

namespace App\Livewire;

use App\Models\Module;
use App\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('قاموس المصطلحات — notbooklm-exam')]
class Glossary extends Component
{
    #[Url]
    public string $search = '';

    #[Url(as: 'module')]
    public ?int $selectedModuleId = null;

    public function selectModule(?int $moduleId): void
    {
        $this->selectedModuleId = $moduleId;
    }

    public function render(): View
    {
        $userId = Auth::id();

        $modules = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->get();

        $terms = Term::query()
            ->with([
                'module',
                'spacedRepetitions' => fn ($q) => $q->when($userId, fn ($sub) => $sub->where('user_id', $userId)),
            ])
            ->withCount('questions')
            ->when($this->selectedModuleId, fn ($q) => $q->where('module_id', $this->selectedModuleId))
            ->when(trim($this->search) !== '', function ($q): void {
                $needle = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($needle): void {
                    $sub->where('english_term', 'like', $needle)
                        ->orWhere('arabic_translation', 'like', $needle)
                        ->orWhere('explanation', 'like', $needle)
                        ->orWhere('context_example', 'like', $needle);
                });
            })
            ->orderBy('english_term')
            ->get();

        return view('livewire.glossary', [
            'modules' => $modules,
            'terms' => $terms,
        ]);
    }
}
