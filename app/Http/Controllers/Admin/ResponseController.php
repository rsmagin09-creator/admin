<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResponseFilterRequest;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\ResponseExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseController extends Controller
{
    public function index(ResponseFilterRequest $request, Poll $poll): View
    {
        $filters = $request->filters();

        $query = $poll->responses()
            ->with(['shortLink', 'answers.answerOptions']) // всё одной пачкой запросов, без N+1
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
        $filters->apply($query->getQuery());

        return view('admin.responses.index', [
            'poll' => $poll,
            'responses' => $query->paginate(20)->withQueryString(),
            'links' => $poll->links()->withTrashed()->orderBy('name')->get(['id', 'name', 'code', 'deleted_at']),
            'filters' => $filters,
        ]);
    }

    public function export(ResponseFilterRequest $request, Poll $poll, ResponseExportService $exporter): StreamedResponse
    {
        return $exporter->export($poll, $request->filters());
    }

    public function toggleExcluded(Poll $poll, PollResponse $response): RedirectResponse
    {
        $response->is_excluded = ! $response->is_excluded;
        $response->save();

        return back()->with('success', $response->is_excluded
            ? 'Прохождение исключено из статистики.'
            : 'Прохождение снова учитывается в статистике.');
    }
}
