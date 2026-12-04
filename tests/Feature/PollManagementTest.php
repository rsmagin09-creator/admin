<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Option;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use RefreshDatabase;

    private function newPollData(int $categoryId): array
    {
        return [
            'title' => 'Новый опрос',
            'description' => 'Описание опроса',
            'category_id' => $categoryId,
            'questions' => [
                ['type' => 'single', 'text' => 'Вопрос один', 'required' => '1', 'options' => [['text' => 'Да'], ['text' => 'Нет']]],
                ['type' => 'scale', 'text' => 'Вопрос два', 'required' => '0', 'scale_max' => '10'],
            ],
        ];
    }

    public function test_admin_creates_poll_as_draft_with_questions_and_options(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        $data = $this->newPollData($category->id);
        $data['status'] = 'published'; // попытка подменить статус игнорируется (mass assignment)

        $this->post('/admin/polls', $data)->assertRedirect()->assertSessionHas('success');

        $poll = Poll::with('questions.options')->firstOrFail();
        $this->assertSame(PollStatus::Draft, $poll->status);
        $this->assertCount(2, $poll->questions);
        $this->assertSame(['Да', 'Нет'], $poll->questions[0]->options->pluck('text')->all());
        $this->assertFalse($poll->questions[1]->required);
        $this->assertSame(10, $poll->questions[1]->scale_max);
    }

    public function test_poll_creation_is_rolled_back_entirely_on_error_at_any_step(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        // Имитируем сбой на последнем шаге — при сохранении варианта ответа
        Option::creating(function (Option $option) {
            if ($option->text === 'Нет') {
                throw new RuntimeException('Сбой БД');
            }
        });

        $this->post('/admin/polls', $this->newPollData($category->id))->assertStatus(500);

        $this->assertSame(0, Poll::withTrashed()->count());
        $this->assertSame(0, Question::count());
        $this->assertSame(0, Option::count());
    }

    public function test_validation_errors_are_attached_to_specific_question_and_input_is_kept(): void
    {
        $this->actingAs($this->admin());
        $data = $this->newPollData($this->category()->id);
        $data['questions'][0]['options'] = [['text' => 'Да'], ['text' => 'да']];        // дубль без учёта регистра
        $data['questions'][2] = ['type' => 'multiple', 'text' => 'Третий', 'min_choices' => 3, 'max_choices' => 2,
            'options' => [['text' => 'A'], ['text' => 'B']]];

        $this->from('/admin/polls/create')->post('/admin/polls', $data)
            ->assertRedirect('/admin/polls/create')
            ->assertSessionHasErrors(['questions.0.options.1.text', 'questions.2.max_choices'])
            ->assertSessionHasInput('questions.2.text', 'Третий');

        $this->assertSame(0, Poll::count());
    }

    public function test_cannot_add_question_to_published_poll_by_direct_request(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Published);
        $payload = $this->pollPayload($poll);
        $payload['questions'][] = ['type' => 'text', 'text' => 'Лишний вопрос', 'required' => '0'];

        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasErrors('questions');
        $this->assertSame(4, $poll->questions()->count());
    }

    public function test_published_poll_type_and_params_cannot_be_changed_but_texts_and_order_can(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Published);

        $payload = $this->pollPayload($poll);
        $payload['questions'][1]['max_choices'] = 3; // параметр типа
        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasErrors('questions.1.type');

        $payload = $this->pollPayload($poll);
        $payload['questions'][0]['text'] = 'Новый текст';
        $payload['questions'] = array_reverse($payload['questions']); // порядок можно менять, пока нет ответов
        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasNoErrors()->assertRedirect();

        $poll->refresh()->load('questions');
        $this->assertSame('Комментарий', $poll->questions[0]->text);
        $this->assertSame('Новый текст', $poll->questions[3]->text);
        $this->assertSame(2, $poll->questions[2]->max_choices);
    }

    public function test_after_responses_category_and_order_are_locked(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Published);
        $this->respond($this->link($poll), $poll, $this->validAnswers($poll));

        $payload = $this->pollPayload($poll);
        $payload['category_id'] = $this->category('Другая')->id;
        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasErrors('category_id');

        $payload = $this->pollPayload($poll);
        $payload['questions'] = array_reverse($payload['questions']);
        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasErrors('questions');
    }

    public function test_status_transitions(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Draft);

        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed'])->assertSessionHas('error');
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertSessionHas('success');
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'draft'])->assertSessionHas('error', 'Вернуть опрос в черновик нельзя.');
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed'])->assertSessionHas('success');
        $this->assertSame(PollStatus::Closed, $poll->fresh()->status);

        // Закрытый с наступившей датой окончания снова опубликовать нельзя
        $poll->forceFill(['ends_at' => now()->subDay()])->save();
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])
            ->assertSessionHas('error', 'Нельзя опубликовать: дата окончания уже наступила.');
        $this->assertSame(PollStatus::Closed, $poll->fresh()->status);

        // Опрос без вопросов опубликовать нельзя
        $empty = $this->poll(PollStatus::Draft);
        $empty->questions()->delete();
        $this->post("/admin/polls/{$empty->id}/status", ['status' => 'published'])->assertSessionHas('error');
        $this->assertSame(PollStatus::Draft, $empty->fresh()->status);
    }

    public function test_copy_creates_draft_with_numbered_titles_without_links_and_responses(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll(PollStatus::Published);
        $this->respond($this->link($poll), $poll, $this->validAnswers($poll));

        $this->post("/admin/polls/{$poll->id}/copy")->assertSessionHas('success');
        $this->post("/admin/polls/{$poll->id}/copy");
        $this->post("/admin/polls/{$poll->id}/copy");

        $titles = Poll::where('id', '!=', $poll->id)->orderBy('id')->pluck('title')->all();
        $this->assertSame(['Тестовый опрос (копия)', 'Тестовый опрос (копия 2)', 'Тестовый опрос (копия 3)'], $titles);

        $copy = Poll::where('title', 'Тестовый опрос (копия)')->with('questions.options')->first();
        $this->assertSame(PollStatus::Draft, $copy->status);
        $this->assertCount(4, $copy->questions);
        $this->assertSame(['PHP', 'Python', 'Go'], $copy->questions[0]->options->pluck('text')->all());
        $this->assertSame(0, $copy->links()->count());
        $this->assertSame(0, $copy->responses()->count());
    }

    public function test_poll_list_filters_are_kept_in_url_and_pagination(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category('Фильтр');
        for ($i = 1; $i <= 12; $i++) {
            $this->poll(PollStatus::Published, ['category_id' => $category->id, 'title' => "Опрос $i"]);
        }
        $this->poll(PollStatus::Draft, ['category_id' => $category->id, 'title' => 'Черновик']);

        $this->get("/admin/polls?status=published&category_id={$category->id}&sort=created_at&dir=asc")
            ->assertOk()
            ->assertViewHas('polls', function ($polls) use ($category) {
                return $polls->total() === 12
                    && $polls->count() === 10
                    && str_contains($polls->url(2), 'status=published')
                    && str_contains($polls->url(2), 'category_id=' . $category->id);
            })
            ->assertDontSee('Черновик</a>', false);
    }

    public function test_poll_is_soft_deleted_and_visible_on_trashed_page(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();

        $this->delete("/admin/polls/{$poll->id}")->assertSessionHas('success');
        $this->assertSoftDeleted($poll);
        $this->get('/admin/polls/trashed')->assertOk()->assertSee($poll->title);
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get("/admin/polls/{$poll->id}/edit")->assertNotFound();
    }
}
