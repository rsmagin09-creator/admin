@extends('layouts.public')

@section('title', $title)

@section('content')
    <div class="card message">
        <h1>{{ $title }}</h1>
        @if (! empty($details))
            <p>{{ $details }}</p>
        @endif
    </div>
@endsection
