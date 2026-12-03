# 2026-12-03 — Hosting BAKR on this PC with Tailscale Funnel

**Roadmap item(s):** owner's request: host BAKR with Tailscale.

Public address: **https://bakr.tailf14a62.ts.net** (Tailscale Funnel, machine `bakr`).
Path: internet → Tailscale Funnel (HTTPS, real certificate) → `http://127.0.0.1:8080` → XAMPP Apache → `public/`.

## Changed (outside the repo, on this PC)
- `C:\xampp\apache\conf\extra\httpd-xampp.conf` — Apache loads PHP **8.5 from `C:\PHP`** (`php8apache2_4.dll`, `PHPRC` / `PHPINIDir` = `C:/PHP`) instead of XAMPP's 8.2, which cannot run BAKR (needs 8.4.1+). Old lines kept, commented.
- `C:\xampp\apache\conf\extra\httpd-vhosts.conf` — `Listen 8080` + VirtualHost whose DocumentRoot is `C:/xampp/htdocs/BAKR_v1-main/public` (no directory listings; logs `logs/bakr-error.log`, `logs/bakr-access.log`).
- `C:\xampp\apache\bin\` — `libssl-3-x64.dll`, `libcrypto-3-x64.dll` (3.1.3 → 3.5.7), `nghttp2.dll`, `libssh2.dll` replaced by PHP 8.5's newer copies; otherwise `php_curl.dll` fails ("SSL_get0_group_name could not be located").
- `C:\xampp\apache\conf\ssl.crt\server.crt` + `ssl.key\server.key` — XAMPP's 1024-bit sample certificate replaced by a 2048-bit self-signed one (`CN=localhost`, 10 years); OpenSSL 3.5 refused the old one ("ee key too small") and Apache would not start.
- `C:\PHP\php.ini` — `upload_max_filesize` 2M → 12M, `post_max_size` 8M → 16M (maintaining documents allow up to 10 MB), `extension_dir = "C:/PHP/ext"`.
- Tailscale: `tailscale funnel --bg 8080` (was port 80 = all of `htdocs` public).
- `.env` (not in git): `APP_URL=https://bakr.tailf14a62.ts.net`, `APP_DEBUG=false`.

## Backups
- `C:\xampp\apache\conf\backup-bakr-2026-12-03\` (httpd.conf, httpd-xampp.conf, httpd-vhosts.conf, `ssl\` old certificate + key)
- `C:\xampp\apache\dll-backup-2026-12-03\` (Apache's original DLLs)
- `C:\PHP\php.ini.bak-2026-12-03`
- `.env` before: `%TEMP%\bakr-env-backup-2026-12-03`

## Verified
- Apache module: PHP 8.5.10, curl, OpenSSL 3.5.7, pdo_mysql, upload 12M.
- Through Funnel: home, about, scholarships, all four logins, privacy, CSS / JS / manifest / sw.js = 200; unknown page = friendly 404; `/.env` = 403; asset links are `https://` (Tailscale sends the forwarded proto; no code change needed).

## Follow-ups
- BAKR is online only while this PC, XAMPP Apache + MySQL and Tailscale run; set Windows sleep to Never while hosting.
- Other `htdocs` projects and phpMyAdmin now run on PHP 8.5 too (deprecation warnings possible).
- Consider `SESSION_SECURE_COOKIE=true` in `.env` (cookies only over HTTPS).
- Change the placeholder provider / admin passwords before sharing the link.

## Later the same day: "BAKR is unreachable", then fine again
- **Cause:** Apache on Windows runs requests as threads of one process, and Laravel reading `.env` per request is not
  thread-safe there: under parallel requests one request sometimes saw no `APP_KEY` (`MissingAppKeyException`,
  `logs/bakr-error.log` 16:58), crashed after sending headers, and the browser got a broken answer, which the
  service worker shows as `offline.html` ("BAKR is unreachable"). The next reload worked.
- **Fix:** `php artisan config:cache` (Laravel no longer reads `.env` per request). 60 parallel requests: all 200.
  **After every `.env` change run `php artisan config:cache` again** (`config:clear` alone turns the fix off).
- **Test safety:** `phpunit.xml` sets `APP_CONFIG_CACHE` to a file that never exists, so tests never load the cached
  live config (MySQL) — otherwise `RefreshDatabase` would wipe the real `bakr` database. Verified: tests use SQLite
  with `config.php` present; 350/350 pass.
- `bootstrap/app.php` `env('TRUSTED_PROXIES')` runs before config loads, so with the cache it always takes its default
  `127.0.0.1,::1` (correct for Tailscale on this PC).
- Funnel had also been switched back to port 80 once (showed the `htdocs` "Index of /" list); reset to 8080.
