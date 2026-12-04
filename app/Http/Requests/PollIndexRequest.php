<?php

namespace App\Http\Requests;

use App\Enums\PollStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Фильтры списка опросов — хранятся в адресной строке */
class PollIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(PollStatus::class)],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['created_at', 'responses_count'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
