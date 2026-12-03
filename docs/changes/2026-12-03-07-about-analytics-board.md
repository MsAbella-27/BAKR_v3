# 2026-12-03 — About page: premium analytics board, team section removed

**Asked by the owner:** the "Who uses BAKR" analytics looked childish; redesign it like a clean analytics dashboard
(reference: a white-card dashboard with a KPI block, trend chart, ring chart and a segmented gauge), in rows of 2 or 3
charts. Remove "The people behind BAKR".

## Follow-up (same day): two rows only
The owner removed "By year level" and "How profiles match scholarships" (the gauge). Row 2 is now
"Scholarships students match most" · "Where students study" · "Most common programs". The outcome, gauge,
year-level and column-chart code was removed from `PublicAnalyticsService`, the view and the CSS; the About test
now checks that the top-scholarships chart counts only active scholarships.

## What changed
- `resources/views/partials/about/community-insights.blade.php` rebuilt as three rows:
  1. KPI card (2 × 2 with hairline dividers, "+N new this month" from the trend) · student accounts trend
     (gradient area, rounded 4-step axis, label on the latest month);
  2. matching outcomes as a segmented half-ring gauge (centre = share of profiles with at least one match, hidden
     under the privacy minimum) · campus ring · year-level columns;
  3. most common programs · scholarships matched most (ranked bars).
  Rows go 3 → 2 (+1 full width) under 1200px → 1 column on phones.
- `PublicAnalyticsService`: `gauge()` (wedge geometry; small groups pooled, never revealed), `niceStep()` + trend
  `ticks` / `added`, outcomes `match_share`; team data removed from `placeholders()`.
- `public/css/bakr-about.css`: new `bk-ins-*` / gauge / KPI styles replace the old chart block; team styles removed.
  `bakr-dark.css`: dark tokens for the board.
- Team section removed: `partials/about/team.blade.php` deleted, include + JS reveal tag removed. The photos in
  `public/images/img/team/` are left in place (unused).
- `AboutPageTest`: asserts the board and that the team is gone.

## Checked
- `php artisan test`: 363/363 pass.
- Browser (Apache :8080): 1400 / 820 / 500px, light and dark; nothing wider than the page.

## Follow-up 2: office card + feedback panel
- Scholarship Office: photo added (`public/images/img/scholarship-office.jpg`, supplied by the owner); details are now
  Location (2nd Floor, OSDS Building, DNSC Main Campus, New Visayas, Panabo City) and Office hours (Mon–Fri,
  8:00 AM – 5:00 PM). Contact person and e-mail / phone removed. One compact card (`bk-office-card`), photo left,
  stacked on phones.
- Feedback: the "What others say" panel on About fits its own content and stays in view while the form scrolls
  (`.bk-rate-side`, from 992px). The Contact page keeps its equal-height pair.
