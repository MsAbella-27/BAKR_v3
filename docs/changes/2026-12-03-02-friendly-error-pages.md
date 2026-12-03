# 2026-12-03 — Friendly error pages

**Roadmap item(s):** polish / robustness (no roadmap entry)

Before: only `errors/403` and `errors/database` existed; every other HTTP error showed Laravel's bare page
(e.g. a CHED provider opening a DOST scholar got a plain "404 | NOT FOUND").

## Added
- `app/Support/PortalHome.php` — role → portal home route, button label, sign-out route, login route, account label in ONE place; `currentRole()` never throws (auth may be what failed); `loginRouteFor($request)`.
- `app/Support/ErrorPages.php` — plain message per status (`MESSAGES`), `json()` swaps the technical JSON "message" ("No query results for model …", "CSRF token mismatch.", "Too Many Attempts.") for a readable one, `retryAfter()`, `retryUrl()` / `backUrl()` (same-host Referer only, no session).
- `resources/views/errors/page.blade.php` — shared card on `layouts.app` (icon, heading, message, actions, portal button, optional Sign out via the shared signout-dialog, "Back to home", "Error NNN").
- `errors/404` (never says whether a record exists or whose it is), `405`, `413` ("a smaller file"; each document shows its own limit), `419` (Reload and try again → the page the form came from; signed-out visitors also get their portal's login), `429` (shows the Retry-After seconds).
- `errors/standalone.blade.php` + `errors/500`, `errors/503` (maintenance: "BAKR is being updated") — no layout, auth, session or database; same look as `errors/database` (`bakr-error.css`). The exception message is never shown.
- `public/css/bakr-error-page.css` — the card, built from the role tokens (light + dark); one dark rule in `bakr-dark.css`.
- `tests/Feature/ErrorPagesTest.php` — 10 tests: CHED → DOST scholar 404 (friendly, provider.dashboard link, no scholar name), guest 404, 419 with CSRF on, 429 after the login limit, JSON 404, 405, 500 hides the exception (page + JSON), PDO routing (database unreachable → DatabaseStatus 503 page / JSON; other SQL errors → 500 page, no SQL), 503 maintenance, 413 page + JSON.

## Changed
- `resources/views/errors/403.blade.php` — now on the shared card; role logic from `PortalHome` (same texts, same tests).
- `bootstrap/app.php` — `Exceptions::respond()` → `ErrorPages::json()` (JSON answers keep JSON, readable message; database-off 503 untouched); `redirectUsersTo` uses `PortalHome::url()`.
- `app/Http/Controllers/AppStartController.php` — uses `PortalHome::route()`.
- `public/css/bakr-error.css` — `.bk-error-icon.is-info`, `.bk-error-btn.is-ghost`, `.bk-error-code` for 500 / 503.
- `errors/database.blade.php` and `App\Support\DatabaseStatus` — unchanged. PDO connection failures still go through `DatabaseStatus` first; other PDO / SQL errors are a 500 on the new page.

## Verified
- php artisan test → 350/350 passing
- vendor/bin/pint → clean

## Follow-ups
- Look at the pages in a browser at phone width, light and dark (not done this session).
