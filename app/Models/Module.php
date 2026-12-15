<?php

namespace App\Models;

use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory;

    protected $fillable = [
        'notebook_id',
        'title',
        'title_ar',
        'description',
        'notebook_title',
        'source_name',
        'source_type',
        'source_order',
        'source_status',
        'notebook_ref',
        'source_content',
        'source_excerpt',
        'order_index',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_index' => 'integer',
            'source_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Notebook, $this>
     */
    public function notebook(): BelongsTo
    {
        return $this->belongsTo(Notebook::class);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order_index');
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }

    public static function detectSourceType(string $name): string
    {
        $lower = mb_strtolower(trim($name), 'UTF-8');

        return match (true) {
            str_contains($lower, '.pdf') => 'PDF',
            str_contains($lower, '.pptx'), str_contains($lower, '.ppt') => 'PPTX',
            str_contains($lower, '.docx'), str_contains($lower, '.doc') => 'DOCX',
            str_contains($lower, '.txt'), str_contains($lower, '.md') => 'TEXT',
            default => 'NOTES',
        };
    }
}
