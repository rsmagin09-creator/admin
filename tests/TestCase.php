<?php

namespace Tests;

use App\Enums\PollStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\PollSaver;
use App\Services\ShortLinkService;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return User::create(['login' => 'admin', 'name' => 'Admin', 'password' => 'toor', 'role' => UserRole::Admin]);
    }

    protected function analyst(): User
    {
        return User::create(['login' => 'analyst', 'name' => 'Analyst', 'password' => 'an@lyst-2026', 'role' => UserRole::Analyst]);
    }

    protected function category(string $title = 'Образование'): Category
    {
        return Category::create(['title' => $title]);
    }

    /** Опрос из трёх вопросов: single (3 варианта), multiple (4 варианта, 1..2), scale 1..5; плюс необязательный text */
    protected function poll(PollStatus $status = PollStatus::Published, array $overrides = []): Poll
    {
        $poll = app(PollSaver::class)->create(array_merge([
            'title' => 'Тестовый опрос',
            'description' => 'Описание',
            'category_id' => ($overrides['category_id'] ?? null) ?: $this->category('Категория ' . uniqid())->id,
            'questions' => [
                ['type' => 'single', 'text' => 'Любимый язык?', 'required' => true, 'options' => [['text' => 'PHP'], ['text' => 'Python'], ['text' => 'Go']]],
                ['type' => 'multiple', 'text' => 'Какие IDE?', 'required' => true, 'min_choices' => 1, 'max_choices' => 2,
                    'options' => [['text' => 'VS Code'], ['text' => 'PhpStorm'], ['text' => 'Vim'], ['text' => 'Notepad']]],
                ['type' => 'scale', 'text' => 'Оценка курса', 'required' => true, 'scale_max' => 5],
                ['type' => 'text', 'text' => 'Комментарий', 'required' => false],
            ],
        ], $overrides));

        $poll->forceFill(['status' => $status])->save();

        return $poll->fresh('questions.options');
    }

    protected function link(Poll $poll, array $attributes = []): ShortLink
    {
        $link = app(ShortLinkService::class)->create($poll, ['name' => 'Тестовая ссылка']);
        if ($attributes) {
            $link->forceFill($attributes)->save();
        }

        return $link->fresh();
    }

    /** Корректные ответы на опрос из poll() */
    protected function validAnswers(Poll $poll): array
    {
        [$single, $multiple, $scale] = $poll->questions;

        return [
            $single->id => $single->options[0]->id,
            $multiple->id => [$multiple->options[0]->id, $multiple->options[1]->id],
            $scale->id => 4,
        ];
    }

    /** Открывает форму и возвращает выданный сервером одноразовый токен */
    protected function openForm(ShortLink $link): string
    {
        $this->get('/' . $link->code)->assertOk()->assertSee('Завершить опрос');
        $forms = session('poll_forms', []);

        return (string) array_key_last($forms);
    }

    protected function submit(ShortLink $link, array $answers, ?string $token = null): TestResponse
    {
        $token ??= $this->openForm($link);

        return $this->post('/' . $link->code, ['_form_token' => $token, 'answers' => $answers]);
    }

    /** Корректные ответы на любой опрос: первый вариант / min вариантов / середина шкалы / текст */
    protected function autoAnswers(Poll $poll, array $override = []): array
    {
        $answers = [];
        foreach ($poll->questions as $q) {
            $answers[$q->id] = match ($q->type->value) {
                'single' => $q->options[0]->id,
                'multiple' => $q->options->take($q->min_choices)->pluck('id')->all(),
                'scale' => 3,
                'text' => 'Ответ',
            };
        }

        return $override + $answers;
    }

    /** Прохождение напрямую через сервис (без HTTP), для подготовки данных */
    protected function respond(ShortLink $link, Poll $poll, array $answers): PollResponse
    {
        return app(SubmissionService::class)->submit(
            $link->fresh(), $poll, $answers, Str::random(40), now()->subMinute(), '10.0.0.1', 'PHPUnit'
        );
    }

    /** Данные формы редактирования, повторяющие текущее состояние опроса */
    protected function pollPayload(Poll $poll): array
    {
        $poll->load('questions.options');

        return [
            'title' => $poll->title,
            'description' => $poll->description,
            'category_id' => $poll->category_id,
            'starts_at' => '',
            'ends_at' => '',
            'questions' => $poll->questions->map(fn ($q) => [
                'id' => $q->id,
                'type' => $q->type->value,
                'text' => $q->text,
                'required' => $q->required ? '1' : '0',
                'min_choices' => $q->min_choices,
                'max_choices' => $q->max_choices,
                'scale_max' => $q->scale_max,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
            ])->all(),
        ];
    }
}
