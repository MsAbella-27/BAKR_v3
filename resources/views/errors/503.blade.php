{{-- 503 page: BAKR is in maintenance mode (php artisan down) while it is being updated. Standalone
     (errors/standalone): no session, login or database needed. The database-off page is a different one
     (errors/database, App\Support\DatabaseStatus) and stays unchanged. --}}
@php
    $wait = \App\Support\ErrorPages::retryAfter($exception ?? null);
@endphp
@include('errors.standalone', [
    'code' => 503,
    'icon' => 'bi-tools',
    'tone' => 'info',
    'heading' => 'BAKR is being updated',
    'pageTitle' => 'Being updated',
    'lines' => [
        "We're making BAKR better and it will be back shortly. Your saved work is safe.",
        $wait && $wait < 3600
            ? 'Please try again in about '.max(1, (int) ceil($wait / 60)).' '.((int) ceil($wait / 60) === 1 ? 'minute' : 'minutes').'.'
            : 'Please try again in a few minutes.',
    ],
])
