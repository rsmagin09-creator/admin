<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Заменяет стандартный ExampleTest Laravel: главная страница ведёт в админ-панель */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_admin_panel(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }
}
