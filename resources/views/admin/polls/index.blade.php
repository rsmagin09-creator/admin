@extends('layouts.admin')

@section('title', 'Опросы')

@php
    // Ссылка сортировки с сохранением остальных фильтров
    $sortUrl = function (string $column) use ($filters) {
        $current = $filters['sort'] ?? 'created_at';
        $dir = ($current === $column && ($filters['dir'] ?? 'desc') === 'desc') ? 'asc' : 'desc';
        return route('admin.polls.index', array_merge($filters, ['sort' => $column, 'dir' => $dir, 'page' => null]));
    };
    $arrow = fn (string $column) => ($filters['sort'] ?? 'created_at') === $column ? (($filters['dir'] ?? 'desc') === 'desc' ? ' ↓' : ' ↑') : '';
@endphp

@section('content')
    <div class="actions" style="justify-content:space-between;margin-bottom:16px">
        <h1 style="margin:0">Опросы</h1>
        @can('create', App\Models\Poll::class)
            <a class="btn" href="{{ route('admin.polls.create') }}">+ Новый опрос</a>
        @endcan
    </div>

    <form method="GET" class="card row">
        <div>
            <label for="q">Поиск по заголовку</label>
            <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
        </div>
        <div>
            <label for="category_id">Категория</label>
            <select id="category_id" name="category_id">
                <option value="">Все</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Все</option>
                @foreach (App\Enums\PollStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'created_at' }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] ?? 'desc' }}">
        <div class="actions" style="flex:0 0 auto">
            <button class="btn" type="submit">Найти</button>
            <a class="btn btn-light" href="{{ route('admin.polls.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Статус</th>
                <th><a href="{{ $sortUrl('created_at') }}">Создан{{ $arrow('created_at') }}</a></th>
                <th><a href="{{ $sortUrl('responses_count') }}">Ответов{{ $arrow('responses_count') }}</a></th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($polls as $poll)
                <tr>
                    <td><a href="{{ route('admin.polls.show', $poll) }}">{{ $poll->title }}</a></td>
                    <td>{{ $poll->category->title }}</td>
                    <td><span class="badge badge-{{ $poll->status->value }}">{{ $poll->status->label() }}</span></td>
                    <td class="small">{{ App\Support\LocalTime::format($poll->created_at) }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="{{ route('admin.polls.responses.index', $poll) }}">Ответы</a>
                        <a class="btn btn-light btn-sm" href="{{ route('admin.polls.stats', $poll) }}">Статистика</a>
                        @can('update', $poll)
                            <a class="btn btn-light btn-sm" href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Ничего не найдено.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $polls->links() }}
@endsection
