# BAKR Reviewer: know the system, the database, and the questions

Read this top to bottom once, then use the **memory hooks** (🧠) to review.

---

## Part 1. What to read, and in what order

| # | File | Why read it | Time |
|---|---|---|---|
| 1 | `docs/BAKR-Reviewer.md` (this file) | The big picture, the database, likely questions | 30 min |
| 2 | `README.md` | Full system description | 20 min |
| 3 | `docs/BAKR-File-Guide.docx` | What each folder/file is for | 20 min |
| 4 | `docs/BAKR-Code-Explained-Part1…7.docx` | The code explained, part by part | Read 1 part a day |
| 5 | `docs/presentation/BAKR-presentation-script.docx` | What you'll say during the defense | 15 min |
| 6 | `config/scholarships.php` | The 14 scholarships and their rules (the heart of matching) | Skim |
| 7 | `app/Matching/RuleEvaluator.php` | How a rule becomes "Eligible / Not eligible" | Skim |
| 8 | `routes/web.php` | Every page and who can open it | Skim |
| 9 | `database/migrations/` | How each table was built | Skim |

> 🧠 **"R-F-C-P"**: **R**eviewer → **F**ile guide → **C**ode explained → **P**resentation script.

---

## Part 2. The system in one breath

**BAKR** = **DNSC Scholarship Matching and Monitoring System**.

It does **two jobs**:

1. **MATCHING** (for students who *want* a scholarship)
   A student fills in **one matching form** → BAKR checks it against **14 scholarships** → shows
   **Eligible / Nearly eligible / Needs more information / Not eligible**.
2. **MONITORING** (for scholars who *already have* a scholarship)
   The provider adds their scholars → scholars upload **maintaining documents** each semester →
   the provider approves them and **releases stipends**.

> 🧠 **"Find it, then Keep it."** Matching = find a scholarship. Monitoring = keep it.

### The 4 users (roles)

| Role | Logs in at | What they do |
|---|---|---|
| **Student** | `/studentLogin` | Registers, fills in the matching form, sees matches |
| **Scholar** | `/scholarLogin` | Account made by the provider; uploads documents, sees stipends |
| **Provider** | `/providerLogin` | CHED, DOST, LANDBANK, BFAR, DNSC, Cebuana, Grab: manages its scholars |
| **Admin** | `/adminLogin` | One account: analytics, accounts, messages |

> 🧠 **"S-S-P-A"**: **S**tudent finds, **S**cholar keeps, **P**rovider manages, **A**dmin watches.

### Hybrid matching (the key feature)

```
Matching form ─► RULE ENGINE (published hard limits) ─► rule_status
                     │
                     └─► GEMINI AI (reviews the de-identified form) ─► ai_status
                                                                     │
               Shown status = the STRICTER of the two  ◄─────────────┘
```

- The **rule engine** checks numbers the provider published (GWA, income cap, program, year level).
- The **AI** reads the whole form and can only make a result **stricter**, never pass a failed rule.
- The AI never sees the name, e-mail, mobile, address or exact birth date (**de-identified**).
- No AI key? Rule results only.

> 🧠 **"Rules decide, AI double-checks, the stricter wins."**

### Tech stack

| Part | What |
|---|---|
| Language / framework | PHP 8.5, **Laravel 13** (MVC) |
| Database | **MySQL** (`bakr`) through **XAMPP** |
| Front end | Blade templates, Bootstrap 5, plain CSS/JS (no Node, no Vite) |
| AI | Google **Gemini** |
| Mail | Gmail SMTP |
| Hosting | This PC via Apache + Tailscale Funnel (HTTPS) |
| Extra | Installable app (PWA), light/dark theme |

> 🧠 **MVC** = **M**odel (table) → **C**ontroller (logic) → **V**iew (page).

---

## Part 3. The database

### Where is the data stored?

| What | Where |
|---|---|
| All records | MySQL database **`bakr`** (open with phpMyAdmin: `http://localhost/phpmyadmin`) |
| Uploaded documents (PDF/JPG/PNG) | `storage/app/private/scholar-requirements/{scholar id}/` (private, not web-reachable; the table only keeps the **path**) |
| Matching form answers | Table `scholarship_applications`, column `answers`, **encrypted** with `APP_KEY` from `.env` |
| Passwords | Table `users`, **hashed** (bcrypt), never readable |
| Logins / sessions, cache | Tables `sessions`, `cache` (database driver) |
| Scholarship master list | `config/scholarships.php` → copied into the `scholarships` table |
| Campuses + programs | `config/dnsc_campuses.php` → copied into `campuses`, `programs` |
| Error/mail logs | `storage/logs/laravel.log` |
| Tests | Separate SQLite in-memory database (does not touch real data) |

> 🧠 **"Rows in MySQL, Files in storage, Secrets in .env."**

### The tables, in 4 groups

> 🧠 **"A-M-M-S"**: **A**ccounts, **M**atching, **M**onitoring, **S**upport.

**A. Accounts**
- `users`: every login. `role` = student / scholar / provider / admin. `status` = active / inactive. `provider_key` (only providers, e.g. `ched`).
- `password_reset_tokens`, `sessions`: Laravel login helpers.

**B. Matching**
- `campuses` → `programs`: DNSC campus and the programs it offers.
- `scholarships`: the 14 scholarships (rules, benefits, documents, application dates).
- `scholarship_applications`: a student's matching form answers. **Versioned**: each new submit with changed answers = new row; `is_current` marks the latest.
- `scholarship_matches`: the **result** for one form × one scholarship (status, rule_status, ai_status, explanation).
- `student_consents`: the student agreed to the Data Privacy notice.

**C. Monitoring**
- `scholars`: a person holding a scholarship (Scholar ID, name, student no., campus, program, status Active / Inactive / Terminated).
- `scholarship_deadlines`: per scholarship × semester, the due date of maintaining documents.
- `scholar_requirements`: the documents a scholar must send each semester (status, file path, due date).
- `stipend_disbursements`: stipend per scholar × semester (or month): pending / released.
- `scholar_messages`: scholar → provider correction requests + the reply.
- `scholarship_revisions`: history of every provider edit to a scholarship (before / after).

**D. Support**
- `contact_messages`: Contact page messages and star-rating feedback.
- `notifications`: updates shown to scholars ("Your document was approved").
- `cache`, `cache_locks`: Laravel internals.
- `provider_applications`: **old, unused** (kept only for old rows).

### Relationships (the ERD)

```mermaid
erDiagram
    users ||--o{ scholarship_applications : "fills in"
    users ||--o{ student_consents : "agrees"
    scholarship_applications ||--o{ scholarship_matches : "has results"
    scholarships ||--o{ scholarship_matches : "is matched in"

    campuses ||--o{ programs : "offers"

    users |o--o{ scholars : "may own (nullable)"
    scholarships ||--o{ scholars : "holds"
    scholars ||--o{ scholar_requirements : "must submit"
    scholars ||--o{ stipend_disbursements : "receives"
    scholars ||--o{ scholar_messages : "sends"
    scholarships ||--o{ scholarship_deadlines : "sets per semester"
    scholarships ||--o{ scholarship_revisions : "edit history"
    users ||--o{ scholarship_revisions : "edited by"
```

In words (memorise these 6 lines):

1. **One user → many matching forms** (versions). One form → many matches.
2. **`scholarship_matches` is the bridge** between a form and a scholarship (many-to-many).
3. **One scholarship → many scholars.** A scholar row = one person × one scholarship.
4. **One scholar → many requirements, many stipends, many messages.**
5. **One campus → many programs.**
6. **Provider ↔ scholarship** is NOT a foreign key: it is `users.provider_key` + the `slugs` list in `config/providers.php`.

