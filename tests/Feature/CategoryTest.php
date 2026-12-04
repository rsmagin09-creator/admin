<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_title_is_unique_ignoring_case_and_surrounding_spaces(): void
    {
        $this->actingAs($this->admin());
        $this->category('Спорт');

        $this->post('/admin/categories', ['title' => '  спорт  '])->assertSessionHasErrors('title');
        $this->post('/admin/categories', ['title' => 'Сп'])->assertSessionHasErrors('title'); // min 3

        $this->post('/admin/categories', ['title' => '  Музыка '])->assertRedirect('/admin/categories')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('categories', ['title' => 'Музыка', 'title_normalized' => 'музыка']);
        $this->assertSame(2, Category::count());
    }

    public function test_category_with_polls_including_deleted_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category('Питание');
        $poll = $this->poll(PollStatus::Draft, ['category_id' => $category->id]);
        $poll->delete(); // мягко удалённый опрос тоже блокирует удаление

        $this->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error', 'Нельзя удалить категорию: в ней 1 опрос (включая удалённые).');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_foreign_key_restricts_category_deletion_at_database_level(): void
    {
        $category = $this->category('Питание');
        $this->poll(PollStatus::Draft, ['category_id' => $category->id]);

        $this->expectException(QueryException::class);
        $category->delete(); // в обход контроллера — сработает ON DELETE RESTRICT
    }

    public function test_empty_category_is_deleted_and_list_counts_only_not_deleted_polls(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category('Культура');
        $this->poll(PollStatus::Draft, ['category_id' => $category->id]);
        $this->poll(PollStatus::Draft, ['category_id' => $category->id])->delete();
        $empty = $this->category('Пустая');

        $this->get('/admin/categories')->assertOk()->assertViewHas('categories', function ($categories) use ($category) {
            return $categories->firstWhere('id', $category->id)->polls_count === 1;
        });

        $this->delete("/admin/categories/{$empty->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }
}
