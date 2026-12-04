<?php

namespace App\Http\Requests;

use App\Services\PollEditGuard;
use Illuminate\Validation\Validator;

class UpdatePollRequest extends StorePollRequest
{
    public function after(): array
    {
        return [
            ...parent::after(),
            // Правила редактирования по состоянию опроса — только на сервере, без доверия к форме
            function (Validator $validator) {
                $guard = app(PollEditGuard::class);
                $poll = $this->route('poll');
                $mode = $guard->mode($poll);

                foreach ($guard->violations($poll, $this->all(), $mode) as $key => $message) {
                    $validator->errors()->add($key, $message);
                }
            },
        ];
    }
}