> 🧠 **"User Fills, Form Matches, Scholarship Holds, Scholar Submits-Receives-Sends."**

### Keys and rules worth knowing

| Rule | Meaning |
|---|---|
| `scholars.user_id` is **nullable** | A provider can add a scholar from the roster before the person has an account |
| `cascadeOnDelete` | Delete a scholar → their requirements, stipends, messages go too |
| `nullOnDelete` | Delete a staff user → "recorded_by" / "set_by" just becomes empty, the record stays |
| Unique (application, scholarship) on matches | One result per form per scholarship |
| Unique (scholar, semester, name) on requirements | No duplicate document per semester |
| Unique (scholarship, semester) on deadlines | One deadline per scholarship per semester |
| Encrypted `answers` | Changing `APP_KEY` makes old answers unreadable: never change it |

> 🧠 **Cascade = "children die with parent". Null = "children stay, link becomes empty".**

### Normalisation in one line
Each fact lives in one place: campuses/programs separate from students, results separate from answers,
scholarships separate from scholars. JSON columns (`rules`, `benefits`, `checks`) are used where the
shape differs per scholarship.

---

## Part 4. The main flows (say them as stories)

**Student flow**: Register → fill in matching form → agree to privacy → Submit → rule check saved →
AI reviews in the background → "Your matches are being prepared" → results appear.

**Scholar flow**: Provider adds scholar → BAKR creates account + e-mails a temporary password →
scholar must change password → uploads documents → provider approves → provider releases stipend.

**Stipend rule**: a stipend can be **Released** only when every required document for that semester is **approved**.

**Status rule**: Active → **Inactive** (automatic when a required document is late; manual for DNSC) → **Terminated** (only by the provider; can be reinstated).

> 🧠 **"Add → Account → Upload → Approve → Release."**

---

## Part 5. Questions you will likely be asked (with short answers)

### About the system
1. **What is BAKR?** A web system for DNSC students that matches them to 14 scholarships and helps providers monitor their scholars.
2. **What problem does it solve?** Students don't know which scholarships fit them; providers track documents and stipends by hand.
3. **Who are the users?** Student, Scholar, Provider, Admin.
4. **Difference between student and scholar?** A student is *looking* for a scholarship; a scholar *already has* one. Separate accounts.
5. **Why can't the provider add a new scholarship?** The 14 come from official sources in config; providers only edit their own.
6. **How many scholarships, and where do they come from?** 14, from official provider pages (saved in `docs/sources/`).
7. **Can students apply through BAKR?** No. BAKR shows matches; students apply directly with the provider.

### About matching
8. **How does matching work?** Rule engine checks published limits, then Gemini AI reviews; the stricter result is shown.
9. **What if the AI is wrong?** It can only lower a result, never pass someone who failed a rule.
10. **What if the AI is down?** The rule results are shown; AI status = failed/off.
11. **Why words instead of percentages?** Percentages look like a chance of winning; words are clearer and honest.
12. **What does "Needs more information" mean?** A required answer is missing or "unsure".
13. **What does "Nearly eligible" mean?** Something must still be confirmed with the provider, or a soft requirement is not met.
14. **What if the provider changes a rule?** All current forms are re-matched automatically.
15. **Why one form for all scholarships?** The student answers once; every rule reads from the same answers.

### About the database
16. **What database do you use?** MySQL, through XAMPP.
17. **How many tables, and the main ones?** About 20; main: users, scholarships, scholarship_applications, scholarship_matches, scholars, scholar_requirements, stipend_disbursements.
18. **Explain the relationship between applications and scholarships.** Many-to-many through `scholarship_matches`.
19. **Why is `scholars.user_id` nullable?** Roster scholars may be added before they have an account.
20. **Where are uploaded files stored?** Private folder `storage/app/private/scholar-requirements/`; the table stores the path.
21. **Why keep old versions of the form?** Answer history: the student can view old answers and reuse them.
22. **What happens when a scholar is deleted?** Their requirements, stipends and messages are deleted too (cascade).
23. **Why JSON columns?** Each scholarship has a different set of rules/benefits.
24. **Is the data backed up?** Through phpMyAdmin/mysqldump export (say what your team actually does).

### About security and privacy
25. **How are passwords stored?** Hashed (bcrypt), never readable, not even by the admin.
26. **How do you protect student answers?** Encrypted in the database; only the owner sees them.
27. **What data goes to the AI?** De-identified only: no name, e-mail, mobile, address, exact birthday.
28. **What law do you follow?** Data Privacy Act of 2012 (RA 10173); consent before every submit; Privacy Policy page.
29. **Can a student see another student's data?** No. Every query is limited to the logged-in user's ID.
30. **Can a provider see another provider's scholars?** No. `ProviderScope` limits everything to their `provider_key`.
31. **What stops brute-force login?** Rate limit: 6 tries per minute.
32. **What if the database is down?** A friendly "Server error / Try again" page.

### About design and testing
33. **Why Laravel?** Built-in login, security, database tools (migrations), MVC, big community.
34. **How did you test it?** 363 automated tests (PHPUnit), all passing, plus manual checks on phone and desktop.
35. **Does it work on phones?** Yes, responsive; it also installs as an app (PWA).
36. **What are the limitations?** Depends on official info being up to date; AI free tier; hosted on one PC.
37. **Future plans?** See `docs/ROADMAP.md` (real server hosting, more scholarships, paid AI tier).

### Tricky "why" questions
38. **Why not let the AI decide alone?** AI can make mistakes; published limits must be exact.
39. **Why doesn't the form ask sex, civil status, parents' jobs?** No scholarship rule uses them (data minimisation).
40. **Why can't a stipend be released early?** All required documents of the semester must be approved first.
41. **Why can't a person hold two scholarships?** Most providers forbid it; only allowed pairs (BPMSP + CLFI) pass.
42. **Who created the admin account?** Seeded from `.env` (`AdminAccountSeeder`), no sign-up page.

> 🧠 Answer pattern for any question: **"What it is → Why we did it → Where it is in the system."**

---

## Part 6. What each folder is for

Think of BAKR as a **restaurant**:

| Folder | Restaurant | What it really is | Example in BAKR |
|---|---|---|---|
| `app/` | The **kitchen** | All the PHP logic (the brain) | Matching, logins, saving data |
| `config/` | The **recipe book / settings** | Settings and fixed lists the system reads | `scholarships.php` (the 14 scholarships + rules), `providers.php` (CHED, DOST…), `dnsc_campuses.php` |
| `routes/` | The **menu** | Which URL opens which page, and who may open it | `web.php`: `/studentLogin`, `/provider/scholars` |
| `resources/views/` | The **plates** (what customers see) | The pages (Blade templates = HTML + data) | `about.blade.php`, `student/`, `provider/` |
| `public/` | The **dining area / front door** | The ONLY folder the internet can reach | `css/`, `js/`, `images/`, `index.php`, `manifest.json` |
| `database/` | The **storeroom plan** | How the tables are built + starting data | `migrations/` (build tables), `seeders/` (fill in scholarships, accounts) |
| `storage/` | The **back storage room** | Files the system makes or receives | `app/private/` (uploaded documents), `logs/laravel.log` (errors, test mails) |
| `tests/` | The **food inspector** | Automated checks that everything works | `Feature/` (whole pages), `Unit/` (small parts) |
| `bootstrap/` | The **opening routine** | Starts Laravel, sets middleware and error handling | `app.php` |
| `vendor/` | **Bought ingredients** | Laravel and other libraries (installed by Composer, never edit) | `laravel/framework` |
| `docs/` | The **office files** | Your paper, presentation, notes, official sources | `sources/`, `paper/`, this reviewer |

