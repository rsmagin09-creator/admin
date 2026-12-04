<?php

namespace App\Http\Requests;

use App\Enums\PollStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangePollStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(PollStatus::class)]];
    }

    public function target(): PollStatus
    {
        return PollStatus::from($this->validated('status'));
    }
}
