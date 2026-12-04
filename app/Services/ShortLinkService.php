<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\LocalTime;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;

class ShortLinkService
{
    /**
     * Код по варианту 8: 8 символов Crockford Base32 (0-9 и A-Z без I, L, O, U).
     * random_int() — криптографически стойкий генератор (CSPRNG).
     */
    public function generateCode(): string
    {
        $alphabet = config('polls.code_alphabet');
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < config('polls.code_length'); $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * Уникальность гарантирует уникальный индекс short_links.code (удалённые ссылки остаются в таблице,
     * поэтому их коды тоже заняты). При коллизии пробуем снова, не более 5 раз.
     *
     * @throws RuntimeException
     */
    public function create(Poll $poll, array $data): ShortLink
    {
        $attempts = config('polls.code_attempts');

        for ($i = 1; $i <= $attempts; $i++) {
            $link = new ShortLink([
                'name' => trim($data['name']),
                'max_responses' => $data['max_responses'] ?? null,
                'expires_at' => LocalTime::parseToUtc($data['expires_at'] ?? null),
                'is_active' => true,
            ]);
            $link->poll_id = $poll->id;
            $link->code = $this->generateCode();

            try {
                $link->save();

                return $link;
            } catch (UniqueConstraintViolationException) {
                continue; // такой код уже существует — генерируем заново
            }
        }

        throw new RuntimeException('Не удалось сгенерировать уникальный код ссылки, попробуйте ещё раз.');
    }

    public function toggle(ShortLink $link): void
    {
        $link->is_active = ! $link->is_active;
        $link->save();
    }
}
