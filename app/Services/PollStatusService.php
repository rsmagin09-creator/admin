<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Poll;
use DomainException;

/**
 * Переходы статусов: черновик → опубликован → закрыт; закрытый можно снова опубликовать,
 * если дата окончания не задана или ещё не наступила. Вернуть в черновик нельзя.
 */
class PollStatusService
{
    public function allowedTargets(Poll $poll): array
    {
        return match ($poll->status) {
            PollStatus::Draft => [PollStatus::Published],
            PollStatus::Published => [PollStatus::Closed],
            PollStatus::Closed => $poll->hasEnded(now()) ? [] : [PollStatus::Published],
        };
    }

    /** @throws DomainException */
    public function transition(Poll $poll, PollStatus $target): void
    {
        if (! in_array($target, $this->allowedTargets($poll), true)) {
            throw new DomainException(match (true) {
                $target === PollStatus::Draft => 'Вернуть опрос в черновик нельзя.',
                $poll->status === PollStatus::Closed && $target === PollStatus::Published => 'Нельзя опубликовать: дата окончания уже наступила.',
                default => 'Недопустимый переход статуса: «' . $poll->status->label() . '» → «' . $target->label() . '».',
            });
        }

        if ($target === PollStatus::Published) {
            $problems = $this->publishProblems($poll);
            if ($problems !== []) {
                throw new DomainException('Нельзя опубликовать: ' . implode(' ', $problems));
            }
        }

        $poll->status = $target;
        $poll->save();
    }

    /** Опубликовать можно, если есть хотя бы один вопрос и все вопросы корректны */
    public function publishProblems(Poll $poll): array
    {
        $poll->load('questions.options');
        if ($poll->questions->isEmpty()) {
            return ['в опросе нет ни одного вопроса.'];
        }

        $problems = [];
        foreach ($poll->questions as $question) {
            foreach (QuestionRules::checkModel($question) as $message) {
                $problems[] = '«' . $question->text . '»: ' . $message;
            }
        }

        return $problems;
    }
}
