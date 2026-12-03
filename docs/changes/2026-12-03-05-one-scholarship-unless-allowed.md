# 2026-12-03 — One person, several scholarships: strict, unless the official rules allow it

**Roadmap item(s):** owner request (no roadmap entry)

Before: the duplicate check only looked inside ONE scholarship, so the same student could be added (one by one or from
the same Excel file) to any number of scholarships, e.g. TDP and LANDBANK, although both forbid it.

## Rule (owner, 2026-12-03)
A person who HOLDS a scholarship (scholar row Active or Inactive; Terminated holds nothing) cannot get another one,
unless BOTH hold:
1. neither scholarship's official rules ban the other's kind, and
2. at least one of them EXPLICITLY allows the other's kind (silence is not permission).

The same person = the same account, the same e-mail (row or account, any case) or the same DNSC student number.

## What the sources say (docs/sources/, read 2026-12-03)
| Scholarship | Other scholarships | Source |
|---|---|---|
| BPMSP | No national government-funded one; **private HEI, LGU, LUC, private-organisation and one-time grants explicitly allowed** | JMC Sec. 3.7, 8.14 |
| TDP | No other national government-funded aid (Free Higher Education + one-time grants exempt) | Revised TDP Guidelines 2026, Sec. 4.9 |
| TES | No TDP, CHED scholarship or other national aid (one-time grants exempt) | Revised TES Guidelines 2026, Sec. 7.A.5 |
| CMSP | No national government-funded scholarship incl. TES / TDP (one-time grants exempt) | CMO 13 s. 2025, Sec. 5.6 |
| CoScho | Not enjoying any national government-funded scholarship | CHED CoScho call 2026-2027 |
| GrabScholar | No other scholarship or educational assistance of any kind | GrabScholar SY 2026-2030 |
| LANDBANK ILP | No other financial assistance, grant or scholarship | DNSC call for the ILP 2026 |
| DNSC ×4, DOST-SEI, CLFI, BFAR FSP | Nothing published either way | — |

Result: the only pair that may be held together is **BPMSP + CLFI** (BPMSP explicitly allows private grants; CLFI
does not ban it; GrabScholar bans everything). Every other pair is refused.

## Added
- `app/Services/Provider/ScholarshipCombinations.php` — `KINDS` (school / national_government / private), `FORBIDS`,
  `ALLOWS` (each with its source), `canCombine()`, `conflict()` / `conflictForScholar()`, `message()`.
  A new slug falls back to its sector for its kind and allows nothing until a source is added.
- `tests/Feature/ScholarshipCombinationTest.php` (8 tests): the allowed-pair matrix, Add refused by e-mail and by
  student number, the allowed pair still works and a third scholarship is checked against both, Terminated does not
  count but reinstating is checked, Inactive still counts, the same file imported by two providers, an import that adds
  only the allowed rows, a new student number / e-mail that would join a conflicting scholar.

## Changed
- `ProviderScholarRosterController::store()` — refuses the add (error under Student number) before any account is made.
- `ScholarRoster::import()` — a conflicting row is skipped with "Row N: … already holds X, which cannot be held together with Y: …".
- `ProviderScholarController::status()` — reinstating a Terminated scholar is refused while they hold a conflicting scholarship.
- `ProviderScholarController::update()` (School card) — a CHANGED student number that belongs to a conflicting holder
  is refused; an unchanged number is never re-checked, so older rows can still be saved.
- `ScholarEmailChange::problem()` — a new e-mail that belongs to a conflicting holder (e.g. an older roster row with no
  account) is refused.
- `tests/Feature/ScholarAccountTest.php` — "an existing scholar account gets the extra scholarship" now links CLFI +
  BPMSP (TDP + BPMSP is refused now).
- No migration, no database change, no view change (errors use the existing flash / field error places).

## Note
- The provider's message names the other scholarship's short code (e.g. "already holds TDP"), nothing else about it,
  so the provider can ask the student to choose.
- The student matching form already applies the same "no other scholarship" rules (`existing_assistance`).
  It does not forbid a DNSC grant for BPMSP / CMSP / TES / TDP / CoScho, but the roster now refuses DNSC + those,
  because no source explicitly allows it. Add `'school'` to `ALLOWS` for a scholarship only with its official source.
- Live database checked (read-only) on 2026-12-03: 0 people already hold a conflicting pair.

## Verified
- php artisan test → 362/362 passing; Pint clean.
