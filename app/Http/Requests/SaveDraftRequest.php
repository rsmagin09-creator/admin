<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Автосохранение черновика (функция H): ответы могут быть неполными, очистку делает DraftService */
class SaveDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // доступ к опросу уже проверен middleware ResolvePollLink
    }

    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array'],
        ];
    }
}
