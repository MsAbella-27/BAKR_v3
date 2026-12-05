/* BAKR — home page only. */
(() => {
    'use strict';
    const { tag } = window.BAKR || {};
    if (tag) {
        tag('.bakr-intro-inner', 'nx-reveal');
        tag('.bakr-stats-heading', 'nx-reveal');
        tag('.bakr-stats-grid', 'nx-reveal-stagger');
        tag('.bakr-gallery-track', 'nx-reveal-stagger', 'zoom');
        tag('.nx-strip-heading', 'nx-reveal');
        tag('#process .col-lg-5', 'nx-reveal', 'left');
    }

    /* Gallery slideshow (owner, 2026-12-05): every DELAY ms each photo moves one slot to the left and the photo
       in the middle slot becomes the big one (CSS: "GALLERY SLIDESHOW" in bakr-home.css). The photo leaving the
       left end fades out and fades back in at the right end. Pauses on mouse hover and while the tab is hidden
       (no Pause button: owner, 2026-12-05); no autoplay for "reduce motion". Phones: swipe left / right.
       No JS = the static row. */
    const initGallery = () => {
        const track = document.querySelector('.bakr-gallery-track');
        const cards = track ? Array.from(track.children).filter((el) => el.classList.contains('bakr-gallery-card')) : [];
        const n = cards.length;
        if (n < 3) return;

        const DELAY = 4000;
        const LEAVE_MS = 380;
        const mid = Math.floor(n / 2);
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const slots = cards.map((_, i) => i);           // slots[i] = where card i is now
        let timer = null;
        let busy = false;
        let hovering = false;

        const place = (card, slot) => {
            for (let s = 0; s < n; s++) card.classList.remove('is-slot-' + s);
            card.classList.add('is-slot-' + slot);
            const d = Math.abs(slot - mid);
            card.classList.toggle('bakr-gallery-featured', d === 0);
            card.classList.toggle('bakr-gallery-mid', d === 1);
            card.classList.toggle('bakr-gallery-side', d > 1);
        };

        // dir 1 = next (photos move left), -1 = previous (photos move right).
        const step = (dir) => {
            if (busy) return;
            busy = true;
            const fromEnd = dir === 1 ? 0 : n - 1;
            const toEnd = dir === 1 ? n - 1 : 0;
            const wrap = slots.indexOf(fromEnd);
            cards.forEach((card, i) => {
                if (i === wrap) return;
                slots[i] -= dir;
                place(card, slots[i]);
            });
            const w = cards[wrap];
            w.classList.add('is-leaving');
            setTimeout(() => {
                w.classList.add('is-jump');               // move to the other end without sliding across
                slots[wrap] = toEnd;
                place(w, toEnd);
                void w.offsetWidth;                       // apply the new place before fading back in
                w.classList.remove('is-jump', 'is-leaving');
                busy = false;
            }, LEAVE_MS);
        };

        const schedule = () => {
            clearTimeout(timer);
            if (reduceMotion || hovering || document.hidden) return;
            timer = setTimeout(() => { step(1); schedule(); }, DELAY);
        };

        track.classList.add('is-slideshow');
        cards.forEach((card, i) => place(card, i));

        // Hover pause for a real mouse only (a tap on a phone would "enter" and never "leave").
        track.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') { hovering = true; clearTimeout(timer); } });
        track.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') { hovering = false; schedule(); } });
        document.addEventListener('visibilitychange', schedule);

        // Swipe (touch screens): left = next, right = previous.
        let startX = null;
        let startY = null;
        track.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; startY = e.touches[0].clientY; }, { passive: true });
        track.addEventListener('touchend', (e) => {
            if (startX === null) return;
            const dx = e.changedTouches[0].clientX - startX;
            const dy = e.changedTouches[0].clientY - startY;
            startX = null;
            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { step(dx < 0 ? 1 : -1); schedule(); }
        }, { passive: true });

        schedule();
    };
    initGallery();

    /* Welcome pop-up: once per browser session.
       Swap sessionStorage for localStorage if it should only ever appear once. */
    const modalEl = document.getElementById('welcomeModal');
    if (!modalEl || !window.bootstrap) return;
    let seen = false;
    try { seen = sessionStorage.getItem('bakrWelcomeSeen') === '1'; } catch (e) { /* storage unavailable */ }
    if (seen) return;
    setTimeout(() => {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        try { sessionStorage.setItem('bakrWelcomeSeen', '1'); } catch (e) { /* storage unavailable */ }
    }, 1700);
})();
