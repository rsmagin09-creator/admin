<?php

use App\Http\Controllers\Api\PollStatsController;
use Illuminate\Support\Facades\Route;

// Bearer-токен проверяется до поиска опроса: без токена всегда 401, затем 404
Route::get('polls/{poll}/stats', PollStatsController::class)
    ->middleware('api.token')
    ->name('api.polls.stats');
