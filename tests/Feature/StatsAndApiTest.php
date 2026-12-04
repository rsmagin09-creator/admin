<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Services\ApiTokenService;
use App\Services\PollSaver;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatsAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_largest_remainder_three_options_with_one_answer_each_give_34_33_33(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $single = $poll->questions[0];
        foreach ($single->options as $option) {
            $this->respond($link, $poll, $this->autoAnswers($poll, [$single->id => $option->id]));
        }

        $stats = app(StatsService::class)->forPoll($poll);
        $percents = array_column($stats['questions'][0]['options'], 'percent');

        $this->assertSame([34, 33, 33], $percents);
        $this->assertSame(100, array_sum($percents));
    }

    public function test_stats_exclude_excluded_responses_and_compute_scale_and_multiple(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [, $multiple, $scale, $text] = $poll->questions;

        $this->respond($link, $poll, $this->autoAnswers($poll, [$scale->id => 2, $multiple->id => [$multiple->options[0]->id, $multiple->options[1]->id]]));
        $this->respond($link, $poll, $this->autoAnswers($poll, [$scale->id => 5]));
        $this->respond($link, $poll, $this->autoAnswers($poll, [$scale->id => 4]));
        $excluded = $this->respond($link, $poll, $this->autoAnswers($poll, [$scale->id => 1]));
        $excluded->forceFill(['is_excluded' => true])->save();

        $stats = app(StatsService::class)->forPoll($poll);
        $this->assertSame(3, $stats['responses_count']);

        $scaleStats = $stats['questions'][2];
        $this->assertSame(3.67, $scaleStats['average']);
        $this->assertSame(4, $scaleStats['median']);
        $this->assertSame(['1' => 0, '2' => 1, '3' => 0, '4' => 1, '5' => 1], $scaleStats['distribution']);

        // multiple: процент от ответивших, сумма может быть > 100
        $this->assertSame([100, 33, 0, 0], array_column($stats['questions'][1]['options'], 'percent'));

        $this->assertSame(3, $stats['questions'][3]['answered']);
        $this->assertSame(0, $stats['questions'][3]['skipped']);
        $this->assertCount(3, $stats['questions'][3]['latest']);
    }

    public function test_number_of_stats_queries_does_not_depend_on_questions_and_answers(): void
    {
        $small = $this->poll();
        $this->respond($this->link($small), $small, $this->autoAnswers($small));

        $questions = [];
        for ($i = 1; $i <= 20; $i++) {
            $questions[] = match ($i % 4) {
                0 => ['type' => 'single', 'text' => "Вопрос $i", 'options' => [['text' => 'A'], ['text' => 'B'], ['text' => 'C']]],
                1 => ['type' => 'multiple', 'text' => "Вопрос $i", 'min_choices' => 1, 'max_choices' => 2, 'options' => [['text' => 'A'], ['text' => 'B']]],
                2 => ['type' => 'scale', 'text' => "Вопрос $i", 'scale_max' => 10],
                3 => ['type' => 'text', 'text' => "Вопрос $i", 'required' => false],
            };
        }
        $big = app(PollSaver::class)->create(['title' => 'Большой', 'description' => 'd', 'category_id' => $small->category_id, 'questions' => $questions]);
        $big->forceFill(['status' => 'published'])->save();
        $big->load('questions.options');
        $bigLink = $this->link($big);
        for ($i = 0; $i < 15; $i++) {
            $this->respond($bigLink, $big, $this->autoAnswers($big));
        }

        $count = function (Poll $poll) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(StatsService::class)->forPoll($poll);
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $this->assertSame($count($small->fresh()), $count($big->fresh()));
    }

    public function test_api_returns_401_without_token_or_with_revoked_token(): void
    {
        $poll = $this->poll();
        $this->getJson("/api/polls/{$poll->id}/stats")->assertUnauthorized();
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

        $service = app(ApiTokenService::class);
        [$token, $plain] = $service->create($this->admin(), 'test');
        $service->revoke($token);
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => "Bearer $plain"])->assertUnauthorized();

        // 401 раньше 404
        $this->getJson('/api/polls/999999/stats')->assertUnauthorized();
    }

    public function test_api_json_structure_matches_specification(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $this->respond($link, $poll, $this->autoAnswers($poll));
        [$token, $plain] = app(ApiTokenService::class)->create($this->admin(), 'test');
        $this->assertSame(hash('sha256', $plain), $token->token_hash); // в БД только хеш

        $response = $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => "Bearer $plain"])
            ->assertOk()
            ->assertJsonStructure([
                'poll' => ['id', 'title', 'status', 'responses_count'],
                'questions' => ['*' => ['id', 'type', 'text', 'answered']],
            ])
            ->assertJsonPath('poll.id', $poll->id)
            ->assertJsonPath('poll.status', 'published')
            ->assertJsonPath('poll.responses_count', 1)
            ->assertJsonPath('questions.0.type', 'single')
            ->assertJsonPath('questions.0.answered', 1)
            ->assertJsonPath('questions.0.options.0.count', 1)
            ->assertJsonPath('questions.0.options.0.percent', 100)
            ->assertJsonPath('questions.2.type', 'scale')
            ->assertJsonPath('questions.2.median', 3)
            ->assertJsonPath('questions.2.distribution.3', 1);

        $json = $response->json();
        $this->assertIsInt($json['questions'][0]['options'][0]['id']);
        $this->assertIsString($json['questions'][0]['options'][0]['text']);
        $this->assertIsNumeric($json['questions'][2]['average']);
        $this->assertArrayHasKey('distribution', $json['questions'][2]);
        $this->assertStringContainsString('"distribution":{"1":0', $response->getContent()); // объект, а не массив
    }

    public function test_api_returns_404_for_missing_or_deleted_poll(): void
    {
        [, $plain] = app(ApiTokenService::class)->create($this->admin(), 'test');
        $poll = $this->poll();
        $poll->delete();

        $this->getJson('/api/polls/999999/stats', ['Authorization' => "Bearer $plain"])->assertNotFound();
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => "Bearer $plain"])->assertNotFound();
    }

    public function test_api_allows_60_requests_per_minute_per_token(): void
    {
        $poll = $this->poll();
        [, $plain] = app(ApiTokenService::class)->create($this->admin(), 'test');

        for ($i = 0; $i < 60; $i++) {
            $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => "Bearer $plain"])->assertOk();
        }
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => "Bearer $plain"])->assertStatus(429);
    }
}
