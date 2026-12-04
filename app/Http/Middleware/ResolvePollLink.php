<?php

namespace App\Http\Middleware;

use App\Services\PollAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Находит ссылку по коду и выполняет проверки п. 5 до валидации формы,
 * чтобы, например, удалённый опрос давал 410, а не ошибку валидации.
 */
class ResolvePollLink
{
    public function __construct(private PollAccessService $access)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->route('code');

        // Сразу после успешной отправки (Post/Redirect/Get) показываем «Спасибо»,
        // даже если лимит ссылки только что исчерпан этим прохождением.
        if ($request->isMethod('GET') && $request->session()->get('poll_thanks') === $code) {
            return response()->view('public.thanks');
        }

        $link = $this->access->findLink($code);
        $poll = $link ? $this->access->findPoll($link) : null;

        if ($denied = $this->access->deny($link, $poll)) {
            return $denied;
        }

        $request->attributes->set('shortLink', $link);
        $request->attributes->set('poll', $poll);

        return $next($request);
    }
}
