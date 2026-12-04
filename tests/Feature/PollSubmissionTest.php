<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Answer;
use App\Models\AnswerOption;
use App\Models\PollResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_submission_is_saved_with_snapshots_and_redirects_to_thanks(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $answers = $this->validAnswers($poll);
        $answers[$poll->questions[3]->id] = '  Всё отлично  ';

        $this->submit($link, $answers)->assertRedirect('/' . $link->code);
        $this->get('/' . $link->code)->assertOk()->assertSee('Спасибо за прохождение опроса');

        $response = PollResponse::with('answers.answerOptions')->sole();
        $this->assertSame($link->id, $response->short_link_id);
        $this->assertSame('127.0.0.1', $response->ip_address);
        $this->assertCount(4, $response->answers);
        $this->assertSame('PHP', $response->answers[0]->answerOptions[0]->option_text);
        $this->assertSame(['VS Code', 'PhpStorm'], $response->answers[1]->answerOptions->pluck('option_text')->all());
        $this->assertSame(4, $response->answers[2]->value_int);
        $this->assertSame('Всё отлично', $response->answers[3]->value_text); // пробелы обрезаны
        $this->assertSame(1, $link->fresh()->responses_count);
    }

    public function test_option_from_another_question_is_a_validation_error_not_500(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$single, $multiple] = $poll->questions;

        $answers = $this->validAnswers($poll);
        $answers[$single->id] = $multiple->options[0]->id; // вариант чужого вопроса
        $this->submit($link, $answers)->assertRedirect('/' . $link->code)->assertSessionHasErrors("answers.{$single->id}");

        // Вариант из другого опроса
        $other = $this->poll();
        $answers = $this->validAnswers($poll);
        $answers[$multiple->id] = [$other->questions[1]->options[0]->id];
        $this->submit($link, $answers)->assertSessionHasErrors("answers.{$multiple->id}");

        $this->assertSame(0, PollResponse::count());
    }

    public function test_unknown_question_and_malformed_values_are_validation_errors(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$single, $multiple, $scale, $text] = $poll->questions;

        $answers = $this->validAnswers($poll) + [999999 => 'x'];
        $this->submit($link, $answers)->assertSessionHasErrors('answers');

        $answers = $this->validAnswers($poll);
        $answers[$single->id] = ['массив вместо id'];
        $answers[$multiple->id] = [$multiple->options[0]->id, $multiple->options[0]->id]; // повтор
        $answers[$scale->id] = 6;                                                      // вне 1..5
        $answers[$text->id] = str_repeat('я', 501);                                    // длиннее 500
        $this->submit($link, $answers)->assertSessionHasErrors([
            "answers.{$single->id}", "answers.{$multiple->id}", "answers.{$scale->id}", "answers.{$text->id}",
        ]);

        // Обязательные вопросы без ответа
        $this->submit($link, [])->assertSessionHasErrors(["answers.{$single->id}", "answers.{$multiple->id}", "answers.{$scale->id}"])
            ->assertSessionDoesntHaveErrors("answers.{$text->id}");

        $this->assertSame(0, PollResponse::count());
    }

    public function test_answers_are_kept_after_validation_error(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $answers = $this->validAnswers($poll);
        $answers[$poll->questions[2]->id] = 99;
        $answers[$poll->questions[3]->id] = 'Мой комментарий';

        $this->submit($link, $answers);
        $this->get('/' . $link->code)->assertOk()
            ->assertSee('Мой комментарий')
            ->assertSee('Значение должно быть целым числом от 1 до 5.');
    }

    public function test_link_limit_is_never_exceeded(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll, ['max_responses' => 1]);

        // Две формы выданы до отправки (как два браузера одновременно)
        $first = $this->openForm($link);
        $second = $this->openForm($link);

        $this->submit($link, $this->validAnswers($poll), $first)->assertRedirect();
        $this->submit($link, $this->validAnswers($poll), $second)->assertForbidden()->assertSee('Лимит прохождений исчерпан');

        $this->assertSame(1, PollResponse::count());
        $this->assertSame(1, $link->fresh()->responses_count);
    }

    public function test_same_browser_cannot_pass_twice_and_resubmission_creates_no_duplicate(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $token = $this->openForm($link);

        $first = $this->submit($link, $this->validAnswers($poll), $token);
        $first->assertCookie('poll_done_' . $link->id);

        // Повторная отправка той же формы (двойной клик / F5 после POST)
        $this->post('/' . $link->code, ['_form_token' => $token, 'answers' => $this->validAnswers($poll)])->assertRedirect();
        $this->assertSame(1, PollResponse::count());

        // С cookie «уже прошёл» — ни формы, ни сохранения
        $this->withCookie('poll_done_' . $link->id, '1');
        $this->get('/' . $link->code)->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->post('/' . $link->code, ['_form_token' => 'any', 'answers' => $this->validAnswers($poll)])
            ->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->assertSame(1, PollResponse::count());
    }

    public function test_more_than_10_submissions_per_minute_from_one_ip_get_429(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/' . $link->code, ['_form_token' => 'bad', 'answers' => []])->assertRedirect();
        }
        $this->post('/' . $link->code, ['_form_token' => 'bad', 'answers' => []])->assertStatus(429);
    }

    public function test_duration_is_measured_on_server_and_fast_submission_is_suspicious(): void
    {
        $this->freezeTime();
        $poll = $this->poll(); // 4 вопроса × 4 с = порог 16 с
        $fast = $this->link($poll);
        $this->submit($fast, $this->validAnswers($poll), $this->openForm($fast));

        $slow = $this->link($poll);
        $token = $this->openForm($slow);
        $this->travel(65)->seconds();
        $this->submit($slow, $this->validAnswers($poll), $token);

        $this->assertTrue(PollResponse::where('short_link_id', $fast->id)->sole()->is_suspicious);
        $slowResponse = PollResponse::where('short_link_id', $slow->id)->sole();
        $this->assertFalse($slowResponse->is_suspicious);
        $this->assertSame(65, $slowResponse->duration_seconds);
    }

    public function test_changing_option_text_does_not_change_saved_answers(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $this->respond($this->link($poll), $poll, $this->validAnswers($poll));

        $payload = $this->pollPayload($poll);
        $payload['questions'][0]['text'] = 'Основной язык?';
        $payload['questions'][0]['options'][0]['text'] = 'PHP 8';
        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasNoErrors();

        $this->assertSame('PHP 8', $poll->questions[0]->options[0]->fresh()->text);
        $this->assertSame('PHP', AnswerOption::first()->option_text);
        $this->assertSame('Любимый язык?', Answer::where('question_id', $poll->questions[0]->id)->value('question_text'));

        // В просмотре ответов — старый текст, в статистике — новый
        $this->get("/admin/polls/{$poll->id}/responses")->assertSee('Любимый язык?')->assertDontSee('Основной язык?');
        $this->get("/admin/polls/{$poll->id}/stats")->assertSee('Основной язык?')->assertSee('PHP 8');
    }

    public function test_deleting_short_link_keeps_responses(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Published);
        $link = $this->link($poll);
        $this->respond($link, $poll, $this->validAnswers($poll));

        $this->delete("/admin/polls/{$poll->id}/links/{$link->id}")->assertSessionHas('success');

        $this->assertSoftDeleted($link);
        $this->assertSame(1, PollResponse::where('short_link_id', $link->id)->count());
        $this->get("/admin/polls/{$poll->id}/responses")->assertSee('ссылка удалена');
    }
}
