@extends('layouts.public')

@php use App\Enums\QuestionType; @endphp

@section('title', $poll->title)

@section('content')
    <div class="card">
        <div class="small muted">{{ $poll->category->title }}</div>
        <h1 style="margin:4px 0 8px">{{ $poll->title }}</h1>
        <p style="white-space:pre-line;margin:0">{{ $poll->description }}</p>
    </div>

    @if ($errors->any())
        <div class="flash flash-error">{{ $errors->first('form') ?: ($errors->first('answers') ?: 'Проверьте ответы — есть ошибки.') }}</div>
    @endif

    <form method="POST" action="{{ url('/' . $code) }}" id="poll-form">
        @csrf
        <input type="hidden" name="_form_token" value="{{ $formToken }}">

        @foreach ($poll->questions as $question)
            @php
                $key = 'answers.' . $question->id;
                $name = 'answers[' . $question->id . ']';
                // После ошибки валидации — введённое пользователем, иначе — сохранённый черновик (функция H)
                $old = old($key, $draft[$question->id] ?? null);
            @endphp
            <div @class(['q', 'has-error' => $errors->has($key)])
                 data-type="{{ $question->type->value }}"
                 data-required="{{ $question->required ? 1 : 0 }}"
                 data-min="{{ $question->min_choices ?? 1 }}">
                <h3>{{ $loop->iteration }}. {{ $question->text }} @if ($question->required)<span class="req">*</span>@endif</h3>

                @switch ($question->type)
                    @case (QuestionType::Single)
                        @foreach ($question->options as $option)
                            <label class="check"><input type="radio" name="{{ $name }}" value="{{ $option->id }}" @checked(is_scalar($old) && (string) $old === (string) $option->id)> {{ $option->text }}</label>
                        @endforeach
                        @break

                    @case (QuestionType::Multiple)
                        <div class="small muted">Выберите от {{ $question->min_choices }} до {{ $question->max_choices }}</div>
                        @foreach ($question->options as $option)
                            <label class="check"><input type="checkbox" name="{{ $name }}[]" value="{{ $option->id }}" @checked(is_array($old) && in_array((string) $option->id, array_map('strval', $old), true))> {{ $option->text }}</label>
                        @endforeach
                        @break

                    @case (QuestionType::Scale)
                        <div class="scale">
                            @for ($v = 1; $v <= $question->scale_max; $v++)
                                <label><input type="radio" name="{{ $name }}" value="{{ $v }}" @checked(is_scalar($old) && (string) $old === (string) $v)>{{ $v }}</label>
                            @endfor
                        </div>
                        @break

                    @case (QuestionType::Text)
                        <textarea name="{{ $name }}" maxlength="500">{{ is_string($old) ? $old : '' }}</textarea>
                        @break
                @endswitch

                @error($key)<div class="error">{{ $message }}</div>@enderror
            </div>
        @endforeach

        <p class="small muted">
            <span class="req">*</span> — обязательный вопрос ·
            <span id="draft-status">{{ $draft ? 'Восстановлен сохранённый черновик ответов.' : 'Ответы сохраняются автоматически.' }}</span>
        </p>
        <button type="submit" class="btn" id="finish">Завершить опрос</button>
    </form>
@endsection

@push('scripts')
    <script>
        // Кнопка недоступна, пока не отвечены все обязательные вопросы (сервер проверяет независимо)
        (function () {
            const form = document.getElementById('poll-form');
            const button = document.getElementById('finish');
            let sent = false;

            function answered(q) {
                switch (q.dataset.type) {
                    case 'single':
                    case 'scale':
                        return !!q.querySelector('input:checked');
                    case 'multiple':
                        return q.querySelectorAll('input:checked').length >= Number(q.dataset.min);
                    default:
                        return q.querySelector('textarea').value.trim() !== '';
                }
            }

            function update() {
                const ok = Array.from(form.querySelectorAll('.q[data-required="1"]')).every(answered);
                button.disabled = sent || !ok;
            }

            // Функция H: черновик сохраняется на сервере при каждом изменении ответа (с небольшой задержкой)
            const status = document.getElementById('draft-status');
            let timer = null;
            function saveDraft() {
                const data = new FormData(form);
                data.delete('_form_token');
                data.append('_draft', '1');
                fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                }).then(function (r) {
                    status.textContent = r.ok ? 'Черновик сохранён.' : 'Не удалось сохранить черновик.';
                }).catch(function () {
                    status.textContent = 'Не удалось сохранить черновик.';
                });
            }
            function onChange() {
                update();
                if (sent) return;
                clearTimeout(timer);
                timer = setTimeout(saveDraft, 500);
            }

            form.addEventListener('input', onChange);
            form.addEventListener('change', onChange);
            form.addEventListener('submit', function () { sent = true; clearTimeout(timer); button.disabled = true; }); // от двойного клика
            update();
        })();
    </script>
@endpush
