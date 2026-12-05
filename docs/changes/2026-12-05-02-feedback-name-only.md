# 2026-12-05 — About feedback: name only (optional), no e-mail, no reply

**Owner's request:** the About-page feedback form asks no e-mail, only a name, and the name is optional; without a
name the feedback is saved as "Anonymous001", "Anonymous002", … On Admin › Messages, feedback (the cards with the
public-site approval) has no "Reply by e-mail". Nothing else changes.

## Changed
- `database/migrations/2026_12_05_000001_make_contact_message_email_nullable.php` — `contact_messages.email` nullable
  (ran on the live MySQL DB the same day). Contact page and Help forms still require an e-mail (their requests are unchanged).
- `app/Http/Requests/SiteFeedbackRequest.php` — `name` nullable (max 80), no `email` rule.
- `app/Models/ContactMessage.php` — `nextAnonymousName()`: next number after the highest "AnonymousNNN" already used.
- `app/Http/Controllers/AboutController.php` — empty name → `nextAnonymousName()`; e-mail always stored as null.
- `resources/views/partials/about/feedback.blade.php` — one optional name field (still pre-filled for signed-in users),
  no e-mail field; texts no longer mention replying by e-mail.
- `app/Mail/ContactMessageReceived.php` + `emails/contact-message` — no Reply-To / no "<e-mail>" when there is none.
- `resources/views/admin/messages.blade.php` — feedback cards: no mailto link, no "Reply by e-mail" form
  (Mark handled, Show on / Hide from public site unchanged). `AdminController::replyMessage` refuses feedback too.
- `resources/views/privacy.blade.php` + `config/bakr.php` `privacy_updated` 2026-12-05 — About feedback collects no e-mail.

## Not changed
- The Contact page's "Feedback or suggestion" topic still asks for an e-mail (it is a different form) and **keeps its
  reply** (owner, same day): Admin › Messages shows "Reply by e-mail" for every message WITH an e-mail, so only
  About-page feedback (saved without one) has no reply. Older About feedback saved before this change still has an
  e-mail, so it still shows the reply (5 feedback rows with an e-mail on the live DB on 2026-12-05).

## Verified
- `php artisan test` → 366/366 pass (new: `AboutPageTest` no e-mail + optional name, Anonymous numbering;
  `AdminPortalTest` feedback has no reply but can be approved).
- Live: `php artisan migrate --force`, `config:cache`; /about loads, no e-mail field (screenshot checked).
