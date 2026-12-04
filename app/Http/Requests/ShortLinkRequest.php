<?php

namespace App\Http\Requests;

use App\Support\LocalTime;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'max_responses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => [
                'nullable', 'date',
                // Время вводится в поясе варианта — сравниваем с «сейчас» корректно
                function (string $attribute, mixed $value, Closure $fail) {
                    if (is_string($value) && strtotime($value) !== false && LocalTime::parseToUtc($value)->lte(now())) {
                        $fail('Срок действия должен быть в будущем.');
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'название', 'max_responses' => 'лимит прохождений', 'expires_at' => 'срок действия'];
    }
}
