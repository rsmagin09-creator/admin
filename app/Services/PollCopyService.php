<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Poll;
use Illuminate\Support\Facades\DB;

/**
 * Копия опроса: новый черновик «<заголовок> (копия)», затем «(копия 2)», «(копия 3)»...
 * Копируются вопросы и варианты; ссылки и ответы — нет.
 */
class PollCopyService
{
    public function copy(Poll $source): Poll
    {
        return DB::transaction(function () use ($source) {
            $source->load('questions.options');

            $copy = $source->replicate(['status', 'deleted_at']);
            $copy->title = $this->copyTitle($source->title);
            $copy->status = PollStatus::Draft;
            $copy->save();

            foreach ($source->questions as $question) {
                $newQuestion = $copy->questions()->create($question->only([
                    'type', 'text', 'required', 'position', 'min_choices', 'max_choices', 'scale_max',
                ]));
                foreach ($question->options as $option) {
                    $newQuestion->options()->create($option->only(['text', 'position']));
                }
            }

            return $copy;
        });
    }

    public function copyTitle(string $title): string
    {
        for ($n = 1; ; $n++) {
            $suffix = $n === 1 ? ' (копия)' : " (копия $n)";
            // Заголовок ограничен 255 символами — при необходимости укорачиваем основу
            $candidate = mb_substr($title, 0, 255 - mb_strlen($suffix)) . $suffix;
            if (! Poll::withTrashed()->where('title', $candidate)->exists()) {
                return $candidate;
            }
        }
    }
}
