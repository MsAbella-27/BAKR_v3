{{-- 500 page: an unexpected error on the server. Standalone (errors/standalone): no session, login or database
     needed. Never shows the exception's message (APP_DEBUG=false; with debug on Laravel shows its own page). --}}
@include('errors.standalone', [
    'code' => 500,
    'icon' => 'bi-exclamation-triangle',
    'heading' => 'Something went wrong on our side',
    'pageTitle' => 'Something went wrong',
    'lines' => [
        "It isn't something you did. BAKR ran into a problem while opening this page.",
        'Please try again. If it keeps happening, come back in a few minutes.',
    ],
])
