{{-- 405 page: e.g. a sign-out or save address opened as a link instead of sent from its form. Shared card: errors/page. --}}
@extends('errors.page', ['code' => 405, 'icon' => 'bi-sign-stop', 'heading' => "That can't be done this way", 'pageTitle' => 'Not allowed'])

@section('message')
    <p class="bk-errpage-lead">This action only works from its own button or form.</p>
    <p>Go back to the page you were on and try again from there.</p>
@endsection

@section('actions')
    <a class="bk-errpage-btn is-ghost" href="{{ \App\Support\ErrorPages::backUrl(request()) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>Go back</a>
@endsection
