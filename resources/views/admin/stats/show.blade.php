@extends('layouts.admin')

@php use App\Support\Plural; @endphp

@section('title', 'Статистика')

@section('content')
    <p class="small">
        @if ($poll->trashed())
            <a href="{{ route('admin.polls.trashed') }}">← Удалённые опросы</a>
        @else
            <a href="{{ route('admin.polls.show', $poll) }}">← {{ $poll->title }}</a>
        @endif
    </p>
    <h1>Статистика: {{ $poll->title }}</h1>

    @include('partials.response-filters')

    <p class="muted">Прохождений в статистике: {{ $stats['responses_count'] }} (исключённые не учитываются).</p>

    @foreach ($stats['questions'] as $q)
        <div class="card">
            <h3>{{ $loop->iteration }}. {{ $q['text'] }}</h3>
            <p class="small muted" style="margin-top:0">
                {{ App\Enums\QuestionType::from($q['type'])->label() }} — ответили {{ $q['answered'] }}
                @if ($q['skipped'] !== null) · пропустили {{ $q['skipped'] }} @endif
            </p>

            @if ($q['type'] === 'single' || $q['type'] === 'multiple')
                @foreach ($q['options'] as $option)
                    <div class="stat-line">
                        {{ $option['text'] }} – {{ Plural::answers($option['count']) }} ({{ $option['percent'] }} %)
                        <div class="bar"><span style="width: {{ min(100, $option['percent']) }}%"></span></div>
                    </div>
                @endforeach
                @if ($q['type'] === 'multiple')
                    <p class="small muted">Процент — от числа ответивших на вопрос; можно выбрать несколько вариантов, поэтому сумма может превышать 100 %.</p>
                @endif
            @elseif ($q['type'] === 'scale')
                <p>Среднее: <strong>{{ number_format($q['average'], 2, ',', '') }}</strong> · Медиана: <strong>{{ $q['median'] }}</strong></p>
                @php $max = max(1, max($q['distribution'])); @endphp
                @foreach ($q['distribution'] as $value => $count)
                    <div class="stat-line">
                        {{ $value }} – {{ Plural::answers($count) }}
                        <div class="bar"><span style="width: {{ round($count * 100 / $max) }}%"></span></div>
                    </div>
                @endforeach
            @else
                <p>{{ Plural::answers($q['answered']) }}. Последние:</p>
                @forelse ($q['latest'] as $text)
                    <blockquote style="margin:0 0 8px;padding:8px 12px;background:#f5f6f8;border-radius:6px;white-space:pre-line">{{ $text }}</blockquote>
                @empty
                    <p class="muted">Ответов пока нет.</p>
                @endforelse
            @endif
        </div>
    @endforeach
@endsection
