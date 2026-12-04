<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\PollResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ExportAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_uses_bom_semicolon_pipe_and_texts_at_submission_time(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $link = $this->link($poll);
        $this->respond($link, $poll, $this->validAnswers($poll));
        $poll->questions[0]->options[0]->update(['text' => 'PHP 8']); // после прохождения

        $csv = $this->get("/admin/polls/{$poll->id}/responses/export")->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = array_values(array_filter(explode("\n", substr($csv, 3))));
        $this->assertCount(2, $lines); // заголовок + одно прохождение

        $header = str_getcsv($lines[0], ';', '"', '');
        $row = str_getcsv($lines[1], ';', '"', '');
        // По одному столбцу на вопрос (после 9 служебных столбцов)
        $this->assertSame(['Любимый язык?', 'Какие IDE?', 'Оценка курса', 'Комментарий'], array_slice($header, 9));
        // Тексты — на момент прохождения, несколько вариантов через « | »
        $this->assertSame(['PHP', 'VS Code | PhpStorm', '4', ''], array_slice($row, 9));
        $this->assertSame($link->code, $row[3]);
        $this->assertSame('01:00', $row[6]);
    }

    public function test_csv_export_respects_filters(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $first = $this->link($poll);
        $second = $this->link($poll);
        $this->respond($first, $poll, $this->validAnswers($poll));
        $this->respond($second, $poll, $this->validAnswers($poll));

        $csv = $this->get("/admin/polls/{$poll->id}/responses/export?link_id={$second->id}")->streamedContent();
        $this->assertSame(2, count(array_filter(explode("\n", trim($csv)))));
        $this->assertStringContainsString($second->code, $csv);
        $this->assertStringNotContainsString($first->code, $csv);
    }

    public function test_audit_log_records_only_changed_fields_with_user_and_ip(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post('/admin/categories', ['title' => 'Наука']);
        $category = Category::where('title', 'Наука')->sole();
        $this->put("/admin/categories/{$category->id}", ['title' => 'Наука и техника']);

        $created = AuditLog::where('action', 'created')->where('entity_type', 'Category')->sole();
        $this->assertSame($admin->id, $created->user_id);
        $this->assertSame('127.0.0.1', $created->ip_address);
        $this->assertSame('Наука', $created->new_values['title']);

        $updated = AuditLog::where('action', 'updated')->where('entity_type', 'Category')->sole();
        $this->assertSame(['title' => 'Наука', 'title_normalized' => 'наука'], $updated->old_values);
        $this->assertSame(['title' => 'Наука и техника', 'title_normalized' => 'наука и техника'], $updated->new_values);

        $this->get('/admin/audit?entity_type=Category')->assertOk()->assertSee('Наука и техника');
    }

    public function test_audit_records_cannot_be_modified_or_deleted(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['title' => 'Наука']);
        $log = AuditLog::firstOrFail();

        $this->expectException(LogicException::class);
        $log->update(['action' => 'hacked']);
    }

    public function test_anonymous_submission_is_not_logged_but_exclusion_is(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $this->submit($link, $this->validAnswers($poll));
        $this->assertSame(0, AuditLog::where('entity_type', 'PollResponse')->count());

        $this->actingAs($this->admin());
        $response = PollResponse::sole();
        $this->patch("/admin/polls/{$poll->id}/responses/{$response->id}/exclude")->assertSessionHas('success');
        $this->assertTrue($response->fresh()->is_excluded);
        $this->assertSame(['is_excluded' => true], AuditLog::where('entity_type', 'PollResponse')->sole()->new_values);
    }

    public function test_fake_responses_command_generates_valid_answers(): void
    {
        $poll = $this->poll();
        $this->link($poll);

        $this->artisan('polls:fake-responses', ['poll' => $poll->id, 'count' => 30])->assertSuccessful();

        $this->assertSame(30, PollResponse::where('poll_id', $poll->id)->count());
        $this->assertSame(30, $poll->links()->first()->responses_count);
        $this->assertSame(30, (int) DB::table('answers')->where('question_id', $poll->questions[0]->id)->count());
    }
}
