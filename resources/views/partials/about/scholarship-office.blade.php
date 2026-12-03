{{-- The DNSC Scholarship Office (owner, 2026-12-03): one compact card, photo left, location + hours right.
     Photo: public/images/img/scholarship-office.jpg (the placeholder shows if the file is missing). --}}
<section class="nx-section bk-office-section" id="office" aria-labelledby="officeTitle">
    <div class="container">
        <article class="bk-office-card">
            <figure class="bk-photo-slot bk-office-photo" data-photo="{{ asset($blocks['office']['photo']) }}" data-alt="The DNSC Scholarship Office building">
                <div class="bk-slot-empty"><i class="bi bi-building" aria-hidden="true"></i></div>
            </figure>
            <div class="bk-office-body">
                <h2 class="bk-office-title" id="officeTitle">The DNSC Scholarship Office</h2>
                <p class="bk-office-lead">BAKR helps you prepare. For official questions and endorsements, visit the office and ask in person.</p>
                <dl class="bk-office-list">
                    @foreach ($blocks['office']['details'] as $label => $value)
                        <div>
                            <dt><i class="bi {{ $label === 'Location' ? 'bi-geo-alt' : 'bi-clock' }}" aria-hidden="true"></i> {{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </article>
    </div>
</section>
