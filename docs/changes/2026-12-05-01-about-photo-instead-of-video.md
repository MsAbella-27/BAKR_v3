# 2026-12-05 — About page: a photo instead of the campus video

**Owner's request:** remove the video on About Us and show a PNG there instead.

## Changed
- `resources/views/about.blade.php` — the `<video>` (and its autoplay size check, sound button and "Video credit"
  line) is replaced by `<img class="nx-about-photo">` = `public/images/img/front_dnsc.png` (1536×880, lazy-loaded),
  inside the same `.nx-about-frame`; the "DNSC · Campus Life" caption stays.
- `public/css/bakr-about.css` — `#about .nx-about-frame .nx-about-photo` fills the frame (object-fit: cover);
  removed the unused `.nx-video-sound`, `.nx-about-credit` and video rules.
- `public/js/bakr-about.js` — removed the video loader / sound toggle code.
- `public/sw.js` — VERSION bakr-v24.

## Removed
- `public/video/dnsc-about-video.mp4` (37 MB) and the empty `public/video/` folder (owner, same day; nothing else used it).
  It is still in git history if it is ever needed again.

## Verified
- `php artisan test --filter="AboutPageTest|InstallableAppTest"` → 11/11 pass.
- Browser (playwright-cli) at 1400px and 390px: photo loaded and fills the frame, no `<video>`, no sideways scroll.
