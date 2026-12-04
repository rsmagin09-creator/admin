<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * Серверная валидация ответов (не зависит от JavaScript).
 * Любые «чужие» варианты, неизвестные вопросы и неверные типы данных дают ошибку валидации,
 * а не 500: значения не приводятся к типам, пока не проверены.
 */
class SubmitPollRequest extends FormRequest
{
    private ?Collection $questions = null;

    /** @var array<int, int|int[]|string> */
    private array $clean = [];

    public function authorize(): bool
    {
        return true; // доступ к опросу уже проверен middleware ResolvePollLink
    }

    public function rules(): array
    {
        return [
            '_form_token' => ['required', 'string', 'max:64'],
            'answers' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            '_form_token.required' => 'Форма устарела, обновите страницу.',
            'answers.array' => 'Некорректные данные формы.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $answers = $this->input('answers', []);
            if (! is_array($answers)) {
                return;
            }

            $questions = $this->questions();
            $known = $questions->pluck('id')->map(fn ($id) => (string) $id)->all();

            // Несуществующий вопрос (или вопрос другого опроса) в запросе
            foreach (array_keys($answers) as $key) {
                if (! in_array((string) $key, $known, true)) {
                    $validator->errors()->add('answers', 'Ответ на неизвестный вопрос.');
                    break;
                }
            }

            foreach ($questions as $question) {
                $value = $answers[$question->id] ?? null;
                $error = $this->checkAnswer($question, $value);
                if ($error !== null) {
                    $validator->errors()->add('answers.' . $question->id, $error);
                }
            }
        }];
    }

    /** Возвращает сообщение об ошибке или null; корректный ответ кладёт в $this->clean */
    private function checkAnswer(Question $question, mixed $value): ?string
    {
        $empty = $value === null || $value === '' || $value === [];
        $optionIds = $question->options->pluck('id')->all();

        switch ($question->type) {
            case QuestionType::Single:
                if ($empty) {
                    return $question->required ? 'Выберите один вариант.' : null;
                }
                if (! is_scalar($value) || ! in_array((int) $value, $optionIds, true) || (string) (int) $value !== (string) $value) {
                    return 'Выбран недопустимый вариант.';
                }
                $this->clean[$question->id] = (int) $value;

                return null;

            case QuestionType::Multiple:
                if ($empty) {
                    return $question->required ? "Выберите от {$question->min_choices} до {$question->max_choices} вариантов." : null;
                }
                if (! is_array($value)) {
                    return 'Некорректный ответ.';
                }
                $ids = [];
                foreach ($value as $item) {
                    if (! is_scalar($item) || (string) (int) $item !== (string) $item || ! in_array((int) $item, $optionIds, true)) {
                        return 'Выбран недопустимый вариант.';
                    }
                    $ids[] = (int) $item;
                }
                if (count($ids) !== count(array_unique($ids))) {
                    return 'Варианты не должны повторяться.';
                }
                if (count($ids) < $question->min_choices || count($ids) > $question->max_choices) {
                    return "Выберите от {$question->min_choices} до {$question->max_choices} вариантов.";
                }
                $this->clean[$question->id] = $ids;

                return null;

            case QuestionType::Scale:
                if ($empty) {
                    return $question->required ? 'Выберите значение.' : null;
                }
                $int = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
                if ($int === false || $int < 1 || $int > $question->scale_max) {
                    return "Значение должно быть целым числом от 1 до {$question->scale_max}.";
                }
                $this->clean[$question->id] = $int;

                return null;

            case QuestionType::Text:
                if ($value !== null && ! is_string($value)) {
                    return 'Некорректный ответ.';
                }
                $text = trim((string) $value);
                if (mb_strlen($text) > QuestionType::TEXT_MAX_LENGTH) {
                    return 'Не длиннее 500 символов.';
                }
                if ($text === '') {
                    return $question->required ? 'Напишите ответ.' : null;
                }
                $this->clean[$question->id] = $text;

                return null;
        }

        return null;
    }

    /** Провалидированные ответы: question_id => значение (пропущенные необязательные — отсутствуют) */
    public function answers(): array
    {
        return $this->clean;
    }

    public function poll(): Poll
    {
        return $this->attributes->get('poll');
    }

    private function questions(): Collection
    {
        return $this->questions ??= $this->poll()->questions()->with('options')->get();
    }

    /** При ошибке — обратно на страницу опроса (с сохранёнными ответами) */
    protected function getRedirectUrl(): string
    {
        return url('/' . $this->route('code'));
    }
}
