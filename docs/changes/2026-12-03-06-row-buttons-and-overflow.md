# 2026-12-03 — Squeezed row buttons and content spilling out of cards

**Roadmap item(s):** UI bug fix (owner's screenshot of the scholar Overview "Open" buttons)

## Found
The owner's screenshot: on the scholar Overview ("Actions needed"), the first "Open" button was narrower than its label,
so the text spilled out of the pill. Then a layout probe of 42 pages (every portal + public pages, rendered with long
names / e-mails / file names, headless Chrome at 500, 820, 1000, 1100, 1200, 1280 and 1400px) found the rest:

| Where | Bug | Cause |
|---|---|---|
| Scholar Overview "Actions needed" / "Updates", provider Overview "Uploads to review" (Preview) | Button squeezed below its label | The overflow safety net gives every child of `.dash-list li` / `.sc-actions li` `min-width: 0`, so the button shrank when the text beside it was long |
| Provider › Requirements (By scholar, Waiting for review), provider scholar profile › Maintaining documents | Document names, file names, review notes and Preview / Download stuck out of the card (up to 300px; at 1400px the whole page scrolled sideways) | The rows are CSS grids with an automatic column; the one-line file name (`nowrap`) made that column as wide as the whole file name |
| Admin › Accounts | Table scrolled sideways at tablet width | Inline action forms; it lacked `.is-many-cols` (the rule for such tables) |
| Student + scholar › All scholarships (1100px) | The three sector tabs squeezed below their labels | The desktop shelf forced the tabs onto one line; inside a portal the sidebar leaves ~120px per tab |

Checked and left as they are (by design): the matching-form step bar (scrolls sideways with a hidden scrollbar) and the
homepage photo gallery (a swipe strip).

## Changed
- `public/css/bakr-dashboard.css` — a row's own button / status / pill / avatar / count / form (`.dash-list li`,
  `.sc-actions li`, `.pv-acc > summary`) is `flex: none` (keeps its size; the text beside it wraps).
  `.pv-reqs`, `.sc-actions` and each `.pv-reqs > li` use `grid-template-columns: minmax(0, 1fr)`.
- `public/css/bakr-provider.css` — `.pv-acc-body` the same single shrinkable column.
- `public/css/bakr-scholarships.css` — desktop sector tabs wrap (`flex: 1 1 190px`) instead of `nowrap`; on the public
  page they still sit on one row.
- `resources/views/admin/accounts.blade.php` — the accounts table is `.is-many-cols`.
- `public/sw.js` — VERSION `bakr-v20` (installed apps fetch the new CSS).

## Verified
- Probe after the fix: no overflow, spill or sideways scroll left at any of the seven widths (one clipped
  screen-reader label inside a sidebar badge is invisible). Probe files (`public/_p/`, the render test) deleted.
- php artisan test → 363/363 passing.
