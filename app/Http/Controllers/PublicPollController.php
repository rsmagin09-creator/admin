<?php

namespace App\Http\Controllers;

use App\Exceptions\SubmissionRejectedException;
use App\Http\Requests\SaveDraftRequest;
use App\Http\Requests\SubmitPollRequest;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Services\DraftService;
use App\Services\PollAccessService;
use App\Services\SubmissionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Прохождение опроса анонимным пользователем. Проверки п. 5 (404/410/403) уже выполнил
 * middleware ResolvePollLink; здесь — «уже прошёл», форма, черновик и отправка.
 */
class PublicPollController extends Controller
{
    private const FORMS_KEY = 'poll_forms';
    private const DRAFT_COOKIE = 'poll_draft';
    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function __construct(
        private SubmissionService $submissions,
        private PollAccessService $access,
        private DraftService $drafts,
    ) {
    }

    public function show(Request $request, string $code): Response
    {
        [$link, $poll] = $this->resolved($request);

        if ($this->alreadyPassed($request, $link)) {
            return response()->view('public.already', ['poll' => $poll]);
        }

        // Переход по ссылке: повторные открытия этим браузером в течение 30 минут не считаются
        $visitCookie = 'poll_visit_' . $link->id;
        if (! $request->cookie($visitCookie)) {
            ShortLink::query()->whereKey($link->id)->increment('visits_count');
            Cookie::queue($visitCookie, '1', config('polls.visit_dedup_minutes'));
        }

        $poll->load('questions.options');

        return response()->view('public.form', [
            'poll' => $poll,
            'code' => $code,
            'formToken' => $this->issueFormToken($request, $link),
            // Функция H: восстанавливаем черновик этого браузера (если ему не больше 24 часов)
            'draft' => $this->drafts->restore($link, $this->browserKey($request)),
        ]);
    }

    /**
     * POST /{code}. Маршрут фиксирован заданием, поэтому автосохранение черновика идёт сюда же
     * с полем _draft=1. Нужный Form Request создаётся из контейнера — при этом сразу выполняется его валидация.
     */
    public function submit(Request $request, string $code): Response
    {
        if ($request->boolean('_draft')) {
            return $this->saveDraft(app(SaveDraftRequest::class));
        }

        return $this->finish(app(SubmitPollRequest::class), $code);
    }

    private function saveDraft(SaveDraftRequest $request): JsonResponse
    {
        [$link, $poll] = $this->resolved($request);

        if ($this->alreadyPassed($request, $link)) {
            return response()->json(['saved' => false, 'message' => 'Опрос уже пройден.'], 409);
        }

        $key = $this->browserKey($request) ?? $this->newBrowserKey();
        $draft = $this->drafts->save($link, $poll, $key, $request->validated('answers'));

        return response()->json(['saved' => true, 'saved_at' => $draft->updated_at->toIso8601String()]);
    }

    private function finish(SubmitPollRequest $request, string $code): Response
    {
        [$link, $poll] = $this->resolved($request);

        if ($this->alreadyPassed($request, $link)) {
            return response()->view('public.already', ['poll' => $poll]);
        }

        $token = (string) $request->validated('_form_token');
        $forms = $request->session()->get(self::FORMS_KEY, []);
        $form = $forms[$token] ?? null;

        if ($form === null || $form['link'] !== $link->id) {
            // Токен уже использован (повторная отправка) — второй записи не будет
            if (PollResponse::query()->where('form_token', $token)->exists()) {
                return redirect('/' . $code, 303);
            }

            return redirect('/' . $code)->withErrors(['form' => 'Форма устарела, заполните её ещё раз.']);
        }

        try {
            $this->submissions->submit(
                $link,
                $poll,
                $request->answers(),
                $token,
                Carbon::createFromTimestamp($form['issued_at']), // момент выдачи формы — из сессии, не от клиента
                $request->ip(),
                $request->userAgent(),
            );
        } catch (SubmissionRejectedException $e) {
            return $this->access->message(403, $e->getMessage());
        } catch (UniqueConstraintViolationException) {
            // Одновременная повторная отправка той же формы — первая уже сохранена
        }

        unset($forms[$token]);
        $request->session()->put(self::FORMS_KEY, $forms);
        $request->session()->flash('poll_thanks', $code);

        // Опрос завершён — черновик больше не нужен
        $this->drafts->forget($link, $this->browserKey($request));

        // Подписанная/зашифрованная cookie (EncryptCookies): этот браузер прошёл опрос по этой ссылке
        Cookie::queue('poll_done_' . $link->id, '1', self::COOKIE_MINUTES);

        // Post/Redirect/Get: обновление страницы не отправит форму повторно
        return redirect('/' . $code, 303);
    }

    /** @return array{0: ShortLink, 1: Poll} */
    private function resolved(Request $request): array
    {
        return [$request->attributes->get('shortLink'), $request->attributes->get('poll')];
    }

    private function alreadyPassed(Request $request, ShortLink $link): bool
    {
        return $request->cookie('poll_done_' . $link->id) === '1';
    }

    /** Ключ браузера для черновиков — случайная строка в зашифрованной cookie */
    private function browserKey(Request $request): ?string
    {
        $key = $request->cookie(self::DRAFT_COOKIE);

        return is_string($key) && strlen($key) === 40 ? $key : null;
    }

    private function newBrowserKey(): string
    {
        $key = Str::random(40);
        Cookie::queue(self::DRAFT_COOKIE, $key, self::COOKIE_MINUTES);

        return $key;
    }

    /**
     * Одноразовый токен формы. Время выдачи хранится на сервере (в сессии).
     * После ошибки валидации используется тот же токен — длительность считается от первой выдачи.
     */
    private function issueFormToken(Request $request, ShortLink $link): string
    {
        $forms = $request->session()->get(self::FORMS_KEY, []);
        $old = $request->old('_form_token');

        if (is_string($old) && isset($forms[$old]) && $forms[$old]['link'] === $link->id) {
            return $old;
        }

        $token = Str::random(40);
        $forms[$token] = ['link' => $link->id, 'issued_at' => now()->getTimestamp()];
        $request->session()->put(self::FORMS_KEY, array_slice($forms, -20, null, true));

        return $token;
    }
}
