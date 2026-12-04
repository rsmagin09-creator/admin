@extends('layouts.admin')

@section('title', 'Ответы')

@section('content')
    <p class="small">
        @if ($poll->trashed())
            <a href="{{ route('admin.polls.trashed') }}">← Удалённые опросы</a>
        @else
            <a href="{{ route('admin.polls.show', $poll) }}">← {{ $poll->title }}</a>
        @endif
    </p>
    <div class="actions" style="justify-content:space-between;margin-bottom:16px">
        <h1 style="margin:0">Ответы: {{ $poll->title }} @if ($poll->trashed())<span class="badge badge-closed">удалён</span>@endif</h1>
        <a class="btn" href="{{ route('admin.polls.responses.export', ['poll' => $poll] + $filters->toQuery()) }}">Экспорт CSV</a>
    </div>

    @include('partials.response-filters', ['withSuspicious' => true])

    <p class="muted">Найдено: {{ $responses->total() }}. Время — {{ App\Support\LocalTime::tz() }}.</p>

    @forelse ($responses as $response)
        <div class="card" @if ($response->is_excluded) style="opacity:.6" @endif>
            <div class="actions" style="justify-content:space-between">
                <strong>#{{ $response->id }} · {{ App\Support\LocalTime::format($response->submitted_at, 'd.m.Y H:i:s') }}</strong>
                <div class="actions">
                    <span class="badge">{{ App\Support\LocalTime::duration($response->duration_seconds) }}</span>
                    @if ($response->is_suspicious)<span class="badge badge-warn">подозрительное</span>@endif
                    @if ($response->is_excluded)<span class="badge badge-closed">исключено</span>@endif
                    @can('exclude', $response)
                        @unless ($poll->trashed())
                            <form method="POST" action="{{ route('admin.polls.responses.exclude', [$poll, $response]) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-light btn-sm">{{ $response->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}</button>
                            </form>
                        @endunless
                    @endcan
                </div>
            </div>
            <div class="small muted" style="margin:6px 0 10px">
                Ссылка:
                @if ($response->shortLink)
                    {{ $response->shortLink->name }} ({{ $response->shortLink->code }}){{ $response->shortLink->trashed() ? ' — ссылка удалена' : '' }}
                @else
                    —
                @endif
                · IP: {{ $response->ip_address }}
                <br>User-Agent: {{ $response->user_agent }}
            </div>
            <table>
                @foreach ($response->answers as $answer)
                    <tr>
                        {{-- Тексты вопроса и вариантов — на момент прохождения; всё экранируется {{ }} --}}
                        <td style="width:45%">{{ $answer->question_text }}</td>
                        <td style="white-space:pre-line">{{ $answer->display() }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @empty
        <div class="card muted">Ответов нет.</div>
    @endforelse

    {{ $responses->links() }}
@endsection
