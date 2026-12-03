{{-- 404 page. Never says whether a record exists or whose it is: a provider who opens another provider's scholar
     gets exactly this (ProviderScope answers 404 on purpose). Shared card: errors/page. --}}
@extends('errors.page', ['code' => 404, 'icon' => 'bi-signpost-split', 'heading' => "We couldn't find that page", 'pageTitle' => 'Page not found'])

@section('message')
    <p class="bk-errpage-lead">It may have moved, or the link is wrong or not available to your account.</p>
    <p>Check the address, or go back to your dashboard and open it from there.</p>
@endsection