> 🧠 **"A-C-R-R-P-D-S-T"**: **A**pp thinks, **C**onfig remembers, **R**outes direct, **R**esources show, **P**ublic opens, **D**atabase builds, **S**torage keeps, **T**ests check.

### Inside `app/` (the kitchen stations)

| Folder | What it does |
|---|---|
| `Http/Controllers/` | Receives a request, calls the logic, returns a page (one per portal: Student, Scholar, Provider, Admin) |
| `Http/Middleware/` | Guards at the door: checks role, password changed, database reachable, security headers |
| `Http/Requests/` | Validates forms before saving (e.g. the matching form) |
| `Models/` | One class per table (`User`, `Scholarship`, `Scholar`…); how PHP talks to the database |
| `Matching/` | **The core**: the matching form's questions (`ApplicationSchema`) and the rule engine (`RuleEvaluator`) |
| `Ai/` | Talks to Gemini; removes personal data first (`MatchProfile`) |
| `Services/` | Bigger jobs: save a form and match it, run the AI, provider limits (`ProviderScope`) |
| `Mail/` | E-mails BAKR sends (login details, contact message) |
| `Notifications/` | Updates shown to scholars |
| `Support/` | Small helpers (names, semesters, Excel reader) |
| `Console/` | Commands you type, e.g. `php artisan bakr:sync-scholarship` |
| `Providers/` | Laravel start-up settings for the app |

### Important files in the main folder

| File | What it is |
|---|---|
| `.env` | **Secrets and settings**: database password, mail password, AI key, `APP_KEY`. Never shared, never in git |
| `.htaccess` | Blocks everything outside `public/` from the web |
| `artisan` | Laravel's command tool (`php artisan migrate`, `php artisan test`) |
| `composer.json` | List of PHP libraries the project needs (fills `vendor/`) |
| `phpunit.xml` | Settings for the tests |
| `CLAUDE.md`, `README.md` | Notes about the project |

### How the folders work together (one request)

```
Browser ─► public/index.php ─► routes/web.php ─► app/Http/Middleware (role check)
        ─► app/Http/Controllers ─► app/Models ⇄ MySQL (database)
        ─► resources/views (page) ─► Browser   (CSS/JS/images from public/)
```

> 🧠 **"Door → Menu → Guard → Waiter → Storeroom → Plate."**

---

## Part 7. Routes and middleware

### Routes = the address book

A **route** says: *"When someone opens this URL with this method, run this controller."*
All of BAKR's routes are in **one file: `routes/web.php`** (about **100 routes**).

```
Route::get('about', [AboutController::class, 'show'])->name('about');
        │     │              │                 │              │
     method  URL         controller          function     nickname used in views: route('about')
```

**The 5 methods (verbs)**

| Method | Meaning | BAKR example |
|---|---|---|
| **GET** | Open / read a page | `GET /student/results` = see my matches |
| **POST** | Send / create something | `POST /studentLogin` = log in, `POST /contact` = send a message |
| **PUT** | Replace / save a whole thing | `PUT /provider/scholarships/{id}` = save a scholarship section |
| **PATCH** | Change one part | `PATCH /provider/scholars/{id}/status` = terminate / reinstate |
| **DELETE** | Remove | `DELETE /provider/scholars/{id}/email` = cancel an e-mail change |

> 🧠 **"Get reads, Post sends, Put saves, Patch tweaks, Delete removes."**

**Why routes have names:** views use `route('student.results')` instead of typing the URL. If the URL changes, only `web.php` changes.

