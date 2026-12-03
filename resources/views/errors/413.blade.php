{{-- 413 page: the upload was bigger than the server accepts (PostTooLargeException), so nothing was saved.
     Each maintaining document shows its own size limit next to it; this page only asks for a smaller file.
     Shared card: errors/page. --}}
@extends('errors.page', ['code' => 413, 'icon' => 'bi-file-earmark-x', 'heading' => 'That file is too large', 'pageTitle' => 'File too large'])

@section('message')
    <p class="bk-errpage-lead">Nothing was saved: the file you sent is bigger than BAKR accepts.</p>
    <p>Go back and choose a smaller file. The size limit for each document is shown next to it.</p>
@endsection

@section('actions')
    <a class="bk-errpage-btn is-ghost" href="{{ \App\Support\ErrorPages::backUrl(request()) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>Go back</a>
@endsection
