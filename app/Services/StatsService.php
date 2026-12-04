<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Support\Percent;
use App\Support\ResponseFilters;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Статистика опроса. Число SQL-запросов постоянное (≈7) и не зависит от числа вопросов и ответов:
 * всё считается в SQL через GROUP BY / COUNT, в PHP попадают только агрегаты.
 * Исключённые прохождения не учитываются. Тексты вопросов и вариантов — актуальные.
 */
class StatsService
{
    public function forPoll(Poll $poll, ?ResponseFilters $filters = null): array
    {
        $filters ??= new ResponseFilters();
        $questions = $poll->questions()->with('options')->get();   // 2 запроса

        $base = function () use ($poll, $filters): Builder {
            $query = DB::table('responses as r')
                ->where('r.poll_id', $poll->id)
                ->where('r.is_excluded', false);
            $filters->apply($query, 'r.');

            return $query;
        };

        $total = $base()->count();

        // Сколько респондентов ответило на каждый вопрос
        $answered = $base()
            ->join('answers as a', 'a.response_id', '=', 'r.id')
            ->groupBy('a.question_id')
            ->selectRaw('a.question_id, COUNT(*) as c')
            ->pluck('c', 'question_id');

        // Сколько раз выбран каждый вариант
        $optionCounts = $base()
            ->join('answers as a', 'a.response_id', '=', 'r.id')
            ->join('answer_options as ao', 'ao.answer_id', '=', 'a.id')
            ->groupBy('ao.option_id')
            ->selectRaw('ao.option_id, COUNT(*) as c')
            ->pluck('c', 'option_id');

        // Распределение значений шкал
        $scaleRows = $base()
            ->join('answers as a', 'a.response_id', '=', 'r.id')
            ->whereNotNull('a.value_int')
            ->groupBy('a.question_id', 'a.value_int')
            ->selectRaw('a.question_id, a.value_int, COUNT(*) as c')
            ->get()
            ->groupBy('question_id');

        // 10 последних текстовых ответов на каждый вопрос — оконная функция MySQL 8
        $latest = $base()
            ->join('answers as a', 'a.response_id', '=', 'r.id')
            ->whereNotNull('a.value_text')
            ->selectRaw('a.question_id, a.value_text, ROW_NUMBER() OVER (PARTITION BY a.question_id ORDER BY r.submitted_at DESC, a.id DESC) as rn');
        $texts = DB::query()->fromSub($latest, 't')
            ->where('rn', '<=', 10)
            ->orderBy('question_id')->orderBy('rn')
            ->get()
            ->groupBy('question_id');

        $result = [];
        foreach ($questions as $question) {
            $count = (int) ($answered[$question->id] ?? 0);
            $item = [
                'id' => $question->id,
                'type' => $question->type->value,
                'text' => $question->text,
                'required' => $question->required,
                'answered' => $count,
                'skipped' => $question->required ? null : max(0, $total - $count),
            ];

            switch ($question->type) {
                case QuestionType::Single:
                    $counts = [];
                    foreach ($question->options as $option) {
                        $counts[$option->id] = (int) ($optionCounts[$option->id] ?? 0);
                    }
                    $percents = Percent::largestRemainder($counts);
                    $item['options'] = $question->options->map(fn ($o) => [
                        'id' => $o->id, 'text' => $o->text, 'count' => $counts[$o->id], 'percent' => $percents[$o->id],
                    ])->all();
                    break;

                case QuestionType::Multiple:
                    $item['options'] = $question->options->map(function ($o) use ($optionCounts, $count) {
                        $c = (int) ($optionCounts[$o->id] ?? 0);

                        return ['id' => $o->id, 'text' => $o->text, 'count' => $c, 'percent' => Percent::of($c, $count)];
                    })->all();
                    break;

                case QuestionType::Scale:
                    $distribution = [];
                    for ($v = 1; $v <= $question->scale_max; $v++) {
                        $distribution[(string) $v] = 0;
                    }
                    foreach ($scaleRows->get($question->id, collect()) as $row) {
                        $distribution[(string) $row->value_int] = (int) $row->c;
                    }
                    $item['average'] = $this->average($distribution);
                    $item['median'] = $this->median($distribution);
                    $item['distribution'] = $distribution;
                    break;

                case QuestionType::Text:
                    $item['latest'] = $texts->get($question->id, collect())->pluck('value_text')->all();
                    break;
            }

            $result[] = $item;
        }

        return ['poll' => $poll, 'responses_count' => $total, 'questions' => $result];
    }

    /** JSON для API — структура фиксирована заданием (п. 9) */
    public function toApi(Poll $poll): array
    {
        $stats = $this->forPoll($poll);

        return [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status->value,
                'responses_count' => $stats['responses_count'],
            ],
            'questions' => array_map(function (array $q) {
                $item = ['id' => $q['id'], 'type' => $q['type'], 'text' => $q['text'], 'answered' => $q['answered']];

                return match ($q['type']) {
                    'single', 'multiple' => $item + ['options' => $q['options']],
                    'scale' => $item + [
                        'average' => $q['average'],
                        'median' => $q['median'],
                        'distribution' => (object) $q['distribution'],
                    ],
                    default => $item + ['latest' => $q['latest']],
                };
            }, $stats['questions']),
        ];
    }

    private function average(array $distribution): float
    {
        $n = array_sum($distribution);
        if ($n === 0) {
            return 0.0;
        }
        $sum = 0;
        foreach ($distribution as $value => $count) {
            $sum += (int) $value * $count;
        }

        return round($sum / $n, 2);
    }

    /** Медиана по распределению: средний элемент (или среднее двух средних) упорядоченного ряда */
    private function median(array $distribution): int|float
    {
        $n = array_sum($distribution);
        if ($n === 0) {
            return 0;
        }

        $positions = $n % 2 === 1 ? [intdiv($n + 1, 2)] : [$n / 2, $n / 2 + 1];
        $values = [];
        $cumulative = 0;
        foreach ($distribution as $value => $count) {
            $cumulative += $count;
            foreach ($positions as $i => $pos) {
                if (! isset($values[$i]) && $cumulative >= $pos) {
                    $values[$i] = (int) $value;
                }
            }
        }

        $median = array_sum($values) / count($values);

        return $median == (int) $median ? (int) $median : $median;
    }
}
