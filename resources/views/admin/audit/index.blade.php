@extends('layouts.admin')

@section('title', 'Журнал действий')

@section('content')
    <h1>Журнал действий</h1>

    <form method="GET" class="card row">
        <div>
            <label for="user_id">Пользователь</label>
            <select id="user_id" name="user_id">
                <option value="">Все</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->login }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="entity_type">Сущность</label>
            <select id="entity_type" name="entity_type">
                <option value="">Все</option>
                @foreach ($entityTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['entity_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="date_from">С ({{ App\Support\LocalTime::tz() }})</label>
            <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div>
            <label for="date_to">По</label>
            <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="actions" style="flex:0 0 auto">
            <button class="btn">Применить</button>
            <a class="btn btn-light" href="{{ route('admin.audit.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Дата</th><th>Пользователь</th><th>IP</th><th>Действие</th><th>Сущность</th><th>Было</th><th>Стало</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small">{{ App\Support\LocalTime::format($log->created_at, 'd.m.Y H:i:s') }}</td>
                    <td>{{ $log->user->login }}</td>
                    <td class="small">{{ $log->ip_address ?? '—' }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                    <td><pre class="json">{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '' }}</pre></td>
                    <td><pre class="json">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '' }}</pre></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Записей нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
@endsection
