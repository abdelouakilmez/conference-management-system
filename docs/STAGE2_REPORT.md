# Stage 2 report — fixes, tests and final division

Date: 2026-12-10 · Environment: XAMPP (PHP 8.2.12, MariaDB 10.4.32, Apache 2.4) on Windows.

All tests ran on a **separate test database** (`nexus_conference_test`, created from
`database/nexus_conference.sql`). The real database `nexus_conference` and the organizers' own data
were not modified.

## 1. Bug fixes and improvements

| # | Type | Problem (before) | Fix (after) | Files | Owner |
|---|---|---|---|---|---|
| B1 | Confirmed bug — security | `require_login()` only checked the session: a deleted organizer, or one whose access was removed, stayed logged in until the session expired. | `require_login()` re-reads `organisateurs` on every admin request (`id` + `password_hash IS NOT NULL`); otherwise the session is cleared and the user is sent to the login page. The sidebar name is refreshed at the same time. | `includes/functions.php` | M2 |
| B2 | Confirmed bug — logic | Setting a registration to "Waiting list" by hand was undone immediately by `promote_waitlist()` (always with unlimited capacity). | New `status_change_error()` holds the status rules for both admin pages; the waiting list is refused when no capacity is set; `promote_waitlist($keepId)` skips the registration the organizer has just moved, so the freed place goes to the next person in the queue. | `includes/conference.php`, `admin/registrations.php`, `admin/registration-edit.php` | M3 |
| B3 | Confirmed bug — frontend | The phone `pattern` was invalid for modern browsers (`v` regex flag): ignored + console warning. | Pattern written as `\+?[0-9 \(\)\-]{8,20}` (valid with both `u` and `v` flags, same meaning). | `registration.php` | M1 |
| B4 | Confirmed bug — UX | A file bigger than `post_max_size` emptied `$_POST`, so the visitor saw "Your session has expired". | New `post_too_large()` helper; registration shows "file is too large (5 MB maximum)"; team and speaker photo forms show "photo too large (3 MB)". | `includes/functions.php`, `registration.php`, `admin/team.php`, `admin/speakers.php` | M1 (+M2 for the admin forms) |
| B5 | Confirmed bug — HTML | `<figcaption>` was inside a `<button>` (invalid HTML). | `figcaption` moved to be a direct child of `figure`; `pointer-events: none` keeps the caption clickable through to the button. | `gallery.php`, `assets/css/style.css` | M1 |
| H1 | Hardening | `registration-edit.php` had no error handling around its transaction. | `try/catch`: rollback, duplicate e-mail shown on the field, other errors logged + friendly message. | `admin/registration-edit.php` | M3 |
| H2 | Hardening | `display_order` not range-checked (column is SMALLINT; the form has `novalidate`). | Server check 0–999 with an error message under the field. | `admin/team.php`, `admin/speakers.php` | M2 |
| H3 | Hardening | Impossible dates (2027-02-31) were silently changed to another date. | New `strict_date()` helper (format → parse → format back and compare). | `includes/functions.php`, `admin/conference.php` | M3 |
| H4 | Hardening | Without the `conference_info` row every page printed many PHP warnings. | `get_conference()` shows a clear "service unavailable" page; the message code is shared with the DB-connection error through `service_unavailable()`. | `includes/conference.php`, `includes/db.php` | M3 / M2 |
| D1 | Documentation | README out of date (XAMPP "not installed", old test numbers, old division). | README, `docs/TEAM-GUIDE.md` updated; this report and `PROJECT_GUIDE_AR.html` added. | `README.md`, `docs/TEAM-GUIDE.md`, `docs/STAGE2_REPORT.md`, `PROJECT_GUIDE_AR.html`, `docs/architecture.svg`, `docs/database.svg` | All |

No feature was removed. No new framework or dependency was added.

### Content added at the team's request (after the fixes)

