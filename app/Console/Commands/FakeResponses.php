<?php

namespace App\Console\Commands;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * php artisan polls:fake-responses {poll} {count}
 * Генерирует корректные случайные прохождения (для проверки статистики и CSV-экспорта на 50 000 записей).
 */
class FakeResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll : ID опроса} {count : Количество прохождений}';

    protected $description = 'Генерирует случайные корректные ответы на опрос';

    private const BATCH = 500;

    private const USER_AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0',
        'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36',
    ];

    private const TEXTS = ['Всё понравилось', 'Больше практики', 'Нормально', 'Хотелось бы больше примеров', 'Без замечаний', 'Сложно, но интересно'];

    public function handle(): int
    {
        $poll = Poll::withTrashed()->with('questions.options')->find($this->argument('poll'));
        $count = (int) $this->argument('count');

        if ($poll === null || $count < 1) {
            $this->error('Опрос не найден или неверное количество.');

            return self::FAILURE;
        }
        if ($poll->questions->isEmpty()) {
            $this->error('В опросе нет вопросов.');

            return self::FAILURE;
        }

        DB::connection()->disableQueryLog();
        $linkIds = $poll->links()->withTrashed()->pluck('id')->all();
        $threshold = config('polls.suspicious_seconds_per_question') * $poll->questions->count();
        $bar = $this->output->createProgressBar($count);

        for ($done = 0; $done < $count; $done += self::BATCH) {
            $size = min(self::BATCH, $count - $done);
            DB::transaction(function () use ($poll, $size, $linkIds, $threshold, $bar) {
                for ($i = 0; $i < $size; $i++) {
                    $this->fakeOne($poll, $poll->questions, $linkIds, $threshold);
                    $bar->advance();
                }
            });
        }

        // Пересчитываем счётчики ссылок по факту
        foreach ($linkIds as $linkId) {
            $responses = DB::table('responses')->where('short_link_id', $linkId)->count();
            DB::table('short_links')->where('id', $linkId)->update([
                'responses_count' => $responses,
                'visits_count' => DB::raw('GREATEST(visits_count, ' . (int) ceil($responses * 1.3) . ')'),
            ]);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Создано прохождений: $count");

        return self::SUCCESS;
    }

    private function fakeOne(Poll $poll, Collection $questions, array $linkIds, int $threshold): void
    {
        $submitted = now()->subSeconds(random_int(0, 30 * 24 * 3600));
        $duration = random_int(1, 600);

        $responseId = DB::table('responses')->insertGetId([
            'poll_id' => $poll->id,
            'short_link_id' => $linkIds ? $linkIds[array_rand($linkIds)] : null,
            'ip_address' => random_int(1, 223) . '.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254),
            'user_agent' => self::USER_AGENTS[array_rand(self::USER_AGENTS)],
            'form_token' => Str::random(40),
            'form_issued_at' => $submitted->copy()->subSeconds($duration),
            'submitted_at' => $submitted,
            'duration_seconds' => $duration,
            'is_suspicious' => $duration < $threshold,
            'is_excluded' => false,
            'created_at' => $submitted,
            'updated_at' => $submitted,
        ]);

        foreach ($questions as $question) {
            // Необязательные вопросы иногда пропускаем
            if (! $question->required && random_int(1, 100) <= 25) {
                continue;
            }
            $this->fakeAnswer($responseId, $question);
        }
    }

    private function fakeAnswer(int $responseId, Question $question): void
    {
        $answerId = DB::table('answers')->insertGetId([
            'response_id' => $responseId,
            'question_id' => $question->id,
            'question_text' => $question->text,
            'value_int' => $question->type === QuestionType::Scale ? random_int(1, $question->scale_max) : null,
            'value_text' => $question->type === QuestionType::Text ? self::TEXTS[array_rand(self::TEXTS)] : null,
        ]);

        if (! $question->type->hasOptions()) {
            return;
        }

        $take = $question->type === QuestionType::Single
            ? 1
            : random_int($question->min_choices, $question->max_choices);
        $chosen = $question->options->shuffle()->take($take)->sortBy('position');

        DB::table('answer_options')->insert($chosen->map(fn ($o) => [
            'answer_id' => $answerId,
            'option_id' => $o->id,
            'option_text' => $o->text,
        ])->values()->all());
    }
}
