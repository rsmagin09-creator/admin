<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePollStatusRequest;
use App\Http\Requests\PollIndexRequest;
use App\Http\Requests\StorePollRequest;
use App\Http\Requests\UpdatePollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollCopyService;
use App\Services\PollEditGuard;
use App\Services\PollSaver;
use App\Services\PollStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(
        private PollSaver $saver,
        private PollEditGuard $guard,
        private PollStatusService $statuses,
        private PollCopyService $copier,
    ) {
    }

    public function index(PollIndexRequest $request): View
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'created_at';
        $dir = $filters['dir'] ?? 'desc';

        $polls = Poll::query()
            ->with('category')          // без N+1
            ->withCount('responses')     // количество ответов — подзапросом
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%' . addcslashes($v, '%_\\') . '%'))
            ->orderBy($sort, $dir)
            ->orderBy('id', $dir)
            ->paginate(10)
            ->withQueryString();         // фильтры сохраняются при переходе по страницам

        return view('admin.polls.index', [
            'polls' => $polls,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function trashed(): View
    {
        $polls = Poll::onlyTrashed()
            ->with('category')
            ->withCount('responses')
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('admin.polls.trashed', compact('polls'));
    }

    public function create(): View
    {
        return $this->form(new Poll(), PollEditGuard::FULL);
    }

    public function store(StorePollRequest $request): RedirectResponse
    {
        $poll = $this->saver->create($request->validated());

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос создан (черновик).');
    }

    public function show(Poll $poll): View
    {
        $poll->load(['category', 'questions.options'])->loadCount(['responses', 'links']);

        return view('admin.polls.show', [
            'poll' => $poll,
            'targets' => $this->statuses->allowedTargets($poll),
            'mode' => $this->guard->mode($poll),
        ]);
    }

    public function edit(Poll $poll): View
    {
        return $this->form($poll->load('questions.options'), $this->guard->mode($poll));
    }

    public function update(UpdatePollRequest $request, Poll $poll): RedirectResponse
    {
        $this->saver->update($poll, $request->validated(), $this->guard->mode($poll));

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $poll->delete(); // мягкое удаление

        return redirect()->route('admin.polls.index')->with('success', 'Опрос удалён.');
    }

    public function copy(Poll $poll): RedirectResponse
    {
        $copy = $this->copier->copy($poll);

        return redirect()->route('admin.polls.show', $copy)->with('success', 'Создана копия: «' . $copy->title . '».');
    }

    public function changeStatus(ChangePollStatusRequest $request, Poll $poll): RedirectResponse
    {
        try {
            $this->statuses->transition($poll, $request->target());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Статус изменён: ' . $poll->status->label() . '.');
    }

    private function form(Poll $poll, string $mode): View
    {
        $questions = $poll->exists
            ? $poll->questions->map(fn ($q) => [
                'id' => $q->id,
                'type' => $q->type->value,
                'text' => $q->text,
                'required' => $q->required,
                'min_choices' => $q->min_choices,
                'max_choices' => $q->max_choices,
                'scale_max' => $q->scale_max,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
            ])->all()
            : [];

        return view('admin.polls.form', [
            'poll' => $poll,
            'mode' => $mode,
            // После ошибки валидации восстанавливаем всё, что ввёл пользователь, включая динамические вопросы
            'questions' => old('questions', $questions),
            'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }
}
