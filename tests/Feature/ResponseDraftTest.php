<?php

namespace Tests\Feature;

use App\Models\PollResponse;
use App\Models\ResponseDraft;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Вариант 8, функция H «Черновик ответа» */
class ResponseDraftTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'browser-key-0123456789abcdef0123456789ab'; // 40 символов, как у настоящей cookie

    private function saveDraft($link, array $answers)
    {
        // withCredentials — чтобы cookie отправлялись и с JSON-запросом (как fetch с credentials: 'same-origin')
        return $this->withCredentials()
            ->withCookie('poll_draft', self::KEY)
            ->postJson('/' . $link->code, ['_draft' => '1', 'answers' => $answers]);
    }

    public function test_draft_is_saved_on_server_and_restored_on_reopen(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$single, $multiple, , $text] = $poll->questions;

        $this->saveDraft($link, [
            $single->id => (string) $single->options[1]->id,
            $multiple->id => [(string) $multiple->options[2]->id],
            $text->id => 'Недописанный комментарий',
        ])->assertOk()->assertJson(['saved' => true]);

        $draft = ResponseDraft::sole();
        $this->assertSame(hash('sha256', self::KEY), $draft->draft_key); // ключ браузера хранится хешем

        $this->withCookie('poll_draft', self::KEY)->get('/' . $link->code)->assertOk()
            ->assertSee('Недописанный комментарий')
            ->assertSee('value="' . $single->options[1]->id . '" checked', false)
            ->assertSee('value="' . $multiple->options[2]->id . '" checked', false)
            ->assertSee('Восстановлен сохранённый черновик');

        // Другой браузер черновик не видит
        $this->withCookie('poll_draft', str_repeat('x', 40))->get('/' . $link->code)
            ->assertOk()->assertDontSee('Недописанный комментарий');
    }

    public function test_each_change_overwrites_the_same_draft(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $text = $poll->questions[3];

        $this->saveDraft($link, [$text->id => 'Первый вариант'])->assertOk();
        $this->saveDraft($link, [$text->id => 'Второй вариант'])->assertOk();

        $this->assertSame(1, ResponseDraft::count());
        $this->assertSame([$text->id => 'Второй вариант'], ResponseDraft::sole()->answers);
    }

    public function test_draft_expires_after_24_hours(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $text = $poll->questions[3];
        $this->saveDraft($link, [$text->id => 'Старый черновик'])->assertOk();

        $this->travel(23)->hours();
        $this->withCookie('poll_draft', self::KEY)->get('/' . $link->code)->assertSee('Старый черновик');

        $this->travel(2)->hours();
        $this->withCookie('poll_draft', self::KEY)->get('/' . $link->code)->assertDontSee('Старый черновик');

        $this->artisan('model:prune', ['--model' => [ResponseDraft::class]])->assertSuccessful();
        $this->assertSame(0, ResponseDraft::count());
    }

    public function test_drafts_do_not_count_in_stats_limits_or_responses(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll, ['max_responses' => 1]);
        $single = $poll->questions[0];

        $this->saveDraft($link, [$single->id => (string) $single->options[0]->id])->assertOk();

        $this->assertSame(0, PollResponse::count());
        $this->assertSame(0, $link->fresh()->responses_count);
        $stats = app(StatsService::class)->forPoll($poll);
        $this->assertSame(0, $stats['responses_count']);
        $this->assertSame(0, $stats['questions'][0]['answered']);

        // Черновик не занимает единственное место по лимиту — опрос всё ещё можно пройти
        $this->submit($link, $this->validAnswers($poll))->assertRedirect();
        $this->assertSame(1, PollResponse::count());
    }

    public function test_draft_is_deleted_after_successful_submission(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $this->saveDraft($link, [$poll->questions[3]->id => 'Черновик'])->assertOk();

        $this->withCookie('poll_draft', self::KEY);
        $this->submit($link, $this->validAnswers($poll))->assertRedirect('/' . $link->code);

        $this->assertSame(0, ResponseDraft::count());
        $this->assertSame(1, PollResponse::count());
    }

    public function test_draft_keeps_only_this_poll_questions_and_is_not_limited_like_submissions(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $text = $poll->questions[3];

        // Автосохранение не попадает под лимит «10 отправок в минуту»
        for ($i = 0; $i < 15; $i++) {
            $this->saveDraft($link, [$text->id => "Версия $i", 999999 => 'чужой вопрос', $poll->questions[1]->id => ['1', ['вложенный']]])
                ->assertOk();
        }

        $answers = ResponseDraft::sole()->answers;
        $this->assertSame('Версия 14', $answers[$text->id]);
        $this->assertArrayNotHasKey(999999, $answers);
        $this->assertSame(['1'], $answers[$poll->questions[1]->id]);
    }

    public function test_draft_is_not_saved_for_unavailable_poll_or_passed_browser(): void
    {
        $poll = $this->poll();
        $inactive = $this->link($poll, ['is_active' => false]);
        $this->saveDraft($inactive, [])->assertForbidden();

        $link = $this->link($poll);
        $this->withCookie('poll_done_' . $link->id, '1');
        $this->saveDraft($link, [])->assertStatus(409);

        $this->assertSame(0, ResponseDraft::count());
    }
}
