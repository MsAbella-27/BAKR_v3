{{-- Shared card for BAKR's error pages (403, 404, 405, 413, 419, 429; 2026-12-03). A page extends it with:
       @extends('errors.page', ['code' => 404, 'icon' => 'bi-signpost-split', 'heading' => '…', 'pageTitle' => '…'])
       @section('message') <p>…</p> @endsection          what happened + what to do next (second person)
       @section('actions') <a class="bk-errpage-btn">…</a> @endsection   optional buttons before the defaults
     Optional data: 'signout' => true (Sign out button, 403), 'home' => false (no "Go to my … dashboard").
     The portal button comes from App\Support\PortalHome, which never throws (auth may be what failed).
     500 / 503 do NOT use this (they must work without session, auth or database): errors/standalone.
     Styles: public/css/bakr-error-page.css (light + dark through the role tokens). --}}
@extends('layouts.app')

@php
    $portalRole = \App\Support\PortalHome::currentRole();
    $portalHome = ($home ?? true) ? \App\Support\PortalHome::route($portalRole) : null;
    $portalLogout = ($signout ?? false) ? \App\Support\PortalHome::logoutRoute($portalRole) : null;
@endphp

@section('title', ($pageTitle ?? $heading).' | '.config('app.name', 'BAKR'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bakr-error-page.css') }}">
@endpush

@section('content')
<section class="container bk-errpage">
    <div class="bk-errpage-card">
        <span class="bk-errpage-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
        <h1 id="bk-errpage-title">{{ $heading }}</h1>

        @yield('message')

        <div class="bk-errpage-actions">
            @yield('actions')
            @if ($portalHome)
                <a class="bk-errpage-btn" href="{{ route($portalHome) }}">{{ \App\Support\PortalHome::label($portalRole) }}</a>
            @endif
            @if ($portalLogout)
                {{-- The navbar's shared sign-out confirmation (partials/signout-dialog). --}}
                <a class="bk-errpage-btn is-danger" href="#confirm-signout" data-open-dialog="confirm-signout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</a>
            @endif
            <a class="bk-errpage-btn is-link" href="{{ url('/') }}">Back to home</a>
        </div>

        <p class="bk-errpage-code">Error {{ $code }}</p>
    </div>
</section>
@endsection
