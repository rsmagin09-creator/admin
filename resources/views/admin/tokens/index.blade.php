@extends('layouts.admin')

@section('title', 'API-токены')

@section('content')
    <h1>API-токены</h1>
    <p class="muted">Для запроса <code>GET /api/polls/{id}/stats</code> с заголовком <code>Authorization: Bearer &lt;токен&gt;</code>. Не более 60 запросов в минуту на токен.</p>

    <form method="POST" action="{{ route('admin.tokens.store') }}" class="card row">
        @csrf
        <div>
            <label for="name">Название</label>
            <input type="text" id="name" name="name" maxlength="64" value="{{ old('name') }}" placeholder="Интеграция с BI">
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div style="flex:0 0 auto"><button class="btn">Создать токен</button></div>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Название</th><th>Создал</th><th>Создан</th><th>Последнее использование</th><th>Статус</th><th></th></tr></thead>
            <tbody>
            @forelse ($tokens as $token)
                <tr>
                    <td>{{ $token->name }}</td>
                    <td>{{ $token->user->login }}</td>
                    <td class="small">{{ App\Support\LocalTime::format($token->created_at) }}</td>
                    <td class="small">{{ $token->last_used_at ? App\Support\LocalTime::format($token->last_used_at) : '—' }}</td>
                    <td>
                        @if ($token->isRevoked())
                            <span class="badge badge-closed">отозван</span>
                        @else
                            <span class="badge badge-ok">активен</span>
                        @endif
                    </td>
                    <td>
                        @unless ($token->isRevoked())
                            <form method="POST" action="{{ route('admin.tokens.destroy', $token) }}" onsubmit="return confirm('Отозвать токен?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm">Отозвать</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Токенов нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
