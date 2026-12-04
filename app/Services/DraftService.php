<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\ResponseDraft;
use App\Models\ShortLink;

/**
 * Функция H «Черновик ответа».
 * Незавершённое прохождение сохраняется на сервере при каждом изменении ответа (привязка — к cookie браузера)
 * и восстанавливается при повторном открытии в течение 24 часов.
 * Черновики живут в отдельной таблице и не влияют на статистику, лимиты и счётчик прохождений.
 */
class DraftService
{
    public function save(ShortLink $link, Poll $poll, string $browserKey, mixed $answers): ResponseDraft
    {
        $draft = ResponseDraft::query()->updateOrCreate(
            ['short_link_id' => $link->id, 'draft_key' => $this->hash($browserKey)],
            ['answers' => $this->sanitize($poll, is_array($answers) ? $answers : [])],
        );
        $draft->touch(); // срок 24 часа отсчитывается от последнего изменения

        return $draft;
    }

    /** @return array<int, string|string[]> ответы черновика или пустой массив */
    public function restore(ShortLink $link, ?string $browserKey): array
    {
        if ($browserKey === null || $browserKey === '') {
            return [];
        }

        return ResponseDraft::query()
            ->alive()
            ->where('short_link_id', $link->id)
            ->where('draft_key', $this->hash($browserKey))
            ->value('answers') ?? [];
    }

    public function forget(ShortLink $link, ?string $browserKey): void
    {
        if ($browserKey) {
            ResponseDraft::query()
                ->where('short_link_id', $link->id)
                ->where('draft_key', $this->hash($browserKey))
                ->delete();
        }
    }

    /**
     * Черновик может быть неполным, поэтому полной валидации нет. Но в БД попадают только вопросы
     * этого опроса и только строки / списки строк разумной длины.
     */
    private function sanitize(Poll $poll, array $answers): array
    {
        $clean = [];
        foreach ($poll->questions()->get(['id', 'type']) as $question) {
            $value = $answers[$question->id] ?? null;

            if ($question->type === QuestionType::Multiple) {
                if (is_array($value)) {
                    $items = array_filter($value, fn ($item) => is_scalar($item) && ctype_digit((string) $item));
                    $clean[$question->id] = array_slice(array_values(array_map('strval', $items)), 0, QuestionType::MAX_OPTIONS);
                }
            } elseif (is_scalar($value) && $value !== '') {
                $clean[$question->id] = mb_substr((string) $value, 0, QuestionType::TEXT_MAX_LENGTH);
            }
        }

        return $clean;
    }

    private function hash(string $browserKey): string
    {
        return hash('sha256', $browserKey);
    }
}
