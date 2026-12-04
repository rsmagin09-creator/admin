<?php

namespace App\Http\Requests;

use App\Support\ResponseFilters;
use Illuminate\Foundation\Http\FormRequest;

/** Фильтры списка ответов, CSV-экспорта и статистики (GET-параметры) */
class ResponseFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'link_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'suspicious' => ['nullable', 'boolean'],
        ];
    }

    public function filters(): ResponseFilters
    {
        return ResponseFilters::fromArray($this->validated());
    }
}
