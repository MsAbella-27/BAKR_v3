# 2026-12-03 — Grade 12 grade is never required of a 2nd- to 4th-year student

**Roadmap item(s):** bug fix (no roadmap entry)

Before: the matching form hides the senior high school questions (Grade 12 grade, Philippine SHS, SHS conduct,
strand, Top 5, DOST exam) for a 2nd year and up, but
1. **Validation:** when those hidden fields still reached the server empty (JavaScript not running, a browser
   restoring the form, a hand-made request), the rules `required_if:year_level,1` + `numeric` / `in` had no
   `nullable`, so a 2nd-year was refused with "The shs gwa field must be a number." / "Please choose one of the options."
2. **Matching:** every rule that reads the Grade 12 grade (CMSP, GrabScholar, BPMSP merit, BFAR GWA / honors) came out
   `unknown` for a 2nd-year, so the built-in explanation said "Answer these in your matching form: Grade 12 GWA…" and
   the AI matcher was told the grade was missing, although the form never asks it of them.

## Changed
- `app/Matching/ApplicationSchema.php` — `rules()`: a `required_if` question also gets `nullable` (still required when
  its condition holds: a 1st-year with an empty Grade 12 grade gets "Please answer this question.").
- `app/Matching/RuleEvaluator.php` — a missing answer to a question the form does not ask at the student's year level
  (`'when'` = first_year / incoming / upper, via `ApplicationSchema::applies()`) is `na`, not `unknown`
  (`notAskedAtThisLevel()`, `FACT_QUESTIONS` maps `shs_gwa_percent` / `college_gwa_percent` to their questions).
  `any_of` leaves out sub-rules that are `na` (all `na` = `na`). `na` checks are already hidden on the results page
  and left out of both AI prompts. Statuses do not change: those scholarships are for first-years and stay
  "Not eligible" for a 2nd-year because of the year-level rule. A 1st-year without the grade is still "Needs more information".
- No change to `config/scholarships.php`, the database, views or JavaScript (`student-form.js` already hides and
  disables the questions; checked in a browser).

## Added tests
- `MatchingFormTest`: a 2nd / 3rd / 4th-year with the hidden SHS fields sent empty saves (no Grade 12 grade stored);
  a 1st-year with an empty Grade 12 grade is refused.
- `RuleEvaluatorTest`: a 2nd-year's Grade 12 checks are `na` (CMSP, GrabScholar, BFAR, BPMSP merit, Philippine SHS,
  conduct), statuses stay `not_eligible`, BFAR's component still checks FishR / IP; a 1st-year without the grade is `needs_info`.

## Note
Saved match results of 2nd-years keep their old `unknown` checks until the student submits again or a provider edit
re-matches. Nothing else depends on them (they were already `not_eligible`).

## Verified
- php artisan test → 354/354 passing; Pint clean.
