<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;

class PollStatsController extends Controller
{
    /**
     * GET /api/polls/{poll}/stats. Опрос ищем вручную (не через привязку модели),
     * чтобы проверка токена (401) гарантированно шла раньше поиска (404).
     * Удалённый опрос не находится — 404.
     */
    public function __invoke(string $poll, StatsService $stats): JsonResponse
    {
        $model = ctype_digit($poll) ? Poll::query()->find((int) $poll) : null;
        if ($model === null) {
            return response()->json(['message' => 'Not Found.'], 404);
        }

        return response()->json($stats->toApi($model));
    }
}
