# 2026-12-03 — Even card rows everywhere + Deactivate confirmation + dangerous actions apart

## 1. Even card rows (owner)

**Asked:** cards side by side (first: Scholars › View profile) had different heights and left gaps; on desktop they
should share one height. Owner's idea: a card with too much content scrolls inside.

**How:** every two-column card grid now uses `align-items: stretch`. From 1200px the grid rows are
`grid-auto-rows: fit-content(var(--dash-card-cap))` (36rem) and the read-only cards are scroll containers
(`overflow-y: auto`, `scrollbar-gutter: stable`, thin scrollbar). A scroll container's minimum height is 0, so a
long read-only card stops at the cap and scrolls; a card with input fields (or a provider card being edited) is
not a scroll container, so it sets the row height and its neighbour stretches to match. No form ever scrolls.
Tested in headless Chrome: short pairs match, long ones scroll, forms are never cut.

| Grid | Where | Capped (scrolls inside) |
|---|---|---|
| `.dash-split` (bakr-dashboard.css) | admin Overview, provider Overview / Requirements / Add scholars, scholar Overview | cards without inputs |
| `.sp-grid` (bakr-provider.css) | provider › scholar profile | cards not `.is-editing` |
| `.sp-grid-2` (student-portal.css) | student Profile / version page | `.sp-card`; the dashboard (photo card `.sd-ai`, overflow hidden) only stretches |
| `.sp-prof-parts` (student-portal.css) | student answers (Parts I–VII) | every part; was a two-column flow with ragged bottoms, now a grid |
| `.bk-msg-grid` (bakr-contact.css) | public Contact + About feedback | none (form + side panel); the side panel's sticky was dropped |

**Exception:** Help pages (`.help-contact`): the message form stays sticky (`align-self: start`) because the
About + FAQ column is ~1,300px; stretching made the form a tall empty card.

Below 1200px nothing is capped (no scroll boxes inside a scrolling phone page); one-column layouts are unchanged.

## 2. Deactivate confirmation (admin › Accounts)

The browser `confirm()` (`form[data-confirm]`, handler removed from `bakr-dashboard.js`) is replaced by the
house red dialog `#confirm-deactivate` (same `.dash-confirm` as Terminate / Sign out), filled per row by
`public/js/bakr-admin-accounts.js`: name, e-mail, what happens for that role (student / scholar / provider),
"Nothing is deleted… signed out now". **Cancel takes the focus**, so Enter or a double tap never deactivates.
**Provider accounts** also need the tick box "I understand this locks the whole {provider} portal" (`required`;
Deactivate stays disabled until ticked). Without JavaScript / `<dialog>` the row's own form is sent, as before.
Reactivate needs no confirmation.

## 3. Dangerous actions apart from safe ones

New shared `.dash-danger-zone` (bakr-dashboard.css): its own line under a dashed rule. Used for admin
Deactivate (under "Send reset link"), provider Scholars list Terminate (under View profile / Mark inactive) and
the scholar profile's "Terminate scholarship" (after the safe status buttons and the note). In the stacked row
actions (`.pv-row-actions`) it keeps the buttons' width. The red confirmations stay the real safeguard.

## Files

- `public/css/bakr-dashboard.css`, `bakr-provider.css`, `student-portal.css`, `bakr-contact.css`, `bakr-admin.css`, `bakr-dark.css`
- `public/js/bakr-admin-accounts.js`, `public/js/bakr-dashboard.js`, `public/sw.js` (`bakr-v19`)
- `resources/views/admin/accounts.blade.php`, `provider/scholars/index.blade.php`, `provider/scholars/show.blade.php`
- `tests/Feature/AdminPortalTest.php` (dialog instead of `data-confirm`; new provider tick-box test). 363/363 pass.
- No database changes.
