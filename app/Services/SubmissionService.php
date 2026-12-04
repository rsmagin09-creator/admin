<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Exceptions\SubmissionRejectedException;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SubmissionService
{
    /**
     * Сохраняет прохождение. Проверка лимита и запись — в одной транзакции
     * с блокировкой строки ссылки (SELECT ... FOR UPDATE): две одновременные отправки
     * по ссылке с лимитом 1 выполняются по очереди, и вторая увидит уже увеличенный счётчик.
     *
     * @param  array<int, int|int[]|string>  $answers  question_id => значение (уже провалидировано)
     *
     * @throws SubmissionRejectedException
     */
    public function submit(
        ShortLink $link,
        Poll $poll,
        array $answers,
        string $formToken,
        CarbonInterface $issuedAt,
        string $ip,
        ?string $userAgent,
    ): PollResponse {
        return DB::transaction(function () use ($link, $poll, $answers, $formToken, $issuedAt, $ip, $userAgent) {
            $locked = ShortLink::query()->whereKey($link->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->is_active || $locked->isExpired()) {
                throw new SubmissionRejectedException('Ссылка недействительна');
            }
            if ($locked->isLimitReached()) {
                throw new SubmissionRejectedException('Лимит прохождений исчерпан');
            }

            // Та же форма уже сохранена (повторная отправка) — вторую запись не создаём
            $existing = PollResponse::query()->where('form_token', $formToken)->first();
            if ($existing !== null) {
                return $existing;
            }

            $questions = $poll->questions()->with('options')->get();
            $now = now();
            $duration = max(0, $now->getTimestamp() - $issuedAt->getTimestamp());
            $threshold = config('polls.suspicious_seconds_per_question') * $questions->count();

            $response = new PollResponse();
            $response->poll_id = $poll->id;
            $response->short_link_id = $link->id;
            $response->ip_address = $ip;
            $response->user_agent = $userAgent !== null ? mb_substr($userAgent, 0, 512) : null;
            $response->form_token = $formToken;
            $response->form_issued_at = $issuedAt;
            $response->submitted_at = $now;
            $response->duration_seconds = $duration;
            $response->is_suspicious = $duration < $threshold;
            $response->save();

            foreach ($questions as $question) {
                if (! array_key_exists($question->id, $answers)) {
                    continue; // необязательный вопрос пропущен
                }
                $value = $answers[$question->id];

                // Копируем тексты вопроса и вариантов — «как видел пользователь»
                $answer = $response->answers()->create([
                    'question_id' => $question->id,
                    'question_text' => $question->text,
                    'value_int' => $question->type === QuestionType::Scale ? (int) $value : null,
                    'value_text' => $question->type === QuestionType::Text ? (string) $value : null,
                ]);

                if ($question->type->hasOptions()) {
                    $ids = array_map('intval', (array) $value);
                    foreach ($question->options->whereIn('id', $ids) as $option) {
                        $answer->answerOptions()->create(['option_id' => $option->id, 'option_text' => $option->text]);
                    }
                }
            }

            ShortLink::query()->whereKey($link->id)->increment('responses_count');

            return $response;
        });
    }
}
