<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lesson_id' => $this->lesson_id,
            'term_id' => $this->term_id,
            'type' => $this->type->value,
            'prompt' => $this->prompt,
            'options' => $this->options,
            'correct_answer' => $this->correct_answer,
            'hint' => $this->hint,
            'audio_url' => $this->audio_url,
            'image_url' => $this->image_url,
            'order_index' => $this->order_index,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
