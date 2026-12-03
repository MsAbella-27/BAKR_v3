# 2026-12-03 — Matches wait for the AI review (empty states)

**Owner's request:** the rule-based results must NOT show while the AI matcher is still running; they show only
when the AI failed (or is off). Show an empty state while the AI is loading and when a match is very unlikely.

## Changed
- app/Models/ScholarshipApplication.php — new `resultsReady()` (= not `pending`): the one check every page uses.
- resources/views/student/partials/ai-match-status.blade.php — the pending banner is now an empty state
  ("Your matches are being prepared"), still the `[data-ai-match-url]` hook + the no-JS "Run the AI review" button.
- resources/views/student/results.blade.php — nothing but the empty state while pending (no rows, filters, counts);
  the empty filter group ("Nothing in this group") is a small empty state.
- resources/views/student/dashboard.blade.php — best matches, overview and tally hidden while pending.
- resources/views/student/layout.blade.php — sidebar "My matches" badge and match summary wait too
  ("Your matches are being prepared.").
- app/Http/Controllers/Student/StudentApplicationController.php + application-print view — the printable copy's
  "Documents to prepare" waits while pending; the save message says the AI is preparing the matches.
- resources/views/partials/no-match.blade.php — the "No scholarship matches you right now" header is a centred
  empty state with "Change my answers" + "Browse all scholarships" (near misses still listed below).
- public/js/student-ai.js — reloads when the server answers done / failed / off (failed or off = rule results);
  a network error or timeout keeps the state pending, so it shows "We could not finish preparing your matches"
  + "Try the AI review again" instead of reloading (no reload loop).
- public/css/student-portal.css (`.sp-empty*`, `.sp-ai-wait`, `.sd-me-wait`; old `.sp-nomatch-head` flex rules
  removed), bakr-app-mode.css (spinner keeps turning in the app), bakr-dark.css (failed icon).
- public/sw.js — VERSION bakr-v16 (new CSS / JS).

## Verified
- `php artisan test`: 340/340 pass (new: `test_no_result_is_shown_while_the_ai_review_is_still_running`,
  `test_the_results_appear_once_the_ai_review_is_done` in `AiMatcherTest`; failed state + empty-state assertions).
- Pending and no-match pages rendered from the real views, screenshotted at 1400px and 390px (playwright-cli).
