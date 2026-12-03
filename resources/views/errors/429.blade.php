{{-- 429 page: too many tries in a short time (login 6/min, contact 5/10 min…). Shows the wait from the
     Retry-After header when there is one. Shared card: errors/page. --}}
@extends('errors.page', ['code' => 429, 'icon' => 'bi-stopwatch', 'heading' => 'Too many tries', 'pageTitle' => 'Too many tries'])

@php
    $wait = \App\Support\ErrorPages::retryAfter($exception ?? null);
@endphp

@section('message')
    <p class="bk-errpage-lead">You tried this too many times in a short while, so BAKR is pausing it for a moment.</p>
    @if ($wait)
        <p>Wait {{ \App\Support\ErrorPages::seconds($wait) }}, then try again.</p>
    @else
        <p>Wait a minute, then try again.</p>
    @endif
@endsection

@section('actions')
    <a class="bk-errpage-btn is-ghost" href="{{ \App\Support\ErrorPages::backUrl(request()) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>Go back</a>
@endsection
