<?php

namespace Tests\Unit;

use App\Support\Percent;
use App\Support\Plural;
use PHPUnit\Framework\TestCase;

class PluralAndPercentTest extends TestCase
{
    public function test_word_answer_is_declined_after_number(): void
    {
        $this->assertSame('1 ответ', Plural::answers(1));
        $this->assertSame('3 ответа', Plural::answers(3));
        $this->assertSame('5 ответов', Plural::answers(5));
        $this->assertSame('11 ответов', Plural::answers(11));
        $this->assertSame('21 ответ', Plural::answers(21));
        $this->assertSame('111 ответов', Plural::answers(111));
        $this->assertSame('0 ответов', Plural::answers(0));
    }

    public function test_largest_remainder_matches_example_from_task(): void
    {
        // Пример из задания: 10 / 20 / 5 / 3 из 38 → 26 / 53 / 13 / 8
        $this->assertSame([1 => 26, 2 => 53, 3 => 13, 4 => 8], Percent::largestRemainder([1 => 10, 2 => 20, 3 => 5, 4 => 3]));
        // Равные остатки — преимущество у меньшего порядкового номера
        $this->assertSame([7 => 34, 8 => 33, 9 => 33], Percent::largestRemainder([7 => 1, 8 => 1, 9 => 1]));
        $this->assertSame([1 => 0, 2 => 0], Percent::largestRemainder([1 => 0, 2 => 0]));
    }
}