| Item | Change | Where |
|---|---|---|
| Venue & contact | University Constantine 2 – Abdelhamid Mehri (Nouvelle Ville Ali Mendjeli, Constantine), `conference@nexus.dz`, `+213553189213`; map coordinates kept from the team's data | `conference_info` |
| Team | Roles from the original team page: Conference Chair, Program Coordinator, Technical Coordinator; the three team photos; institution: Faculty of NTIC, University Constantine 2. Accounts and passwords not touched | `organisateurs` |
| Speakers | 6 **sample profiles (fictional people)** with topics and bios, placeholder avatar | `intervenants` |
| Program | 19 sessions over 3 days (keynotes, research tracks, workshops, panel, poster session, hackathon final, breaks). Ids 1–9 keep their previous subject, so existing session choices stay valid | `programme` |
| Gallery | 9 free photos from Unsplash (Unsplash License, credited on the page), 1200×900 JPEG | `assets/images/gallery/*.jpg`, `gallery.php` |
| Program display | General sessions without a speaker (opening, posters, hackathon) no longer show "To Be Announced" | `program.php` |

The content is in `database/nexus_conference.sql` (fresh install) and was applied to the existing
`nexus_conference` database in place. A full backup of that database taken just before is in
`backup/db/nexus_conference_before_content_2026-12-10.sql` (the folder is blocked by `.htaccess`).
The old SVG illustrations stay in `assets/images/gallery/` but are no longer used.

### Visual refresh (small, CSS only)

At the team's request the design was made less "template-like" without changing the layout or any
feature: headings use **Source Serif 4** instead of Space Grotesk; the home hero shows a real photo
under a dark green overlay instead of glows and the network pattern; inner page headers, the call to
action and the login panel use solid colours; corners are smaller (8 px), shadows lighter, and cards
and buttons no longer jump on hover; the countdown is a solid panel (no glass blur); the keyword line,
date/venue lines and topics are plain instead of pills; the scroll animation is a short fade. The
abstract illustration on the Home and About pages was replaced by two gallery photos. Files:
`assets/css/style.css`, `includes/header.php`, `includes/admin_header.php` (font link), `index.php`,
`about.php`, `docs/BRAND.md`. Checked: 11 public pages at 375 / 768 / 1280 px, no horizontal overflow.

## 2. Files changed

| File | Change |
|---|---|
| `includes/functions.php` | `require_login()` re-check (B1), `post_too_large()` (B4), `strict_date()` (H3) |
| `includes/conference.php` | `status_change_error()`, `promote_waitlist(?int $keepId)` (B2), missing-row guard (H4) |
| `includes/db.php` | `service_unavailable()` shared error page (H4) |
| `admin/registrations.php` | uses `status_change_error()` and `promote_waitlist($keepId)` (B2) |
| `admin/registration-edit.php` | same (B2) + transaction `try/catch` (H1) |
| `admin/team.php` | oversized photo message (B4), order 0–999 (H2) |
| `admin/speakers.php` | oversized photo message (B4), order 0–999 (H2) |
| `admin/conference.php` | strict date validation (H3) |
| `registration.php` | phone pattern (B3), oversized form message (B4) |
| `gallery.php`, `assets/css/style.css` | valid figure markup (B5); Unsplash photos |
| `program.php` | no "To Be Announced" under general sessions without a speaker |
| `database/nexus_conference.sql` | new initial content (venue, contact, team, speakers, 3-day program) |
| `assets/images/gallery/*.jpg` | 9 new photos |
| `README.md`, `docs/TEAM-GUIDE.md` | updated documentation |
| New: `docs/STAGE2_REPORT.md`, `PROJECT_GUIDE_AR.html`, `docs/architecture.svg`, `docs/database.svg` | deliverables |

## 3. Tests performed and results

| Test | Tool | Result |
|---|---|---|
| PHP syntax of every file | `php -l` (PHP 8.2.12) | all files OK |
| End-to-end workflows (public pages, setup, login, CSRF, conference editing, speakers/program/team CRUD with uploads, registration with certificate, capacity, waiting list, promotion, search, filters, SQL-injection attempt, certificate access, edit, CSV export, delete with cascade, contact + honeypot, messages, logout, and one check per fix B1–B5, H1–H4) | PHP + curl script against the PHP built-in server and the test database | **75 / 75 passed** |
| `.htaccess` protection: `config/`, `includes/`, `database/`, `uploads/certificates/`, `uploads/photos/` listing, `backup/`, a `.php` URL inside `uploads/photos/` | XAMPP Apache | all **403**; public pages 200; security headers present |
| Responsive layout at 375 / 768 / 1280 px: 11 public pages + 11 admin screens | built-in browser, scroll-width measurement | **no horizontal overflow** in 66 combinations |
| Console errors on the registration page (after B3) | built-in browser | none |
| Gallery lightbox opens when the caption is clicked (after B5) | built-in browser, real click | opens with the right caption |

