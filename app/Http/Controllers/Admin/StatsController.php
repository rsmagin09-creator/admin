<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResponseFilterRequest;
use App\Models\Poll;
use App\Services\StatsService;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function show(ResponseFilterRequest $request, Poll $poll, StatsService $stats): View
    {
        $filters = $request->filters();

        return view('admin.stats.show', [
            'poll' => $poll,
            'stats' => $stats->forPoll($poll, $filters),
            'links' => $poll->links()->withTrashed()->orderBy('name')->get(['id', 'name', 'code', 'deleted_at']),
            'filters' => $filters,
        ]);
    }
}
