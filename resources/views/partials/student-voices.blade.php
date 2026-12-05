{{-- Student voices: shared feedback that the student agreed to share AND the BAKR team approved
     (ContactMessage::publicFeedback). Used on the Contact page and, since 2026-12-05, on the homepage under
     "From first search to official application." Styles: public/css/bakr-voices.css.
     Pass $feedback / $average (ContactController does); without them the same query runs here (homepage).
     $sectionId = the section's id (Contact: "feedback"). Nothing is shown when there is no approved feedback. --}}
@php
    $feedback = $feedback ?? \App\Models\ContactMessage::publicFeedback()->latest('approved_at')->limit(6)->get();
    $average = $average ?? \App\Models\ContactMessage::publicFeedback()->whereNotNull('rating')->avg('rating');
    $sectionId = $sectionId ?? 'feedback';
@endphp
@if ($feedback->isNotEmpty())
{{-- ============================================================
     STUDENT FEEDBACK — only feedback the student agreed to share AND staff approved
     ============================================================ --}}
<section class="bk-voices" id="{{ $sectionId }}" aria-labelledby="voicesTitle">
    <div class="container">
        <div class="text-center mb-4">
            <span class="bk-msg-kicker">Student voice</span>
            <h2 id="voicesTitle">What students say</h2>
            @if ($average)
                <p class="bk-voices-avg"><strong>{{ number_format($average, 1) }}</strong> average from {{ $feedback->count() }} shared {{ \Illuminate\Support\Str::plural('review', $feedback->count()) }}</p>
            @endif
        </div>
        <div class="bk-voices-grid">
            @foreach ($feedback as $f)
                <article class="bk-voice">
                    @if ($f->rating)
                        <div class="bk-voice-stars" role="img" aria-label="{{ $f->rating }} out of 5 stars">
                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $f->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                        </div>
                    @endif
                    @if (filled($f->message))<p>{{ $f->message }}</p>@endif
                    <footer>{{ \Illuminate\Support\Str::before($f->name, ' ') }}</footer>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
