# 2026-12-05 — College GWA always on the DNSC 1.0–5.0 scale + official grading table

**Owner's request:** remove the "GWA scale" question (only current DNSC students, 2nd year and up, are asked the
college GWA, and DNSC grades are 1.0–5.0); show the DNSC grading table as text in the (i) note; fix the conversion
to the handbook table; keep old forms working; re-check every student's matches.
Source: DNSC Student Handbook p. 43 (`docs/sources/dnsc/grading-system/NOTES.md` + screenshot).

## Changed
- `app/Matching/ApplicationSchema.php` — `DNSC_SCALE` = the handbook table, lowest number of each band
  (1.25 → 95, 1.5 → 92, 1.75 → 89, 2.0 → 86, 2.25 → 83, 2.5 → 80, 2.75 → 77; was about one step lower);
  new `DNSC_GRADING_NOTE` in the GWA question's (i) note; `college_gwa` accepts 1–5 (placeholder "e.g., 1.75");
  the `college_gwa_scale` question and its rule are removed; Part III intro reworded.
- `app/Matching/AnswerSanitizer.php` — a submitted college GWA is always stored with `college_gwa_scale = 'dnsc'`.
  Older forms saved as `'percent'` keep it, so the normalizer, AI profile and profile page still read them right.
- `app/Http/Requests/ScholarshipApplicationRequest.php` — one clear message for an out-of-range GWA
  ("Enter your GWA from 1.0 to 5.0, …"); the old scale checks and messages are gone.
- `public/js/student-form.js` — the review screen always shows "(1.0 to 5.0 scale)".
- `public/sw.js` — VERSION bakr-v27.

## Live data
- Backup of every current result first: `storage/backups/matches-2026-12-05-before-dnsc-grading-fix.json`.
- All 6 current forms re-matched (`ScholarshipApplicationService::rematch`): 3 with a college GWA (all 1.0–5.0),
  0 on the old percent option; no rule result changed. Their AI review runs again on the next visit (pending).

## Verified
- `php artisan test` → 370/370 pass (new: `MatchingFormTest` GWA always DNSC + old percent forms;
  `RuleEvaluatorTest` checks every handbook rating).
