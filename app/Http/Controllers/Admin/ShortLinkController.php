<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ShortLinkController extends Controller
{
    public function __construct(private ShortLinkService $links)
    {
    }

    public function index(Poll $poll): View
    {
        // Счётчики переходов и прохождений хранятся в самой ссылке — без N+1 и без подзапросов
        $links = $poll->links()->latest('id')->get();

        return view('admin.links.index', compact('poll', 'links'));
    }

    public function store(ShortLinkRequest $request, Poll $poll): RedirectResponse
    {
        try {
            $link = $this->links->create($poll, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Flash-сообщение живёт один запрос — после обновления страницы исчезает
        return redirect()->route('admin.polls.links.index', $poll)
            ->with('success', 'Ссылка создана: ')
            ->with('created_link', $link->url());
    }

    public function toggle(Poll $poll, ShortLink $link): RedirectResponse
    {
        $this->links->toggle($link);

        return back()->with('success', $link->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(Poll $poll, ShortLink $link): RedirectResponse
    {
        // Soft delete: код навсегда остаётся занятым, ответы по ссылке сохраняются, по коду — 410
        $link->delete();

        return back()->with('success', 'Ссылка удалена.');
    }
}
