# 2026-12-05 — Homepage: gallery slideshow + "What students say"

**Owner's request:** make the homepage photo row move like a slideshow, the photo in the middle always the big one;
put the Contact page's student voices on the homepage under "From first search to official application."
Same day: no Pause button on the slideshow.

## Changed
- `public/js/bakr-home.js` — `initGallery()`: adds `.is-slideshow` to `.bakr-gallery-track` and an `.is-slot-0…4`
  class to each photo; every 4 s each photo moves one slot left, the middle slot gets `bakr-gallery-featured`
  (big, gold frame, caption), the leftmost photo fades out and back in on the right. Pauses on mouse hover
  (mouse only, a tap on a phone does not freeze it) and while the tab is hidden; no autoplay with "reduce motion";
  phones: swipe left / right. No Pause button (owner). Without JS the static row is unchanged.
- `public/css/bakr-home.css` — "GALLERY SLIDESHOW" block: slot positions repeat the old .85/1/1.25/1/.85 columns;
  phones (< 768px): big photo in the middle, neighbours peeking, others hidden.
- `resources/views/partials/student-voices.blade.php` (new) — the "What students say" section, moved from
  `contact.blade.php` unchanged; the Contact page includes it with its own data, the homepage runs the same query.
- `resources/views/home.blade.php` — includes it right after `#process` (id `student-voices`), loads `bakr-voices.css`.
- `public/css/bakr-voices.css` (new) — the voices rules moved unchanged from `bakr-contact.css` (+ the
  "Student voice" label style, which the homepage did not load).
- `resources/views/contact.blade.php` — includes the partial + `bakr-voices.css`. Rendered HTML compared before /
  after: identical except the new stylesheet link.
- `public/sw.js` — VERSION bakr-v26.

## Verified
- `php artisan test` → 369/369 pass (new `HomeGalleryAndVoicesTest`).
- Browser (playwright-cli) at 1400 / 820 / 390px: photos move every 4 s, the middle one is the largest, no
  sideways scroll, no Pause button; the 3 approved voices show under the steps on desktop and phone.
