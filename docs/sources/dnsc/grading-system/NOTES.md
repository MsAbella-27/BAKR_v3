# DNSC — Grading system (rating → numerical equivalent)

- **Issuer:** Davao del Norte State College, Student Handbook
- **Page:** page 43 of the handbook flip-book: https://heyzine.com/flip-book/3e4ba4ddb0.html#page/43
- **Given by:** the owner, 2026-12-05, as a screenshot of the table (`handbook-p43-grading-table.png` in this folder).
  The flip-book pages are images, so the table was transcribed from that screenshot, not read automatically.
- **Used for:** `ApplicationSchema::DNSC_SCALE` (1.0–5.0 GWA → percent for the scholarship rules) and
  `ApplicationSchema::DNSC_GRADING_NOTE` (the (i) note of the matching form's "Latest college GWA" question).

## The table
| Rating | Numerical equivalent | BAKR uses (lowest of the band) |
|---|---|---|
| 1.0 | 98–100 | 98 |
| 1.25 | 95–97 | 95 |
| 1.5 | 92–94 | 92 |
| 1.75 | 89–91 | 89 |
| 2.0 | 86–88 | 86 |
| 2.25 | 83–85 | 83 |
| 2.5 | 80–82 | 80 |
| 2.75 | 77–79 | 77 |
| 3.0 | 75–76 | 75 |
| 5.0 | 74 and below | 60 (no lower end published; the lowest percentage the form ever accepted) |

## How BAKR reads it
- The **lowest** number of each band is used, so a GWA is never counted higher than it is.
- A GWA between two ratings (an average, e.g. 1.63) is placed proportionally between their numbers.
- Before 2026-12-05 BAKR used a table about one step lower (1.25 → 94, 1.75 → 88, 2.0 → 85, 2.5 → 79). Every
  current matching form was matched again with this table on 2026-12-05.
