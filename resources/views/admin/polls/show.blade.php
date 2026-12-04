@extends('layouts.admin')

@section('title', $poll->title)

@section('content')
    <div class="actions" style="justify-content:space-between;margin-bottom:8px">
        <h1 style="margin:0">{{ $poll->title }}</h1>
        <span class="badge badge-{{ $poll->status->value }}">{{ $poll->status->label() }}</span>
    </div>
    <p class="muted">
        Категория: {{ $poll->category->title }} ·
        Период: {{ $poll->starts_at ? App\Support\LocalTime::format($poll->starts_at) : 'без начала' }}
        — {{ $poll->ends_at ? App\Support\LocalTime::format($poll->ends_at) : 'без окончания' }}
        ({{ App\Support\LocalTime::tz() }}) ·
        Ответов: {{ $poll->responses_count }}
    </p>

    <div class="card actions">
        <a class="btn btn-light" href="{{ route('admin.polls.responses.index', $poll) }}">Ответы</a>
        <a class="btn btn-light" href="{{ route('admin.polls.stats', $poll) }}">Статистика</a>
        @can('manageLinks', $poll)
            <a class="btn btn-light" href="{{ route('admin.polls.links.index', $poll) }}">Короткие ссылки ({{ $poll->links_count }})</a>
        @endcan
        @can('update', $poll)
            <a class="btn btn-light" href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>
        @endcan
        @can('copy', $poll)
            <form method="POST" action="{{ route('admin.polls.copy', $poll) }}">
                @csrf
                <button class="btn btn-light">Копировать</button>
            </form>
        @endcan
        @can('changeStatus', $poll)
            @foreach ($targets as $target)
                <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $target->value }}">
                    <button class="btn">{{ $target === App\Enums\PollStatus::Published ? 'Опубликовать' : 'Закрыть' }}</button>
                </form>
            @endforeach
        @endcan
        @can('delete', $poll)
            <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Удалить опрос? Восстановить его будет нельзя.')">
                @csrf @method('DELETE')
                <button class="btn btn-danger">Удалить</button>
            </form>
        @endcan
    </div>

    <div class="card">
        <h3>Описание</h3>
        <p style="white-space:pre-line;margin:0">{{ $poll->description }}</p>
    </div>

    <h2>Вопросы</h2>
    @foreach ($poll->questions as $question)
        <div class="card">
            <h3>{{ $loop->iteration }}. {{ $question->text }} @if ($question->required)<span class="req" style="color:var(--danger)">*</span>@endif</h3>
            <div class="small muted">
                {{ $question->type->label() }}
                @if ($question->type === App\Enums\QuestionType::Multiple) · выбрать от {{ $question->min_choices }} до {{ $question->max_choices }} @endif
                @if ($question->type === App\Enums\QuestionType::Scale) · от 1 до {{ $question->scale_max }} @endif
            </div>
            @if ($question->options->isNotEmpty())
                <ul style="margin:8px 0 0">
                    @foreach ($question->options as $option)
                        <li>{{ $option->text }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach
@endsection