**`{scholar}`, `{match}`** in a URL = a changing value (the record's ID). `whereNumber('scholar')` makes sure it is a number only.

### The route groups (one group per portal)

`routes/web.php` is arranged top to bottom like this:

| # | Group | URL starts with | Guarded by | Pages |
|---|---|---|---|---|
| 1 | **Public** | `/` | nothing (anyone) | Home, About, Contact, Privacy, Scholarships, Find my matches |
| 2 | **Login pages** | `/studentLogin`, `/scholarLogin`, `/providerLogin`, `/adminLogin` | `guest` | Log in, register, forgot password |
| 3 | **Student portal** | `/student/…` | `auth` + `role:student` + `password.changed` | Dashboard, results, profile, matching form, help |
| 4 | **Scholar portal** | `/scholar/…` | `auth` + `role:scholar` + `password.changed` | Overview, my scholarship, requirements (upload), profile, settings |
| 5 | **Provider portal** | `/provider/…` | `auth` + `role:provider` (+ `provider.feature` for some pages) | Dashboard, scholars, disbursements, requirements, my scholarships, messages |
| 6 | **Admin portal** | `/admin/…` | `auth` + `role:admin` | Overview, analytics, accounts, scholarships, messages |

> 🧠 **"Public, Guest, then the 4 portals: S-S-P-A"**, same order as the roles.

### Middleware = the security guards at the door

**Middleware** runs **before** the controller. It checks the request and either lets it pass or stops it
(redirect to login, error 403, etc.). Think of guards in a building: each one checks one thing.

```
Request ─► [DB reachable?] ─► [session/CSRF] ─► [logged in?] ─► [right role?] ─► [password changed?] ─► Controller ─► [security headers] ─► Response
```

**BAKR's own middleware** (`app/Http/Middleware/`):

| Middleware | Nickname | What it checks | If it fails |
|---|---|---|---|
| `EnsureDatabaseIsReachable` | (every page, runs first) | Is MySQL running? | Friendly "Server error / Try again" page (503) |
| `RoleMiddleware` | `role:student` etc. | Is this user's role allowed here? Is the account still **active**? | 403 page; a deactivated account is signed out |
| `EnsurePasswordChanged` | `password.changed` | Did a new scholar change the temporary password? | Sent to the change-password page first |
| `ProviderFeature` | `provider.feature:requirements` | Does this provider have this optional page? (DNSC has no Disbursements / Requirements) | 404 page |
| `SecurityHeaders` | (every page, runs last) | Adds security headers: no framing, no file-type guessing, referrer and permission limits | (always runs) |

**Laravel's built-in middleware BAKR uses:**

| Middleware | What it does |
|---|---|
| `auth` | Must be logged in, else sent to the right login page (`/student/*` → `/studentLogin`, etc.) |
| `guest` | Must NOT be logged in (a logged-in user opening a login page goes to their own dashboard) |
| `throttle:6,1` | Rate limit: at most **6 tries per 1 minute** (stops password guessing and spam) |
| CSRF (`PreventRequestForgery`, called `VerifyCsrfToken` in older Laravel) | Every form must carry a secret token (`@csrf`) so other sites can't submit forms for you |
| Session / cookies | Remembers who is logged in |

**Rate limits in BAKR:**

| Action | Limit |
|---|---|
| Login | 6 per minute |
| Register | 10 per minute |
| Contact / Help message / feedback | 5 per 10 minutes |
| AI matching / explain all | 6 per minute |
| Explain one match | 12 per minute |
| Scholar document upload | 20 per minute |

> 🧠 **"Is the DB up? Are you in? Are you allowed? Did you change your password? Do you have this page?"**
> = DB-reachable → auth → role → password.changed → provider.feature.

**Where middleware is set up:** `bootstrap/app.php` gives the nicknames (`role`, `password.changed`, `provider.feature`),
adds `SecurityHeaders` and `EnsureDatabaseIsReachable` to every page, and says which login page a guest is sent to.

### One full example: a scholar uploads a document

1. Browser sends **POST** `/scholar/requirements/15/upload`.
2. `EnsureDatabaseIsReachable` → MySQL is up ✔
3. Session + CSRF token ✔
4. `auth` → logged in ✔
5. `role:scholar` → is a scholar and active ✔
6. `password.changed` → already changed the temporary password ✔
7. `throttle:20,1` → not too many uploads ✔
8. `ScholarRequirementController@upload` → checks requirement 15 belongs to **this** scholar, saves the file.
9. `SecurityHeaders` adds its headers → response sent.

### Possible questions

1. **What is a route?** A rule linking a URL + method to a controller function. All are in `routes/web.php`.
2. **What is middleware?** A filter that runs before the controller to check things (login, role, rate limit).
3. **Difference between `auth` and `role`?** `auth` = are you logged in; `role` = are you the right kind of user.
4. **What stops a student from opening `/provider/scholars`?** `role:provider` → 403 page.
5. **What stops a provider from seeing another provider's scholar by changing the ID in the URL?** Middleware only checks the role; the controller looks up the ID inside `ProviderScope` (only their own records), so a different ID gives 404.
6. **What is CSRF?** A hidden token in every form so another website can't send a form as you.
7. **What is throttle?** A limit on how many requests per minute, against password guessing and spam.
8. **GET vs POST?** GET opens/reads; POST sends data (forms). Passwords are always sent by POST.
9. **What happens if MySQL is off?** `EnsureDatabaseIsReachable` shows a friendly "Server error" page instead of technical errors.
10. **Why does a new scholar have to change their password first?** `password.changed` middleware; the first password was e-mailed, so it must be replaced.

---

## Part 8. Models and controllers

### MVC again, with BAKR words

| Letter | Part | Job | Folder | Restaurant |
|---|---|---|---|---|
| **M** | **Model** | Represents ONE table; reads and saves its rows | `app/Models/` | The **storeroom keeper** |
| **V** | **View** | The page the person sees | `resources/views/` | The **plate** |
| **C** | **Controller** | Gets the request, asks the models, picks the view | `app/Http/Controllers/` | The **waiter** |

> 🧠 **"Model = table, Controller = traffic, View = what you see."**
> One table → one model. One portal → a few controllers.

### Models: one class per table

A model lets PHP use a table without writing SQL. Example:
`Scholar::where('status', 'active')->get()` = `SELECT * FROM scholars WHERE status = 'active'`.
This is called **Eloquent ORM** (Object-Relational Mapping): rows become PHP objects.

BAKR has **14 models**, in the same 4 groups as the tables (**A-M-M-S**):

| Group | Model | Table | What it knows |
|---|---|---|---|
| **A** Accounts | `User` | `users` | Every login; role, status; password is **hashed** |
| **M** Matching | `Campus` | `campuses` | A DNSC campus |
|  | `Program` | `programs` | A program offered by a campus |
|  | `Scholarship` | `scholarships` | One of the 14 scholarships: rules, benefits, dates, short name, logo |
|  | `ScholarshipApplication` | `scholarship_applications` | A student's matching form; `answers` is **encrypted** |
|  | `ScholarshipMatch` | `scholarship_matches` | One result (Eligible…); `stricter()` merges rule + AI |
|  | `StudentConsent` | `student_consents` | The privacy agreement |
| **M** Monitoring | `Scholar` | `scholars` | A scholar; status, standing (Active/Inactive), `releaseBlocker()` |
|  | `ScholarRequirement` | `scholar_requirements` | One maintaining document; status, file, due date |
|  | `ScholarshipDeadline` | `scholarship_deadlines` | Due date per scholarship per semester |
|  | `StipendDisbursement` | `stipend_disbursements` | One stipend: pending / released |
|  | `ScholarMessage` | `scholar_messages` | A correction request + the provider's reply |
|  | `ScholarshipRevision` | `scholarship_revisions` | Before / after of a provider edit |
| **S** Support | `ContactMessage` | `contact_messages` | Contact messages and star feedback |

(The `notifications` table has no own model: Laravel's built-in notifications use it.)

**4 things a model does**

| Thing | Meaning | BAKR example |
|---|---|---|
| **Relationships** | How tables connect | `$scholar->requirements`, `$scholar->scholarship` |
| **Casts** | Convert a column automatically | `answers` → `encrypted:array`, `password` → `hashed`, `rules` → `array` (JSON) |
| **Fillable** | Which columns may be saved from a form (blocks hidden fields like `role`) | `role` is never fillable from input |
| **Helper methods** | Small business rules about one record | `Scholar::displayName()`, `Scholar::releaseBlocker()`, `ScholarshipMatch::stricter()`, `Scholarship::shortName()` |

**The relationships, written in code**

| Model | Relationship | Means |
|---|---|---|
| `Campus` | `hasMany(Program)` | a campus has many programs |
| `Program` | `belongsTo(Campus)` | a program belongs to one campus |
| `User` | `hasMany(Scholar)` | an account can hold scholar rows |
| `ScholarshipApplication` | `belongsTo(User)`, `hasMany(ScholarshipMatch)` | a form belongs to a student and has many results |
| `ScholarshipMatch` | `belongsTo(ScholarshipApplication)`, `belongsTo(Scholarship)` | the bridge between a form and a scholarship |
| `Scholarship` | `hasMany` matches, scholars, deadlines, revisions | |
| `Scholar` | `belongsTo` user + scholarship; `hasMany` requirements, disbursements, messages | |
| `ScholarRequirement`, `StipendDisbursement`, `ScholarMessage` | `belongsTo(Scholar)` | |

> 🧠 **"hasMany on the parent, belongsTo on the child."** The child table holds the foreign key (`scholar_id`).

### Controllers: the waiters

A controller is a class with **functions (actions)**; each route points to one action.
Rule in BAKR: controllers stay **thin**. Heavy logic lives in `app/Services/` and `app/Matching/`.

**28 controllers, by portal:**

| Portal | Controller | What it does |
|---|---|---|
| **Base** | `Controller` | Parent of all; has `sent()` (the green "Sent" modal) |
| **Public** | `AboutController` | About page stats + star feedback |
|  | `ContactController` | Contact page, saves + e-mails messages |
|  | `ScholarshipCatalogController` | Public Scholarships page |
|  | `FindMatchesController` | "Find a Scholarship" button: guest → register, student → form or results |
|  | `AppStartController` | Start page of the installed app |
| **Login** (`Auth/`) | `StudentAuthController` | Student register, login, logout |
|  | `ScholarAuthController` | Scholar login, logout (no sign-up) |
|  | `ProviderAuthController` | Provider login, logout |
|  | `AdminAuthController` | Admin login, logout |
|  | `StudentPasswordResetController` | "Forgot password?" for every role |
|  | `StudentPasswordChangeController` | Change password (students and scholars) |
| **Student** (`Student/`) | `StudentApplicationController` | Show / save the matching form, printable copy |
|  | `StudentDashboardController` | Dashboard, results, profile, answer history, runs the AI matcher |
|  | `StudentPortalController` | All scholarships (with my status) + Help |
| **Scholar** (`Scholar/`) | `ScholarPortalController` | Overview, my scholarship, requirements, profile, settings, help, correction requests |
|  | `ScholarRequirementController` | Upload + preview/download documents (own only) |
|  | `ScholarEmailConfirmController` | Confirms a new e-mail from the link |
| **Provider** (`Provider/`) | `ProviderController` | Parent of all provider controllers: gives `ProviderScope` + sidebar counts |
|  | `ProviderDashboardController` | Overview |
|  | `ProviderScholarController` | Scholar list + profile, edit per card, terminate / reinstate, e-mail change |
|  | `ProviderScholarRosterController` | Add scholar, Excel/CSV import, template, resend login |
|  | `ProviderRequirementController` | Review documents, set semester deadline |
|  | `ProviderDisbursementController` | Prepare and release stipends |
|  | `ProviderScholarshipController` | My scholarships, edit one section at a time |
|  | `ProviderMessageController` | Correction requests: reply, mark handled |
|  | `ProviderHelpController` | Help page + message |
| **Admin** (`Admin/`) | `AdminController` | Overview, analytics (+ Excel export), accounts, scholarships, messages (one controller: kept simple) |

> 🧠 **"Each portal has: a Login controller, a Main/Portal controller, and helpers for its special jobs."**

**The 4 steps every controller action follows**

1. **Receive** the request (and validated input).
2. **Ask** the models / services (always limited to the logged-in user or provider).
3. **Decide** the answer.
4. **Return** a view, a redirect, a file or JSON.

### One full example: a student submits the matching form

```
POST /student/application
  └─► StudentApplicationController@store
        ├─ ScholarshipApplicationRequest   validates every answer
        ├─ ScholarshipApplicationService   (Service) sanitize → new version if changed
        │     ├─ ScholarshipApplication     (Model) saves encrypted answers
        │     ├─ MatchingService + RuleEvaluator  (Matching) checks the 14 scholarships
        │     └─ ScholarshipMatch           (Model) saves 14 results, AI = pending
        └─ redirect → /student/results     (View: "Your matches are being prepared")
```

> 🧠 **"Request validates, Controller directs, Service works, Model saves, View shows."**

### Possible questions

1. **What is a model?** A PHP class for one table that reads and saves its rows (Eloquent ORM).
2. **What is a controller?** A class that receives a request, uses models/services, and returns a page.
3. **How many models / controllers?** 14 models, 28 controllers.
4. **Why not put all the logic in the controller?** Thin controllers are easier to test and reuse; the matching logic sits in `app/Matching/` and `app/Services/`.
5. **What is Eloquent?** Laravel's ORM: tables as classes, rows as objects, no hand-written SQL.
6. **Does Eloquent protect against SQL injection?** Yes, it uses prepared statements (parameter binding).
7. **What is `hasMany` / `belongsTo`?** Parent has many children / child belongs to one parent (holds the foreign key).
8. **What is a cast?** Automatic conversion: JSON → array, encrypted text → readable answers, password → hash.
9. **What is mass assignment / fillable?** Only listed columns can be saved from a form, so nobody can sneak in `role=admin`.
10. **Which controller handles the AI?** `StudentDashboardController@aiMatch`, which calls `AiMatchService` → `GeminiMatcher`.
11. **How does a provider controller know which scholars to show?** All provider controllers extend `ProviderController`, which uses `ProviderScope` (only that provider's scholarships).
12. **Why one AdminController?** The admin has few, simple pages; it was kept simple on purpose.

---

## Part 9. Services and the Matching folder (the real brain)

### Where they sit

```
Controller (waiter)  ─►  Service (chef)  ─►  Matching / Ai (special recipes)  ─►  Model (storeroom)
```

| Folder | Restaurant | Job |
|---|---|---|
| `app/Matching/` | The **secret recipe** | Pure PHP that decides Eligible / Not eligible. No pages, (almost) no database |
| `app/Ai/` | The **taste tester** | Talks to Gemini: builds the de-identified profile, sends it, checks the reply |
| `app/Services/` | The **chefs** | Bigger jobs that use several models: save a form and match it, run the AI, add scholars, release rules |
| `app/Support/` | The **kitchen tools** | Small helpers: semesters, names, Excel, error pages |

> 🧠 **"Controllers are thin, Services are thick, Matching is pure."**
> Why? The same logic is reused by many controllers, and pure code is easy to test (the `Unit` tests run without a database).

---

### A. `app/Matching/`: 6 classes, one pipeline

Memorise the pipeline as **"S-S-N-C-E-M"**: **S**chema → **S**anitize → **N**ormalize → **C**atalog → **E**valuate → **M**atch all.

| # | Class | Job | In simple words |
|---|---|---|---|
| 1 | `ApplicationSchema` | **Single source of truth** for the matching form: sections, questions, options, validation, labels, which questions apply (`when`), income brackets | "The list of questions" |
| 2 | `AnswerSanitizer` | Keeps only allowed answers; drops answers to questions that don't apply | "Throw away what doesn't belong" |
| 3 | `AnswerNormalizer` | Turns answers into **facts** the rules can compare (grade → percent, income bracket → min/max, birth date → age) | "Translate answers into numbers" |
| 4 | `ProgramCatalog` | Campus and program names, the program's field, which campus offers what | "Know DNSC's programs" |
| 5 | `RuleEvaluator` | Checks ONE scholarship's rules against the facts → status + score + checks | "The judge" |
| 6 | `MatchingService` | Runs `RuleEvaluator` for every scholarship | "Judge all 14" |

**Where the rules come from:** `config/scholarships.php`. Real example (CHED CMSP):

```
['key' => 'gwa',    'label' => 'Grade 12 GWA of at least 93%',  'type' => 'gte',        'fact' => 'shs_gwa_percent', 'value' => 93,     'required' => true]
['key' => 'income', 'label' => 'Income of ₱500,000 or less',     'type' => 'income_lte', 'fact' => 'income',          'value' => 500000, 'required' => true]
```

Read it as: *"the fact `shs_gwa_percent` must be **g**reater **t**han or **e**qual to 93, and it is required."*

**Rule types (12)**

| Type | Meaning | Example |
|---|---|---|
| `eq` | must equal | citizenship = Filipino |
| `in` / `not_in` | must be / must not be in a list | year level in [1, 2] |
| `gte` / `lte` | at least / at most | GWA ≥ 93 |
| `income_lte` | income at most | ≤ ₱500,000 |
| `contains_any` / `contains_none` | ticked at least one / none of | farmer/fisherfolk family |
| `maybe_in` | in a list, but some values need checking | |
| `program_in` | program in the provider's pass / maybe / not lists | DOST-SEI programs |
| `any_of` | at least one of several rules passes | GWA 95 **or** top 5 |
| `confirm` | no published number: "check with the provider" | slots available |

**One rule gives one result (5):** `pass` · `fail` · `unknown` (no answer) · `confirm` (ask the provider) · `na` (doesn't apply).

**All the rules give one status (4), checked in this order:**

| If… | Status |
|---|---|
| any **required** rule **fails** | **Not eligible** |
| a **required** rule is **unknown** | **Needs more information** |
| a required **confirm**, or an optional rule fails | **Nearly eligible** |
| otherwise | **Eligible** |

> 🧠 **"Fail beats Unknown beats Confirm beats Pass."** The worst result decides.

**Score (internal only, never shown):** weighted points, pass = 1, confirm/unknown = 0.5, fail = 0. It only sorts the list.
**Rule options:** `required`, `weight` (importance), `bonus` (ranking points only, never changes the status), `skip_if`, `confirm_note`.

> 🧠 **Golden rule: "Never invent a number."** If a provider publishes no threshold, use a `confirm` rule.

---

### B. `app/Ai/`: the AI part

| Class | Job |
|---|---|
| `MatchProfile` | Builds the **de-identified** profile: removes name, e-mail, phone, address, exact birth date; scrubs free text |
| `MatchPrompt` | Writes the message to Gemini, gives the **JSON format** the reply must follow, and **checks the reply** (`parse`) |
| `GeminiMatcher` | Sends one request to Gemini and gets the review for all scholarships |
| `Explainer` (interface) + `GeminiExplainer`, `ClaudeExplainer`, `TemplateExplainer` | Write the friendly explanation; `TemplateExplainer` is the offline fallback (no AI) |
| `ExplanationPrompt` | Builds the explanation request (also without personal data) |

> 🧠 **"Profile hides, Prompt asks, Gemini answers, Parse checks."**

---

### C. `app/Services/`: the chefs

**For students**

| Service | Job |
|---|---|
| `ScholarshipApplicationService` | `submit()`: sanitize → save a new version **only if answers changed** → run `MatchingService` → save 14 results → AI = pending. `rematch()` after a provider edit |
| `AiMatchService` | `run()`: sends the form to `GeminiMatcher` once (lock so it never runs twice), merges with **stricter wins**, saves fit, strengths, concerns, explanation |
| `ExplanationService` | Picks AI or built-in explanation; caches the text |

**For providers** (`app/Services/Provider/`)

| Service | Job |
|---|---|
| `ProviderScope` | **The fence**: everything a provider may see (their scholarships, scholars, messages). Any ID not inside → 404 |
| `ScholarRoster` | Add one scholar or import Excel/CSV: validation, duplicates, campus/program check |
| `ScholarAccounts` | Creates the scholar's login + temporary password and e-mails it |
| `RequirementChecklist` | Sets the semester deadline and creates each scholar's document checklist |
| `ScholarshipEditor` | Saves a provider's scholarship edit, logs a revision, re-matches every student |
| `ScholarshipCombinations` | Blocks holding two scholarships unless the official rules allow it (only BPMSP + CLFI) |
| `ScholarEmailChange` | Changes a scholar's e-mail only after they click the link sent to the new address |

**Shared**

| Service | Job |
|---|---|
| `ScholarNotifier` | Sends updates to scholars (in the portal + e-mail) |
| `ContactMessageService` | Saves a message first, then e-mails it |
| `PublicAnalyticsService` | About-page numbers; hides groups smaller than 10 (privacy) |

> 🧠 **Provider services: "Scope fences, Roster adds, Accounts log in, Checklist asks, Editor edits, Combinations blocks, EmailChange confirms."**

---

### D. `app/Support/`: small tools

| Class | Job |
|---|---|
| `AcademicTerm` | Semesters (1st Aug–Dec, 2nd Jan–Jul), current semester, comparing semesters |
| `PersonName` | Joins first / middle / surname / suffix into one name |
| `Spreadsheet` | Reads and writes Excel (.xlsx) without extra libraries |
| `MaintainingDocument` | One maintaining document's settings (name, file types, max size, required) |
| `PortalHome` | Which home page / login belongs to which role |
| `DatabaseStatus`, `ErrorPages` | Friendly error pages; never show SQL errors |
| `MailTime` | Gives PHP more time before each e-mail, so sending many e-mails at once (deadline, Excel import) never stops halfway |

---

### The whole matching story (put it all together)

```
1. Student submits the form            StudentApplicationController@store
2. Check the answers                    ScholarshipApplicationRequest + ApplicationSchema
3. Keep only allowed answers            AnswerSanitizer
4. Save (encrypted, new version)        ScholarshipApplicationService → ScholarshipApplication
5. Answers → facts                      AnswerNormalizer + ProgramCatalog
6. Check 14 scholarships                MatchingService → RuleEvaluator      = rule_status
7. Save results, AI pending             ScholarshipMatch
8. Results page starts the AI           StudentDashboardController@aiMatch → AiMatchService
9. Remove personal data                 MatchProfile
10. Ask Gemini, check the reply         MatchPrompt + GeminiMatcher          = ai_status
11. Stricter of the two is shown        ScholarshipMatch::stricter()
```

> 🧠 **"Submit, Check, Clean, Save, Translate, Judge, Store, Ask AI, Hide, Verify, Stricter wins."**

### Possible questions

1. **What is a service?** A class that does a bigger job using several models, so controllers stay small and the logic can be reused.
2. **What is the core of your system?** `app/Matching/`, especially `RuleEvaluator`.
3. **Where are the scholarship rules?** `config/scholarships.php`, copied into the `scholarships` table (`rules` JSON column).
4. **How does the system decide the status?** Every rule gives pass/fail/unknown/confirm; the worst required result decides (fail → not eligible, unknown → needs info, confirm → nearly eligible, else eligible).
5. **What is the difference between sanitizing and normalizing?** Sanitizing removes bad/unneeded answers; normalizing turns good answers into comparable facts.
6. **Why `ApplicationSchema`?** One place defines every question, so the form, validation and matching never disagree.
7. **What if a scholarship has no published grade requirement?** A `confirm` rule: "check with the provider". We never invent numbers.
8. **What is the score for?** Only sorting; students see words, not numbers.
9. **How do you stop the AI from seeing personal data?** `MatchProfile` removes it and scrubs free text before anything is sent.
10. **What if Gemini sends a broken or strange reply?** `MatchPrompt::parse` rejects it; the rule results stay and the status becomes "failed" (can retry).
11. **What is `ProviderScope`?** The fence that keeps each provider to its own data.
12. **What happens when a provider edits a rule?** `ScholarshipEditor` saves it, records a revision, and re-matches every student's current form.

---

## Part 10. The views folder (what people see)

### What a view is

A **view** is a page template in `resources/views/`. Files end in **`.blade.php`** because Laravel's template
language is called **Blade**: HTML plus a few `@` commands and `{{ }}` to print data.
The controller picks the view and hands it the data: `return view('student.dashboard', ['matches' => $matches]);`
→ opens `resources/views/student/dashboard.blade.php`. (The dot `.` = a folder `/`.)

BAKR has **about 110 Blade files**.

> 🧠 **"Controller cooks, View serves."** The view only shows data; it never decides who may see it.

### The folders

| Folder | Files | What's inside |
|---|---|---|
| (top level) | `home`, `about`, `contact`, `scholarships`, `privacy` | The **public pages** only |
| `layouts/` | `app`, `auth` | The **frames** every page sits in |
| `auth/` | student-login, scholar-login, provider-login, admin-login, register, forgot / reset / change password | **Every sign-in page**, all on the `auth` layout |
| `student/` | layout, dashboard, results, profile, application (matching form), application-print, scholarships, help | **Student portal** |
| `scholar/` | layout, overview, scholarship, requirements, profile, settings, scholarships, help | **Scholar portal** |
| `provider/` | layout, dashboard, `scholars/` (index, create, show), requirements, disbursements, scholarships, messages, help | **Provider portal** |
| `admin/` | layout, overview, analytics, accounts, scholarships, messages | **Admin portal** |
| `partials/` | navbar, footer, theme-toggle, signout-dialog, `portal/`, `about/`, `modals/` | **Reusable pieces** used on many pages |
| `emails/` | scholar-account, scholar-update, contact-message, replies… | The **e-mails** BAKR sends (also Blade) |
| `errors/` | 403, 404, 419, 429, 500, 503, database… | **Friendly error pages** |

> 🧠 **"Public on top, Frames in layouts, one folder per portal, Pieces in partials, Mail in emails, Oops in errors."**

### Layouts: the frame around every page

Instead of copying the navbar and footer into 100 pages, each page **extends** a layout and only fills in its own content.

```
layouts/app.blade.php            ← head, navbar, footer, CSS/JS (the outer frame)
 ├─ home, about, contact, scholarships, privacy      (public pages)
 ├─ student/layout.blade.php     ← adds the student sidebar
 │    └─ student/dashboard, results, profile, application…
 └─ scholar/layout.blade.php     ← adds the scholar sidebar
      └─ scholar/overview, requirements, profile…

layouts/auth.blade.php           ← the sign-in frame (background photo + card)
 └─ auth/student-login, scholar-login, provider-login, admin-login, register…

provider/layout.blade.php        ← its own full frame (provider sidebar)
 └─ provider/dashboard, scholars/*, requirements…

admin/layout.blade.php           ← its own full frame (admin sidebar)
 └─ admin/overview, analytics, accounts…

errors/page.blade.php            ← card for 403 / 404 / 419 / 429
errors/standalone.blade.php      ← 500 / 503 (works even when the database is down)
```

> 🧠 **"Picture frame":** the layout is the frame, the page is the picture. Change the frame once, every picture changes.

All four portal layouts use the **same dashboard design** (`public/css/bakr-dashboard.css`): sidebar on the left, content on the right,
a burger menu on phones.

### The Blade commands you should know

| Command | Meaning | Example |
|---|---|---|
| `@extends('student.layout')` | "Put me inside this frame" | first line of every student page |
| `@section('content') … @endsection` | "This is my part of the page" | the page's own content |
| `@yield('content')` | In the layout: "the page's content goes here" | in `layouts/app` |
| `@include('partials.footer')` | Insert a reusable piece | navbar, footer, sign-out dialog |
| `{{ $name }}` | Print data **safely** (escaped) | a student's name |
| `{!! $html !!}` | Print **without** escaping (only for HTML BAKR made itself) | a few status buttons |
| `@if … @endif`, `@foreach … @endforeach` | Conditions and loops | list each match |
| `@csrf` | The hidden security token in every form | every `<form method="POST">` |
| `@method('PATCH')` | Lets a form send PATCH / PUT / DELETE | terminate scholar |
| `route('student.results')` | Link by route name | every link and form |
| `asset('css/bakr-core.css')` | Link to a file in `public/` | CSS, JS, images |
| `@push('scripts')` / `@stack('scripts')` | A page adds its own JS/CSS to the layout's head or bottom | page-specific files |

> 🧠 **"Extends picks the frame, Section fills it, Yield shows it, Include borrows a piece."**
> 🧠 **"Two braces = safe, braces with bangs `{!! !!}` = careful."**

### Partials: the reusable pieces

| Partial | Used for |
|---|---|
| `partials/navbar`, `partials/footer` | Top menu and footer of the public site |
| `partials/theme-toggle` | Light / dark switch |
| `partials/signout-dialog` | The same "Sign out?" confirmation everywhere |
| `partials/portal/mobilebar` | Burger menu on phones |
| `partials/portal/side-foot` | User name + Sign out at the bottom of every sidebar |
| `partials/portal/sent-dialog` | The green "Sent" popup |
| `partials/portal/help` | The Help page body shared by all portals |
| `partials/portal/about-dialog` | The "About BAKR" popup |
| `partials/call-status` | "Open / Upcoming / Closed" label for a scholarship |
| `partials/no-match` | What to show when nothing matches |
| `partials/pwa-head`, `partials/pwa-install` | Installable app (PWA) |
| `provider/partials/*`, `student/partials/*`… | Pieces used only inside one portal (e.g. the campus → program picker, one form field) |

> 🧠 **Rule: write it once, include it everywhere.** One change fixes every page.

### Rules BAKR follows in views

1. **No CSS or JavaScript inside a view.** Styles go in `public/css/`, scripts in `public/js/`; data passes through `data-*` attributes.
2. **Never hard-code the system name**: use `config('bakr.system_name')`.
3. **Status words come from the models** (e.g. `ScholarshipMatch::STATUS_LABELS`), never retyped.
4. **Links use route names** (`route('…')`), never typed URLs.
5. **Students see words, not percentages** (Eligible, Nearly eligible…).
6. **Second person**: "your matches", "your scholars".
7. **Works on phones and in dark mode.**

### How one page is built (student dashboard)

```
GET /student/dashboard
 └─ StudentDashboardController@index  → view('student.dashboard', [...data...])
      └─ student/dashboard.blade.php   @extends('student.layout')
           └─ student/layout.blade.php  @extends('layouts.app') + sidebar
                └─ layouts/app.blade.php  <head>, CSS, @yield('content'), scripts
                     + partials: mobilebar, side-foot, sent-dialog, signout-dialog…
 → one finished HTML page goes to the browser
```

> 🧠 **"Page inside Portal inside App."**

### Possible questions

1. **What is Blade?** Laravel's template language: HTML with `@` commands and `{{ }}` for data.
2. **What is a layout?** The shared frame (head, menu, footer); pages extend it so nothing is copied.
3. **`@extends` vs `@include`?** `@extends` = put my page inside a frame; `@include` = put a small piece inside my page.
4. **`{{ }}` vs `{!! !!}`?** `{{ }}` escapes HTML (stops XSS); `{!! !!}` prints raw HTML, used only for HTML BAKR builds itself, never for user input.
5. **What is XSS and how do you prevent it?** Someone typing a `<script>` into a field. `{{ }}` turns it into harmless text.
6. **What is `@csrf`?** The hidden token in every form; without it the form is refused (error 419).
7. **Why are the provider and admin layouts separate?** They have their own sidebars and menus; they still share the same dashboard design (CSS).
8. **Where is the CSS?** In `public/css/`, linked with `asset()`; Bootstrap 5 from a CDN.
9. **Why are e-mails in views?** E-mails are HTML too, so Blade builds them the same way.
10. **What happens on a 404?** `errors/404.blade.php` shows a friendly page with a button back to your portal.
11. **How does the page know if you're a student or a provider?** The route + middleware already decided; the controller chooses that portal's view.
12. **Is the design responsive?** Yes: Bootstrap + the shared dashboard CSS; phones get a burger menu, tables turn into cards.

---

## Part 11. The public folder: CSS, JS, images

### What lives in `public/`

`public/` is the **only folder the internet can open** (the root `.htaccess` blocks everything else).
So everything the **browser** downloads is here.

| Item | What it is |
|---|---|
| `index.php` | The **front door**: every page request enters Laravel here |
| `css/` | **22 stylesheets**: how pages look (colours, layout, dark mode) |
| `js/` | **19 scripts**: what pages do in the browser (menus, uploads, dark mode switch) |
| `images/` | `logo/` (BAKR + provider logos), `app/` (app icons), `img/` (photos) |
| `video/` | The DNSC video on the About page |
| `manifest.json` | Makes BAKR **installable as an app** (name, icons, colours) |
| `sw.js` | The **service worker**: caches CSS/JS/images (never personal pages) and shows the offline page |
| `offline.html` | "BAKR is unreachable" page when there's no connection |
| `robots.txt` | Tells search engines what they may read |
| `storage` | A link Laravel uses for public files (uploaded documents are NOT here; they stay private) |

> 🧠 **"Door, Look, Do, Pictures, App."** = `index.php`, `css/`, `js/`, `images/`, `manifest + sw`.

### CSS vs JS, in one line each

| | CSS | JS |
|---|---|---|
| Job | **How it looks** | **What it does** |
| Example | Green buttons, sidebar, dark colours | Open the burger menu, upload with a progress bar |
| Without it | The page works but looks plain | The page still works (forms still send), just less smooth |

> 🧠 **"HTML = skeleton, CSS = clothes, JS = muscles."**

**How a view loads them:** `<link href="{{ asset('css/bakr-core.css') }}">` and `<script src="{{ asset('js/bakr-core.js') }}" defer>`.
Plus **Bootstrap 5**, **Bootstrap Icons** and **Google Fonts** (Poppins, Source Serif 4) from a CDN (internet).
**No Node, no Vite, no Tailwind**: plain files, nothing to build.

### The naming rule

- `bakr-<page>.css` / `bakr-<page>.js` = belongs to ONE page or portal (`bakr-home`, `bakr-about`, `bakr-provider`).
- `bakr-core`, `bakr-layout`, `bakr-dashboard`, `bakr-dark` = **shared** by many pages.
- `student-…` = student portal and login pages.

> 🧠 **"The file name tells you the page."**

### The CSS files (22), in 4 groups

**1. Shared base (loaded almost everywhere)**

| File | Job |
|---|---|
| `bakr-core.css` | **Loaded first.** Design tokens (colours, text sizes `--text-*`), buttons, base text |
| `bakr-layout.css` | Navbar, footer, modals, preloader |
| `bakr-pages.css` | Shared bits of inner pages (page title banner) |
| `bakr-dashboard.css` | **The one dashboard design** for all 4 portals: sidebar, cards, tables, KPIs, dialogs, phone layout (biggest file, ~1,350 lines) |
| `bakr-dark.css` | **Loaded last.** All dark-mode colours |
| `bakr-busy.css` | The "Signing in…" spinner card |
| `bakr-pwa.css` | "Install the BAKR app" button |
| `bakr-app-mode.css` | Turns off animations inside the installed app so it feels instant |

**2. Public pages**

| File | Page |
|---|---|
| `bakr-home.css` | Home |
| `bakr-about.css` | About (story, video, charts) |
| `bakr-contact.css` | Contact |
| `bakr-scholarships.css` | Scholarships catalogue |
| `bakr-privacy.css` | Privacy Policy |

**3. Portals and forms**

| File | Used by |
|---|---|
| `student-auth.css` | Every sign-in page (photo background + card) |
| `student-portal.css` | Student portal content |
| `bakr-form.css` | The matching form (looks like a formal paper form) |
| `bakr-form-print.css` | Printable copy of the form (always light, A4) |
| `bakr-provider.css` | Provider portal pages (also used by the scholar portal) |
| `bakr-admin.css` | Admin analytics charts and tables |

**4. Error and offline pages**

| File | Page |
|---|---|
| `bakr-error-page.css` | 403 / 404 / 419 / 429 cards |
| `bakr-error.css` | "Server error" page (works even when almost nothing else does) |
| `bakr-offline.css` | Offline page (no CDN, works without internet) |

> 🧠 **CSS order: "Core first, Dark last."** Core sets the colours; Dark overrides them at the end.

### The JS files (19), in 4 groups

**1. Shared (every page)**

| File | Job |
|---|---|
| `bakr-theme.js` | Light / dark mode; runs in `<head>` **before** the page shows, so there's no white flash |
| `bakr-core.js` | Navbar, preloader, smooth scrolling, scroll-reveal animations |
| `bakr-busy.js` | Shows the "Signing in…" spinner on forms with `data-busy`; a thin top bar on slow links |
| `bakr-pwa.js` | Registers the service worker, "Install app" button |
| `bakr-app-mode.js` | Detects the installed app and switches to "app mode" |
| `bakr-dashboard.js` | All 4 portals: burger menu on phones, dialogs (About, Sent, Sign out), phone-friendly tables |

**2. Public pages**

| File | Job |
|---|---|
| `bakr-home.js` | Home page effects |
| `bakr-about.js` | About page reveal + video |
| `bakr-contact.js` | Contact form: feedback fields, character count, no double send |
| `bakr-scholarships.js` | Live search of scholarships |

**3. Student and scholar**

| File | Job |
|---|---|
| `student-auth.js` | Show / hide password on sign-in pages |
| `student-form.js` | **Matching form**: hides questions that don't apply, campus → program list, checks answers, section bar |
| `student-ai.js` | Starts the **AI review** and loads AI explanations without reloading the page |
| `bakr-print.js` | Print / "Save as PDF" of the matching form |
| `bakr-scholar-requirements.js` | **Document upload**: drag and drop, file check, progress bar, preview |

**4. Provider and admin**

| File | Job |
|---|---|
| `bakr-provider.js` | Provider pages: campus → program picker, progress bars, form helpers |
| `bakr-admin-analytics.js` | Long tables start short with "Show all" |
| `bakr-admin-print.js` | Print / Save analytics as PDF |
| `bakr-admin-accounts.js` | Account filters apply as soon as you change them |

> 🧠 **The 3 JS files to remember:** `student-form.js` (the form), `student-ai.js` (the AI), `bakr-scholar-requirements.js` (uploads).

### Rules BAKR follows

1. **No CSS or JS inside views** (no `<style>` / `<script>` blocks). Everything is in these files.
2. **Data from PHP to JS goes through `data-*` attributes**, e.g. `<div data-ai-url="…">`, which the script reads.
3. **Works without JS where possible**: forms still send; `<noscript>` gives a fallback.
4. **One colour per meaning**: green = eligible / approved / active, gold = nearly / waiting, blue = needs info, gray = not eligible, red = terminated / danger.
5. **Text sizes only from tokens** (`--text-xs` … `--text-2xl`), nothing under 12px.
6. **Dark mode rules live only in `bakr-dark.css`.**
7. **The service worker never caches pages** (they hold personal data), only CSS, JS and images.

### Possible questions

1. **What is the public folder?** The only folder the browser can reach: CSS, JS, images, and `index.php`, the entry point.
2. **Difference between CSS and JS?** CSS = how it looks; JS = what it does in the browser.
3. **Did you use a CSS framework?** Bootstrap 5 (from a CDN) plus our own CSS files.
4. **Why no Node / Vite / React?** Not needed: plain CSS/JS is simpler to run on XAMPP and easier to maintain for this project.
5. **How does dark mode work?** `bakr-theme.js` sets `data-theme="dark"` on the page; `bakr-dark.css` changes the colours. It remembers your choice or follows your device.
6. **How does the upload progress bar work?** `bakr-scholar-requirements.js` sends the file in the background (XHR) and shows the progress.
7. **How does the form hide questions?** `student-form.js` reads `data-when` on each question and shows only those that apply (the server checks again).
8. **Is JS validation enough?** No. JS is only for convenience; the server (Laravel) validates everything again.
9. **Why don't you put `<script>` inside the views?** Cleaner code, easier security (stricter browser rules possible), files cached by the browser.
10. **What is the service worker?** `sw.js`: makes BAKR installable, caches files for speed, and shows an offline page; it never stores personal pages.
11. **What is `manifest.json`?** The app's ID card: name, icons, colours, start page; lets phones "Add to Home Screen".
12. **Is the design responsive?** Yes: Bootstrap grid + media/container queries in `bakr-dashboard.css`; phones get a burger menu and tables turn into cards.

---

## Part 12. Last-minute cheat sheet

- **2 jobs**: Matching + Monitoring
- **4 roles**: Student, Scholar, Provider, Admin
- **14 scholarships**, **6 campuses**, **18 programs**
- **4 results**: Eligible, Nearly eligible, Needs more information, Not eligible
- **3 scholar statuses**: Active, Inactive, Terminated
- **2 stipend states**: Not yet released, Released
- **2 semesters**: 1st (Aug–Dec), 2nd (Jan–Jul), no Midyear
- **Stricter wins** (rules vs AI)
- **Rows in MySQL, files in storage, secrets in .env**
