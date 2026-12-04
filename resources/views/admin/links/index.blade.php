@extends('layouts.admin')

@section('title', 'Короткие ссылки')

@section('content')
    <p class="small"><a href="{{ route('admin.polls.show', $poll) }}">← {{ $poll->title }}</a></p>
    <h1>Короткие ссылки</h1>
    @if ($poll->isDraft())
        <p class="locked-note">Опрос — черновик: пока он не опубликован, ссылки отвечают 404.</p>
    @endif

    <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}" class="card">
        @csrf
        <h3>Новая ссылка</h3>
        <div class="row">
            <div class="field">
                <label for="name">Название</label>
                <input type="text" id="name" name="name" maxlength="64" value="{{ old('name') }}" placeholder="Рассылка в Telegram" @class(['invalid' => $errors->has('name')])>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="max_responses">Лимит прохождений</label>
                <input type="number" id="max_responses" name="max_responses" min="1" value="{{ old('max_responses') }}" placeholder="без лимита" @class(['invalid' => $errors->has('max_responses')])>
                @error('max_responses')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="expires_at">Действует до ({{ App\Support\LocalTime::tz() }})</label>
                <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}" @class(['invalid' => $errors->has('expires_at')])>
                @error('expires_at')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field" style="flex:0 0 auto">
                <button class="btn" type="submit">Создать</button>
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Ссылка</th><th>Название</th><th>Переходов</th><th>Прохождений</th><th>Конверсия</th>
                <th>Остаток лимита</th><th>Действует до</th><th>Статус</th><th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($links as $link)
                <tr>
                    <td><a href="{{ $link->url() }}" target="_blank" rel="noopener">{{ $link->url() }}</a></td>
                    <td>{{ $link->name }}</td>
                    <td>{{ $link->visits_count }}</td>
                    <td>{{ $link->responses_count }}</td>
                    <td>{{ $link->conversion() }}</td>
                    <td>{{ $link->remaining() ?? '∞' }}</td>
                    <td class="small">{{ $link->expires_at ? App\Support\LocalTime::format($link->expires_at) : '—' }}</td>
                    <td>
                        <span @class(['badge', 'badge-ok' => $link->statusLabel() === 'активна', 'badge-warn' => $link->statusLabel() !== 'активна'])>{{ $link->statusLabel() }}</span>
                    </td>
                    <td class="actions">
                        <form method="POST" action="{{ route('admin.polls.links.toggle', [$poll, $link]) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-light btn-sm">{{ $link->is_active ? 'Деактивировать' : 'Активировать' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.polls.links.destroy', [$poll, $link]) }}" onsubmit="return confirm('Удалить ссылку без возможности восстановления? Ответы сохранятся.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Удалить</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted">Ссылок пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
