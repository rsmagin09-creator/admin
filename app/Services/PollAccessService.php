<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\LocalTime;
use Symfony\Component\HttpFoundation\Response;

/**
 * Проверка доступа к опросу по короткой ссылке СТРОГО в порядке таблицы п. 5.
 * Возвращает null, если всё в порядке, иначе — HTTP-ответ с нужным кодом.
 * (Проверка «этот браузер уже прошёл» делается в контроллере — она отвечает 200.)
 */
class PollAccessService
{
    public function deny(?ShortLink $link, ?Poll $poll): ?Response
    {
        $now = now();

        // 1. Код не существует или опрос — черновик → 404
        if ($link === null || $poll === null || $poll->status === PollStatus::Draft) {
            abort(404);
        }

        // 2. Ссылка удалена или опрос удалён → 410
        if ($link->trashed() || $poll->trashed()) {
            return $this->message(410, 'Опрос больше не доступен');
        }

        // 3. Ссылка деактивирована или истёк её срок → 403
        if (! $link->is_active || $link->isExpired()) {
            return $this->message(403, 'Ссылка недействительна');
        }

        // 4. Опрос закрыт или сейчас вне периода проведения → 403
        if ($poll->status === PollStatus::Closed || ! $poll->isRunningAt($now)) {
            $details = ! $poll->hasStarted($now)
                ? 'Опрос начнётся ' . LocalTime::format($poll->starts_at) . ' (' . LocalTime::tz() . ').'
                : null;

            return $this->message(403, 'Опрос не проводится', $details);
        }

        // 5. Лимит прохождений исчерпан → 403
        if ($link->isLimitReached()) {
            return $this->message(403, 'Лимит прохождений исчерпан');
        }

        return null;
    }

    /**
     * Ищем ссылку вместе с удалёнными — чтобы отличить 404 от 410.
     * Вариант 8: коды хранятся в верхнем регистре, при открытии регистр не учитывается.
     */
    public function findLink(string $code): ?ShortLink
    {
        return ShortLink::withTrashed()->where('code', strtoupper($code))->first();
    }

    public function findPoll(ShortLink $link): ?Poll
    {
        return Poll::withTrashed()->with('category')->find($link->poll_id);
    }

    public function message(int $status, string $title, ?string $details = null): Response
    {
        return response()->view('public.message', ['title' => $title, 'details' => $details], $status);
    }
}
