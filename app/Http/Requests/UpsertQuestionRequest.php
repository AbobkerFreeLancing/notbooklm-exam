<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $presence = $isUpdate ? 'sometimes' : 'required';

        $resolvedType = $this->resolveQuestionType();

        return [
            'lesson_id' => [$presence, 'integer', 'exists:lessons,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'type' => [$presence, Rule::enum(QuestionType::class)],
            'prompt' => [$presence, 'string', 'min:1'],
            'options' => in_array($resolvedType, [QuestionType::MultipleChoice, QuestionType::WordMatching], true)
                ? [$presence, 'array', 'min:2']
                : ['nullable', 'array'],
            'options.*' => $resolvedType === QuestionType::WordMatching
                ? ['required_with:options']
                : ['required_with:options', 'string', 'min:1'],
            'correct_answer' => [$presence],
            'hint' => ['nullable', 'string', 'max:255'],
            'audio_url' => $resolvedType === QuestionType::Listening
                ? [$presence, 'url']
                : ['nullable', 'url'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'order_index' => [$presence, 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        if (is_array($data) && isset($data['correct_answer']) && is_array($data['correct_answer'])) {
            $data['correct_answer'] = json_encode(array_values($data['correct_answer']), JSON_THROW_ON_ERROR);
        }

        return $data;
    }

    private function resolveQuestionType(): ?QuestionType
    {
        $rawType = $this->input('type') ?? $this->route('question')?->type?->value;

        return is_string($rawType) ? QuestionType::tryFrom($rawType) : null;
    }
}