After the content was added, the test database was rebuilt from the new SQL file and the suite was
run again: **75/75**. One check had to be adapted first: it counted exactly 6 gallery pictures, and
there are now 9. Every public page was also loaded on the real database: 200, no PHP warnings.

Note on the first run: 3 checks failed because of mistakes in the **test script** (an array `+` order,
a URL that was not encoded, PHP's `is_file()` cache). After fixing the script, the database was reset
and the whole suite was run again: 75/75.

### Manual checks for the team (2 minutes)
1. Start Apache and MySQL in XAMPP, open <http://localhost/nexus/>.
2. Log in, open *Registrations*, change a pending registration to **Waiting list**: it must stay on the waiting list.
3. In *Organizing team*, remove the dashboard access of a second account while it is logged in elsewhere: its next click must show the login page.
4. Open the four protected URLs in `docs/TEAM-GUIDE.md` §4: each must show **403 Forbidden**.

## 4. Unresolved issues and open decisions

| Item | Status |
|---|---|
| Registration does not close automatically when the conference starts | Not implemented: the team did not decide it (optional new feature, owner M1). |
| Login lock is per browser session (clearing cookies resets it) | Known limitation, documented. A real server would also limit by IP. |
| Contact form has only a honeypot, no rate limit | Known limitation. |
| One organizer password was set directly in the database at the team's request and does not follow the site's own rule (8+ characters with letters **and** numbers) | Known weak password: change it from *Organizing team* before any public use. |
| `DEBUG_MODE = true` | Correct for local work; must be `false` on a public server. |
| Speakers are sample profiles | Replace with the confirmed speakers in the dashboard. |
| Conference dates 10–12 December 2026 (kept from the team's data) | On those days the home page shows "the conference has started" instead of a countdown; change the dates in *Conference info* for a demo countdown. |
| `backup/` and `.idea/` folders | Left untouched (not approved for deletion; `backup/` is blocked by `.htaccess` and ignored by Git). |
| Member names for Member 1 / 2 / 3 | Not given: the documents use "Member 1/2/3". |
| Old extra database `nexus-conference` in MySQL | Not used by the project; left untouched. |
| Not tested: real mobile devices, browsers other than the built-in Chromium, a public (HTTPS) server | Outside this environment. |

The project is **not** claimed to be error-free: the items above are the ones known after testing.

## 5. Approved division and workload

| | Member 1 | Member 2 | Member 3 |
|---|---|---|---|
| Hard | Public registration (transaction, capacity, certificate upload) | Authentication & security | Registration management (status rules, waiting list, filters, edit, certificate, CSV) |
| Medium | Program; Contact + messages | Team & accounts; Speakers; Dashboard | Conference info; Countdown |
| Easy | Gallery, FAQ, Venue + map | About, Team & Speakers pages, admin layout | Home, header/footer, base CSS, `e()`/validators |
| Code lines (without CSS) | ≈ 1,600 | ≈ 1,600 | ≈ 1,500 |
| Score (volume, logic, security, DB, testing, explanation; 1–5 each) | 24 | 24 | 24 |
| Stage 2 fixes | B3, B4, B5 | B1, H2, B4 (admin forms), `.htaccess` check | B2, H1, H3, H4 |

## 6. Shared concepts everyone must know

1. Request lifecycle: `init.php` → POST? (CSRF → validate → PDO → flash → redirect) → read data → render with `e()`.
2. `db()`: one PDO connection, prepared statements, `ERRMODE_EXCEPTION`.
3. XSS protection: `strip_tags()` on input, `e()` (`htmlspecialchars`) on output.
4. CSRF token in every POST form; `verify_csrf()` with `hash_equals()`.
5. Post/Redirect/Get and flash messages.
6. `require_login()` and sessions.
7. The 7 tables, their keys and the two foreign-key behaviours (`SET NULL`, `CASCADE`).
8. Registration statuses and `remaining = capacity − (confirmed + pending)`.
9. Three validation layers: HTML5 → jQuery → PHP (the PHP one is the only one that counts for security).
