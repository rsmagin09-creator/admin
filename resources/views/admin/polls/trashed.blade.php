@extends('layouts.admin')

@section('title', 'Удалённые опросы')

@section('content')
    <h1>Удалённые опросы</h1>
    <p class="muted">Восстановление невозможно. Ответы и статистика доступны только для просмотра; короткие ссылки отвечают «Опрос больше не доступен».</p>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Заголовок</th><th>Категория</th><th>Удалён</th><th>Ответов</th><th></th></tr></thead>
            <tbody>
            @forelse ($polls as $poll)
                <tr>
                    <td>{{ $poll->title }}</td>
                    <td>{{ $poll->category->title }}</td>
                    <td class="small">{{ App\Support\LocalTime::format($poll->deleted_at) }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="{{ route('admin.polls.responses.index', $poll) }}">Ответы</a>
                        <a class="btn btn-light btn-sm" href="{{ route('admin.polls.stats', $poll) }}">Статистика</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Удалённых опросов нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $polls->links() }}
@endsection
