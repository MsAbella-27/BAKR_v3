{{-- 403 page. The status stays 403 (access is still refused); this only explains why and
     offers the way out, e.g. a provider who opens a student page while still signed in.
     Shared card + portal button: errors/page, App\Support\PortalHome. --}}
@extends('errors.page', ['code' => 403, 'icon' => 'bi-shield-lock', 'heading' => "This page isn't available for your account", 'pageTitle' => 'No access', 'signout' => true])

@php
    $role = \App\Support\PortalHome::currentRole();
    $roleLabel = \App\Support\PortalHome::accountLabel($role);
    $wantsStudentArea = request()->is('student/*');
    $wantsScholarArea = request()->is('scholar', 'scholar/*');
@endphp

@section('message')
    @if ($roleLabel)
        <p class="bk-errpage-lead">You're signed in with <strong>{{ $roleLabel }}</strong>@if ($role === 'provider') ({{ auth()->user()->name }})@endif.</p>
        @if ($wantsStudentArea && $role === 'scholar')
            <p>Scholarship matching is for student accounts. Your scholar account has its own portal: your scholarship, stipends and requirements.</p>
        @elseif ($wantsStudentArea && $role !== 'student')
            <p>The matching form and the student pages are only for student accounts. Sign out first, then sign in or sign up as a student.</p>
        @elseif ($wantsScholarArea && $role !== 'scholar')
            <p>The scholar portal is for scholars. Your provider creates your scholar account when they add you. Sign out first, then use the Scholar login.</p>
        @elseif (request()->is('provider/*') && $role !== 'provider')
            <p>This page is for scholarship providers only. Sign out first, then use your provider login.</p>
        @else
            <p>Your account doesn't have access to this page.</p>
        @endif
    @else
        <p>You don't have access to this page. Sign in with an account that does.</p>
    @endif
@endsection
