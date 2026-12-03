{{-- Standalone error page for 500 / 503 (2026-12-03): these may be drawn while the database, the session or the
     login is what failed, so NO layout, no auth(), no csrf_token(), no database: only config, asset() and url().
     Same look as errors/database (public/css/bakr-error.css). Data: $code, $icon, $heading, $pageTitle,
     $lines (plain sentences, escaped), optional $tone ('info' = calm blue-green icon instead of red).
     Never shows the exception's message. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#143a2b">
    <title>{{ $pageTitle }} | {{ config('app.name', 'BAKR') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo/bakr-logo.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/bakr-error.css') }}">
    <script src="{{ asset('js/bakr-theme.js') }}"></script>
</head>
<body class="bk-error">
<main class="bk-error-card" aria-labelledby="bk-error-title">
    <img class="bk-error-logo" src="{{ asset('images/logo/bakr-logo.png') }}" alt="BAKR logo" width="64" height="64">
    <span class="bk-error-icon{{ ($tone ?? null) === 'info' ? ' is-info' : '' }}" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    <h1 id="bk-error-title">{{ $heading }}</h1>
    @foreach ($lines as $line)
        <p>{{ $line }}</p>
    @endforeach
    <div class="bk-error-actions">
        <a class="bk-error-btn" href="{{ \App\Support\ErrorPages::retryUrl(request()) }}"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Try again</a>
        <a class="bk-error-btn is-ghost" href="{{ url('/') }}"><i class="bi bi-house" aria-hidden="true"></i> Back to home</a>
    </div>
    <p class="bk-error-code">Error {{ $code }}</p>
</main>
</body>
</html>
