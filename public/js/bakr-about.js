/* BAKR — About page: scroll-reveal tags, feedback notice, photo placeholders. */
(() => {
    'use strict';
    const { tag } = window.BAKR || {};
    if (tag) {
        tag('.nx-about-img', 'nx-reveal', 'left');
        tag('.nx-about-grid > div:last-child', 'nx-reveal', 'right');
        tag('.nx-points', 'nx-reveal-stagger');
        tag('.bk-insights', 'nx-reveal');
    }

    // Feedback form: say the chosen rating in words, count characters, focus the notice after a reload.
    const fb = document.getElementById('feedbackForm');
    if (fb) {
        const word = document.getElementById('fbRateWord');
        const showRating = () => {
            const picked = fb.querySelector('.bk-star-input:checked');
            if (!word) return;
            word.textContent = picked ? `${picked.value} out of 5 · ${picked.dataset.word}` : word.dataset.empty;
            word.classList.toggle('is-set', !!picked);
        };
        fb.querySelectorAll('.bk-star-input').forEach((r) => r.addEventListener('change', showRating));
        showRating();

        const msg = document.getElementById('fbMessage');
        const count = document.getElementById('fbCount');
        const updateCount = () => { if (msg && count) count.textContent = `${msg.value.length} / ${msg.maxLength}`; };
        msg?.addEventListener('input', updateCount);
        updateCount();

        fb.addEventListener('submit', () => {
            const btn = document.getElementById('fbSubmit');
            if (btn) setTimeout(() => { btn.disabled = true; }, 0);   // after the browser has read the form: stops double sends
        });

        const notice = document.getElementById('feedbackSent') || document.getElementById('feedbackErrors');
        notice?.focus({ preventScroll: true });
    }

    // Photo placeholders: show the picture only if the file exists, otherwise keep the placeholder.
    document.querySelectorAll('.bk-photo-slot[data-photo]').forEach((slot) => {
        const img = new Image();
        img.alt = slot.dataset.alt || '';
        img.onload = () => { slot.prepend(img); slot.classList.add('has-photo'); };
        img.src = slot.dataset.photo;
    });
})();
