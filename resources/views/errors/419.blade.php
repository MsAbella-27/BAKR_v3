{{-- 419 page: the form's security token expired (the page was open too long, or you signed out in another tab).
     "Reload and try again" goes back to the page the form came from, which gets a fresh token. A signed-out
     visitor also gets their portal's login. Shared card: errors/page. --}}
@extends('errors.page', ['code' => 419, 'icon' => 'bi-hourglass-bottom', 'heading' => 'Your session expired', 'pageTitle' => 'Session expired'])

@php
    $expiredLogin = \App\Support\PortalHome::currentRole() ? null : \App\Support\PortalHome::loginRouteFor(request());
@endphp

@section('message')
    <p class="bk-errpage-lead">The page was open for too long, so what you sent wasn't saved.</p>
    <p>Reload the page and try again.@if ($expiredLogin) If you were signed out, sign in again first.@endif</p>
@endsection

@section('actions')
    <a class="bk-errpage-btn" href="{{ \App\Support\ErrorPages::retryUrl(request()) }}"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i>Reload and try again</a>
    @if ($expiredLogin)
        <a class="bk-errpage-btn is-ghost" href="{{ route($expiredLogin) }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Sign in again</a>
    @endif
@endsection
