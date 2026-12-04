<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Каждая строка таблицы п. 5 и порядок проверок */
class PollAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_row1_unknown_code_or_draft_poll_gives_404(): void
    {
        $this->get('/ZZZZZZZZ')->assertNotFound();

        $draft = $this->poll(PollStatus::Draft);
        $this->get('/' . $this->link($draft)->code)->assertNotFound();
    }

    public function test_row2_deleted_link_or_deleted_poll_gives_410(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $link->delete();
        $this->get('/' . $link->code)->assertStatus(410)->assertSee('Опрос больше не доступен');

        $other = $this->poll();
        $otherLink = $this->link($other);
        $other->delete();
        $this->get('/' . $otherLink->code)->assertStatus(410)->assertSee('Опрос больше не доступен');
    }

    public function test_row3_inactive_or_expired_link_gives_403(): void
    {
        $poll = $this->poll();
        $inactive = $this->link($poll, ['is_active' => false]);
        $this->get('/' . $inactive->code)->assertForbidden()->assertSee('Ссылка недействительна');

        $expired = $this->link($poll, ['expires_at' => now()->subMinute()]);
        $this->get('/' . $expired->code)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_row4_closed_or_out_of_period_gives_403_with_start_date(): void
    {
        $closed = $this->poll(PollStatus::Closed);
        $this->get('/' . $this->link($closed)->code)->assertForbidden()->assertSee('Опрос не проводится');

        $future = $this->poll(PollStatus::Published, []);
        $future->forceFill(['starts_at' => '2030-01-10 04:00:00'])->save(); // UTC → 14:00 по Владивостоку (UTC+10)
        $this->get('/' . $this->link($future)->code)->assertForbidden()
            ->assertSee('Опрос не проводится')
            ->assertSee('10.01.2030 14:00');

        $ended = $this->poll();
        $ended->forceFill(['ends_at' => now()->subHour()])->save();
        $this->get('/' . $this->link($ended)->code)->assertForbidden()->assertSee('Опрос не проводится');
    }

    public function test_row5_exhausted_limit_gives_403(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll, ['max_responses' => 1, 'responses_count' => 1]);

        $this->get('/' . $link->code)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
    }

    public function test_row6_same_browser_sees_already_passed_with_200(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);

        $this->withCookie('poll_done_' . $link->id, '1')
            ->get('/' . $link->code)
            ->assertOk()
            ->assertSee('Вы уже прошли этот опрос')
            ->assertDontSee('Завершить опрос');
    }

    public function test_row7_form_is_shown_with_questions_in_order_and_required_marks(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);

        $this->get('/' . $link->code)->assertOk()
            ->assertSeeInOrder(['Тестовый опрос', 'Любимый язык?', 'Какие IDE?', 'Оценка курса', 'Комментарий', 'Завершить опрос'])
            ->assertSee('<span class="req">*</span>', false);
    }

    public function test_checks_are_applied_strictly_in_table_order(): void
    {
        // Ссылка удалена (строка 2), опрос — черновик (строка 1) → 404
        $draft = $this->poll(PollStatus::Draft);
        $link = $this->link($draft);
        $link->delete();
        $this->get('/' . $link->code)->assertNotFound();

        // Удалена (2) и деактивирована (3) → 410
        $poll = $this->poll(PollStatus::Closed);
        $deleted = $this->link($poll, ['is_active' => false]);
        $deleted->delete();
        $this->get('/' . $deleted->code)->assertStatus(410);

        // Деактивирована (3) и опрос закрыт (4) → «Ссылка недействительна»
        $inactive = $this->link($poll, ['is_active' => false]);
        $this->get('/' . $inactive->code)->assertForbidden()->assertSee('Ссылка недействительна');

        // Опрос закрыт (4) и лимит исчерпан (5) → «Опрос не проводится»
        $limited = $this->link($poll, ['max_responses' => 1, 'responses_count' => 1]);
        $this->get('/' . $limited->code)->assertForbidden()->assertSee('Опрос не проводится');

        // Лимит исчерпан (5) и уже проходил (6) → 403 лимит
        $open = $this->poll();
        $full = $this->link($open, ['max_responses' => 1, 'responses_count' => 1]);
        $this->withCookie('poll_done_' . $full->id, '1')->get('/' . $full->code)
            ->assertForbidden()->assertSee('Лимит прохождений исчерпан');
    }

    public function test_short_link_code_matches_variant_and_creation_shows_url_once(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();

        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'Рассылка в Telegram', 'max_responses' => 5])
            ->assertRedirect("/admin/polls/{$poll->id}/links");

        $link = $poll->links()->first();
        // Вариант 8: 8 символов Crockford Base32 — цифры и латиница без I, L, O, U
        $this->assertMatchesRegularExpression('/^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{8}$/', $link->code);
        $this->assertSame(url('/' . $link->code), session('created_link'));

        $this->get("/admin/polls/{$poll->id}/links")->assertOk()->assertSee(url('/' . $link->code))->assertSee('активна');
        // flash живёт один запрос — после обновления уведомления нет
        $this->get("/admin/polls/{$poll->id}/links")->assertOk()->assertDontSee('Ссылка создана');
    }

    public function test_code_is_case_insensitive_when_opened(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);

        $this->get('/' . strtolower($link->code))->assertOk()->assertSee('Завершить опрос');
        $this->get('/' . $link->code)->assertOk();
    }

    public function test_generated_codes_use_only_crockford_alphabet(): void
    {
        $service = app(\App\Services\ShortLinkService::class);
        for ($i = 0; $i < 300; $i++) {
            $this->assertMatchesRegularExpression('/^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{8}$/', $service->generateCode());
        }
    }

    public function test_visit_counted_once_per_browser_in_30_minutes(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);

        $this->get('/' . $link->code)->assertOk();
        $this->assertSame(1, $link->fresh()->visits_count);

        // Тот же браузер (есть cookie перехода) — не считается
        $this->withCookie('poll_visit_' . $link->id, '1')->get('/' . $link->code)->assertOk();
        $this->assertSame(1, $link->fresh()->visits_count);
    }
}
