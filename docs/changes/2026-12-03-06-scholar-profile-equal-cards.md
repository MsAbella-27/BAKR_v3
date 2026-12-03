# 2026-12-03 — Equal-height cards on the provider's scholar profile

**Asked (owner):** on Scholars › View profile, the cards side by side (School · Scholarship details, Personal · Contact, Maintaining documents · Stipend history) had different heights and left gaps. On desktop they should line up.

**Change:** `public/css/bakr-provider.css` — `.sp-grid` now uses `align-items: stretch` (was `start`), so the two cards in a row always share the row's height. Under 1200px the grid is still one column, so phones and tablets are unchanged.

`public/sw.js` — `VERSION` bumped to `bakr-v18` so installed apps fetch the new stylesheet.

No view, controller or test changes.
