<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\LocalTime;
use App\Support\ResponseFilters;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV: UTF-8 с BOM, разделитель «;», одна строка — одно прохождение, столбец на каждый вопрос.
 * Поток + порции по 500 записей (chunkById): в памяти одновременно только одна порция,
 * поэтому 50 000 прохождений укладываются в memory_limit = 128M.
 */
class ResponseExportService
{
    private const CHUNK = 500;

    public function export(Poll $poll, ResponseFilters $filters): StreamedResponse
    {
        $questions = $poll->questions()->get(['id', 'text', 'position']);
        $filename = 'poll-' . $poll->id . '-responses-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($poll, $filters, $questions) {
            DB::connection()->disableQueryLog();
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM — чтобы Excel понял UTF-8

            $header = ['ID', 'Дата и время (' . LocalTime::tz() . ')', 'Ссылка', 'Код', 'IP', 'User-Agent', 'Длительность', 'Подозрительное', 'Исключено'];
            foreach ($questions as $question) {
                $header[] = $question->text;
            }
            $this->put($out, $header);

            $query = $poll->responses()->with(['shortLink', 'answers.answerOptions']);
            $filters->apply($query->getQuery());

            $query->chunkById(self::CHUNK, function ($chunk) use ($out, $questions) {
                foreach ($chunk as $response) {
                    $answers = $response->answers->keyBy('question_id');
                    $row = [
                        $response->id,
                        LocalTime::format($response->submitted_at, 'd.m.Y H:i:s'),
                        $response->shortLink?->name . ($response->shortLink?->trashed() ? ' (удалена)' : ''),
                        $response->shortLink?->code,
                        $response->ip_address,
                        $response->user_agent,
                        LocalTime::duration($response->duration_seconds),
                        $response->is_suspicious ? 'да' : 'нет',
                        $response->is_excluded ? 'да' : 'нет',
                    ];
                    foreach ($questions as $question) {
                        // Текст варианта — на момент прохождения; несколько вариантов через « | »
                        $row[] = $answers->get($question->id)?->display() ?? '';
                    }
                    $this->put($out, $row);
                }
                flush();
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function put($out, array $row): void
    {
        // Защита от CSV-инъекций: значения, начинающиеся с = + - @, Excel воспринимает как формулу
        $row = array_map(function ($value) {
            $value = (string) $value;

            return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
        }, $row);

        fputcsv($out, $row, ';', '"', '');
    }
}
