<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiTokenRequest;
use App\Models\ApiToken;
use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function __construct(private ApiTokenService $tokens)
    {
    }

    public function index(): View
    {
        $tokens = ApiToken::query()->with('user')->latest('id')->get();

        return view('admin.tokens.index', compact('tokens'));
    }

    public function store(ApiTokenRequest $request): RedirectResponse
    {
        [, $plain] = $this->tokens->create($request->user(), $request->validated('name'));

        // Открытый токен показывается один раз — только во flash-сообщении
        return redirect()->route('admin.tokens.index')
            ->with('success', 'Токен создан. Скопируйте его сейчас — больше он показан не будет.')
            ->with('plain_token', $plain);
    }

    public function destroy(ApiToken $token): RedirectResponse
    {
        $this->tokens->revoke($token);

        return back()->with('success', 'Токен отозван.');
    }
}
