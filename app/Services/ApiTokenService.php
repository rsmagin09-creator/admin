<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Str;

class ApiTokenService
{
    /**
     * Создаёт токен и возвращает его в открытом виде — показать один раз.
     * В БД сохраняется только sha256-хеш.
     *
     * @return array{0: ApiToken, 1: string}
     */
    public function create(User $owner, string $name): array
    {
        $plain = Str::random(48);

        $token = new ApiToken(['name' => trim($name)]);
        $token->user_id = $owner->id;
        $token->token_hash = ApiToken::hashToken($plain);
        $token->save();

        return [$token, $plain];
    }

    public function revoke(ApiToken $token): void
    {
        if (! $token->isRevoked()) {
            $token->revoked_at = now();
            $token->save();
        }
    }

    public function findActive(string $plain): ?ApiToken
    {
        return ApiToken::query()
            ->where('token_hash', ApiToken::hashToken($plain))
            ->whereNull('revoked_at')
            ->first();
    }
}
