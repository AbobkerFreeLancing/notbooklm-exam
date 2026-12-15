<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

        $typeRules = [$presence, Rule::enum(QuestionType::class)];

        $resolvedType = $this->resolveQuestionType();
        $shouldValidatePayload = ! $isUpdate || $this->has('payload') || $this->has('type');
        $payloadRules = ($resolvedType && $shouldValidatePayload)
            ? $this->payloadRulesFor($resolvedType)
            : [];

        return array_merge([
            'type' => $typeRules,
            'lesson_key' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'xp_value' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'payload' => [$presence, 'array'],
        ], $payloadRules);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->resolveQuestionType() !== QuestionType::MultipleChoice) {
                return;
            }

            $options = $this->input('payload.options', $this->route('question')?->payload['options'] ?? []);
            $correctIndex = $this->input('payload.correct_index', $this->route('question')?->payload['correct_index'] ?? null);

            if (is_array($options) && is_numeric($correctIndex) && (int) $correctIndex >= count($options)) {
                $validator->errors()->add(
                    'payload.correct_index',
                    'The correct_index must reference a valid item in payload.options.',
                );
            }
        });
    }

    private function resolveQuestionType(): ?QuestionType
    {
        $rawType = $this->input('type') ?? $this->route('question')?->type?->value;

        return is_string($rawType) ? QuestionType::tryFrom($rawType) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadRulesFor(QuestionType $type): array
    {
        return match ($type) {
            QuestionType::MultipleChoice => [
                'payload.question_text' => ['required', 'string', 'min:1'],
                'payload.options' => ['required', 'array', 'min:2'],
                'payload.options.*' => ['required', 'string', 'min:1'],
                'payload.correct_index' => ['required', 'integer', 'min:0'],
            ],
            QuestionType::Translation => [
                'payload.source_text' => ['required', 'string', 'min:1'],
                'payload.target_text' => ['required', 'string', 'min:1'],
                'payload.phonetic_hints' => ['nullable', 'string'],
            ],
            QuestionType::FillInBlank => [
                'payload.text_with_placeholders' => ['required', 'string', 'min:1'],
                'payload.target_words' => ['required', 'array', 'min:1'],
                'payload.target_words.*' => ['required', 'string', 'min:1'],
            ],
            QuestionType::Listening => [
                'payload.audio_url' => ['required', 'url'],
                'payload.transcription_target' => ['required', 'string', 'min:1'],
            ],
        };
    }
}
