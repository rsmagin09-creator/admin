@extends('layouts.public')

@section('title', $poll->title)

@section('content')
    <div class="card message">
        <h1>Вы уже прошли этот опрос</h1>
        <p class="muted">{{ $poll->title }}</p>
    </div>
@endsection
