<?php

namespace App\Services;

use App\Models\Poll;

/**
 * Правила редактирования в зависимости от состояния опроса (п. 3 задания).
 * Проверяются на сервере: подмена полей формы через DevTools или прямой POST даёт ошибку валидации.
 */
class PollEditGuard
{
    public const FULL = 'full';          // черновик: можно всё
    public const STRUCTURE = 'structure'; // опубликован/закрыт без ответов: тексты, категория, период, порядок
    public const TEXTS = 'texts';         // есть ответы: только заголовок, описание, период, тексты

    public function mode(Poll $poll): string
    {
        if ($poll->hasResponses()) {
            return self::TEXTS;
        }

        return $poll->isDraft() ? self::FULL : self::STRUCTURE;
    }

    /**
     * @param  array  $data  входные данные формы (title, category_id, questions...)
     * @return array<string, string> ошибки
     */
    public function violations(Poll $poll, array $data, string $mode): array
    {
        $poll->loadMissing('questions.options');
        $existing = $poll->questions->keyBy('id');
        $submitted = is_array($data['questions'] ?? null) ? $data['questions'] : [];
        $errors = [];

        if ($mode === self::FULL) {
            // Даже в черновике нельзя «присвоить» чужие вопросы и варианты
            foreach ($submitted as $i => $q) {
                $qid = $q['id'] ?? null;
                if ($qid === null || $qid === '') {
                    continue;
                }
                $question = $existing->get((int) $qid);
                if ($question === null) {
                    $errors["questions.$i.id"] = 'Вопрос не принадлежит этому опросу.';
                    continue;
                }
                $optionIds = $question->options->pluck('id')->all();
                foreach ((array) ($q['options'] ?? []) as $j => $o) {
                    $oid = $o['id'] ?? null;
                    if ($oid !== null && $oid !== '' && ! in_array((int) $oid, $optionIds, true)) {
                        $errors["questions.$i.options.$j.id"] = 'Вариант не принадлежит этому вопросу.';
                    }
                }
            }

            return $errors;
        }

        $lockedMessage = $mode === self::TEXTS
            ? 'В опросе уже есть ответы: можно менять только заголовок, описание, период и тексты.'
            : 'Опрос опубликован: нельзя добавлять и удалять вопросы и варианты, менять тип, параметры и обязательность.';

        if ($mode === self::TEXTS && isset($data['category_id']) && (int) $data['category_id'] !== $poll->category_id) {
            $errors['category_id'] = 'Категорию нельзя менять после получения ответов.';
        }

        // Набор вопросов должен совпадать с существующим
        $submittedIds = [];
        foreach ($submitted as $i => $q) {
            $qid = (int) ($q['id'] ?? 0);
            if (! $existing->has($qid)) {
                $errors['questions'] = $lockedMessage;
                continue;
            }
            $submittedIds[] = $qid;
            $question = $existing->get($qid);

            $same = ($q['type'] ?? null) === $question->type->value
                && (bool) ($q['required'] ?? true) === $question->required
                && $this->intOrNull($q['min_choices'] ?? null) === $question->min_choices
                && $this->intOrNull($q['max_choices'] ?? null) === $question->max_choices
                && $this->intOrNull($q['scale_max'] ?? null) === $question->scale_max;
            if (! $same) {
                $errors["questions.$i.type"] = $lockedMessage;
            }

            $optionIds = $question->options->pluck('id')->sort()->values()->all();
            $sentOptionIds = collect((array) ($q['options'] ?? []))->map(fn ($o) => (int) ($o['id'] ?? 0))->sort()->values()->all();
            if ($optionIds !== $sentOptionIds) {
                $errors["questions.$i.options"] = $lockedMessage;
            }
        }

        if (count($submittedIds) !== $existing->count() || count(array_unique($submittedIds)) !== count($submittedIds)) {
            $errors['questions'] = $lockedMessage;
        }

        if ($mode === self::TEXTS && $submittedIds !== $existing->keys()->all()) {
            $errors['questions'] ??= 'После получения ответов порядок вопросов менять нельзя.';
        }

        return $errors;
    }

    private function intOrNull(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
