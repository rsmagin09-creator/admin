<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\ApiToken;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_form(): void
    {
        foreach (['/admin', '/admin/polls', '/admin/categories', '/admin/audit', '/admin/tokens'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->get('/admin/login')->assertOk()->assertSee('Вход в админ-панель');
        $this->assertGuest();
    }

    public function test_admin_logs_in_and_session_id_is_regenerated(): void
    {
        $this->admin();
        $this->get('/admin/login');
        $before = session()->getId();

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');

        $this->assertAuthenticated();
        $this->assertNotSame($before, session()->getId());
    }

    public function test_password_is_stored_as_hash(): void
    {
        $user = $this->admin();
        $this->assertNotSame('toor', $user->getRawOriginal('password'));
        $this->assertTrue(password_verify('toor', $user->getRawOriginal('password')));
    }

    public function test_login_is_blocked_for_60_seconds_after_5_failed_attempts(): void
    {
        $this->freezeTime();
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }

        // Даже верный пароль не подходит, пока действует блокировка; выводится, через сколько секунд повторить
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertSessionHasErrors(['login' => 'Слишком много неудачных попыток. Повторите через 60 сек.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }

    public function test_successful_login_resets_failed_attempts_counter(): void
    {
        $this->admin();
        for ($i = 0; $i < 4; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect();
        $this->post('/admin/logout');

        // Счётчик сброшен: ещё 4 ошибки не блокируют вход
        for ($i = 0; $i < 4; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }

    public function test_logout_only_by_post_and_invalidates_session(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/logout')->assertStatus(405);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin/polls')->assertRedirect('/admin/login');
    }

    public function test_analyst_gets_403_on_every_modifying_route(): void
    {
        $admin = $this->admin();
        $poll = $this->poll(PollStatus::Published);
        $link = $this->link($poll);
        $response = $this->respond($link, $poll, $this->validAnswers($poll));
        [$token] = app(ApiTokenService::class)->create($admin, 'test');

        $this->actingAs($this->analyst());
        $category = $poll->category;

        $routes = [
            ['get', '/admin/categories'],
            ['get', '/admin/categories/create'],
            ['post', '/admin/categories'],
            ['put', "/admin/categories/{$category->id}"],
            ['delete', "/admin/categories/{$category->id}"],
            ['get', '/admin/polls/create'],
            ['post', '/admin/polls'],
            ['get', "/admin/polls/{$poll->id}/edit"],
            ['put', "/admin/polls/{$poll->id}"],
            ['delete', "/admin/polls/{$poll->id}"],
            ['post', "/admin/polls/{$poll->id}/copy"],
            ['post', "/admin/polls/{$poll->id}/status"],
            ['get', "/admin/polls/{$poll->id}/links"],
            ['post', "/admin/polls/{$poll->id}/links"],
            ['patch', "/admin/polls/{$poll->id}/links/{$link->id}/toggle"],
            ['delete', "/admin/polls/{$poll->id}/links/{$link->id}"],
            ['patch', "/admin/polls/{$poll->id}/responses/{$response->id}/exclude"],
            ['get', '/admin/tokens'],
            ['post', '/admin/tokens'],
            ['delete', "/admin/tokens/{$token->id}"],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url, ['title' => 'Взлом', 'name' => 'x', 'status' => 'closed'])
                ->assertForbidden();
        }

        // Ничего не изменилось
        $this->assertNotSoftDeleted($poll);
        $this->assertSame(PollStatus::Published, $poll->fresh()->status);
        $this->assertTrue($link->fresh()->is_active);
        $this->assertFalse($response->fresh()->is_excluded);
        $this->assertNull(ApiToken::find($token->id)->revoked_at);
    }

    public function test_analyst_can_view_polls_responses_stats_audit_and_export(): void
    {
        $poll = $this->poll();
        $this->actingAs($this->analyst());

        $this->get('/admin/polls')->assertOk()->assertSee($poll->title)->assertDontSee('+ Новый опрос');
        $this->get("/admin/polls/{$poll->id}")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses")->assertOk();
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses/export")->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/admin/audit')->assertOk();
    }
}
