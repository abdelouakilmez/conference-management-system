# NEXUS Conference Management System

**NEXUS Conference — Connecting Research. Shaping Tomorrow.**
*Science · Technology · Innovation*

A complete website for a scientific and technological conference: a public site that presents the
conference and collects registrations, plus a secure organizer area to manage the content and the
participants.

University mini-project · Team of three students, each owning a full-stack module (frontend + backend + database):
**Member 1** (public registration, program, contact) · **Member 2** (security, accounts, team, speakers, dashboard) ·
**Member 3** (registration management, conference info, home page). Details: [`docs/TEAM-GUIDE.md`](docs/TEAM-GUIDE.md)
and the Arabic guide [`PROJECT_GUIDE_AR.html`](PROJECT_GUIDE_AR.html).

**Stack (as required):** HTML5 · CSS3 · Bootstrap 5.3.3 (CDN) · JavaScript · jQuery 3.7.1 (CDN) · PHP 8 · MySQL with PDO · Git

---

## 1. Quick start with XAMPP

1. **Install XAMPP** (PHP 8.0 or newer) from <https://www.apachefriends.org>.
   *Tested with XAMPP's PHP 8.2.12 and MariaDB 10.4.32.*
2. **Copy the project** into `C:\xampp\htdocs\nexus` (the folder that contains `index.php`).
3. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
   - If another MySQL already uses port 3306 (e.g. the *MySQL80* Windows service), either stop it,
     or change XAMPP's MySQL port and set the same port in `config/config.php`.
4. **Import the database**: open <http://localhost/phpmyadmin> → *Import* → choose
   `database/nexus_conference.sql` → *Import*. This creates the database `nexus_conference` with all tables.
   (Command line alternative: `mysql -u root -p < database/nexus_conference.sql`)
5. **Check `config/config.php`**: XAMPP's defaults (`root`, empty password, port 3306) are already set.
6. **Create the first organizer account**: open <http://localhost/nexus/setup.php>, enter your name,
   e-mail and a password (8+ characters, letters and numbers). This page disables itself as soon as
   one account exists.
7. Open the site: <http://localhost/nexus/> — organizer area: <http://localhost/nexus/login.php>.

### First things to do in the dashboard
- **Conference info**: set the real dates (this starts the countdown), venue, address, GPS
  coordinates (shows the map), capacity, contact e-mail and official social links.
- **Organizing team**: replace the "To Be Announced" entries with the real organizers and photos.
- **Speakers** and **Program**: add the confirmed speakers, then edit the sample sessions.

---

## 2. Folder structure

```
nexus/
├── registration.php  program.php  contact.php  gallery.php  faq.php  venue.php   ← Member 1
├── login.php  logout.php  setup.php  about.php  team.php  speakers.php           ← Member 2
├── index.php                                                                     ← Member 3
├── admin/                     (owner of each page: see docs/TEAM-GUIDE.md)
│   ├── index.php              statistics dashboard
│   ├── conference.php         edit conference information
│   ├── team.php               organizing team CRUD (+ dashboard accounts)
│   ├── program.php            sessions CRUD
│   ├── speakers.php           speakers CRUD
│   ├── registrations.php      list, search, filters, status, delete
│   ├── registration-edit.php  edit one registration
│   ├── messages.php           contact messages (bonus)
│   ├── export.php             CSV export (bonus)
│   └── certificate.php        secure access to student certificates
├── includes/                  shared PHP (blocked from the browser by .htaccess)
│   ├── init.php               loaded first by every page (session + config + helpers)
│   ├── db.php                 PDO connection: db()
│   ├── functions.php          escaping, CSRF, flash messages, auth, uploads
│   ├── conference.php         conference data, capacity, waiting list, program
│   ├── header.php / footer.php            shared public navbar + footer
│   ├── admin_header.php / admin_footer.php shared organizer layout
│   └── map.php                OpenStreetMap block
├── config/config.php          database settings (blocked by .htaccess)
├── assets/
│   ├── css/style.css          NEXUS design system (public site)
│   ├── css/admin.css          organizer area
│   ├── js/main.js             navbar, countdown, reveal animation, lightbox, validation helpers
│   ├── js/registration.js     student certificate toggle + form validation
│   ├── js/contact.js          contact form validation
│   ├── js/admin.js            delete confirmation, photo preview, status select
│   └── images/                logo files, favicons, illustrations, gallery
├── uploads/
│   ├── certificates/          student certificates (private: Require all denied)
│   └── photos/                team & speaker photos (images only, scripts blocked)
├── database/nexus_conference.sql
├── docs/                      brand guide, team guide, presentation notes
└── favicon.ico
```

The old pages were `.html` files. They are now `.php` files because they display data from the
database; each student keeps the same pages as before (`index.html` → `index.php`, etc.).

---

## 3. Architecture (how a page works)

Every page follows the same simple pattern — no framework:

```php
<?php
require_once __DIR__ . '/includes/init.php';   // session + config + db() + helpers

// 1. If the form was submitted (POST): check CSRF token, validate, save with PDO, redirect
// 2. Read the data to display with PDO
$pageTitle = 'Program';
$activePage = 'program';
require __DIR__ . '/includes/header.php';      // shared <head> + navbar
?>
   ... HTML of the page, every value printed with e() ...
<?php require __DIR__ . '/includes/footer.php'; ?>
```

- **Post/Redirect/Get**: after a successful form, the page redirects, so refreshing never submits twice.
- **Shared layout**: one navbar, one footer, one stylesheet → every page has the same look.
- **Admin pages** start with `define('IN_ADMIN', true);` and `require_login();`.

### Database (7 tables)

| Table | Purpose |
|---|---|
| `conference_info` | one row (id = 1): title, theme, description, context, objectives, audience, topics, dates, venue, address, coordinates, capacity, contacts, social links |
| `organisateurs` | team members shown on the site; members with `email` + `password_hash` can log in |
| `intervenants` | speakers: name, affiliation, talk topic, biography, photo |
| `programme` | sessions: day number, start/end time, title, type, room, `speaker_id` → `intervenants` (ON DELETE SET NULL) |
| `inscriptions` | registrations: participant info, category, certificate path, status (pending / confirmed / rejected / waitlist) |
| `inscription_sessions` | which sessions each participant wants (many-to-many, ON DELETE CASCADE) |
| `messages_contact` | messages from the contact form |

Constraints: primary/foreign keys, `UNIQUE` e-mails, `CHECK (end_time > start_time)`, single-row check
on `conference_info`, indexes on status, category, dates and program order.

**Remaining places = capacity − (confirmed + pending)** — rejected and waiting-list registrations are
not counted (`remaining_places()` in `includes/conference.php`). It is calculated on the server, and the
registration insert runs in a transaction with a row lock (`SELECT … FOR UPDATE`), so two visitors can
never take the same last place.

---

## 4. Features

### Public website
- **Home**: title, theme, slogan, dates, venue, description, live countdown (days/hours/minutes/seconds),
  remaining places bar, highlights from the database, topics, team preview, venue preview, calls to action.
- **About**: introduction, context, objectives, target audience, topics, registration call to action.
- **Team**: organizer cards (photo, name, role, institution) — editable in the dashboard.
- **Program**: sessions grouped by day (tabs), time, title, type, speaker, room.
- **Speakers**: photo, name, affiliation, talk topic, biography.
- **Venue**: name, full address, coordinates, OpenStreetMap map (no API key needed), practical info.
- **FAQ**: Bootstrap accordion (registration, fees, cancellation, access, activities).
- **Gallery**: responsive grid with captions and a lightbox.
- **Contact**: validated form saved in the database; official social links shown only when set.
- **Registration**: all required fields, Student/Professional/Academic, multiple sessions,
  certificate upload appearing for students (jQuery), terms checkbox, HTML5 + jQuery + PHP validation,
  confirmation with a reference number (`NX-00001`), remaining places, registration blocked when full.

### Organizer area
- Secure login (password_verify, session id regenerated, 5 attempts then 5-minute lock), logout.
- Dashboard with real statistics: total, confirmed, pending, rejected, waiting list, remaining places,
  status distribution, categories, most requested sessions, latest registrations.
- Edit all conference information (title, theme, description, objectives, audience, topics, dates,
  venue, address, map coordinates, capacity, contacts, social links).
- CRUD for the organizing team (with photo upload and optional dashboard accounts), the program and the speakers.
- Registrations: search (name, e-mail, institution, reference), filters (status, category, session),
  quick status change, full edit (authorized fields + sessions), delete, secure certificate viewing.

### Bonus features (spec §3.11) — all implemented
- **Automatic waiting list**: when the conference is full, visitors can join the waiting list; when a
  place is freed (rejection, deletion, higher capacity) the oldest waiting registration becomes *pending*.
- **CSV export** of registrations (respects the current filters, Excel-friendly, protected against CSV injection).
- **Contact messages** viewer with read/unread and delete.

---

## 5. Security

| Risk | Protection |
|---|---|
| SQL injection | PDO prepared statements everywhere, `ATTR_EMULATE_PREPARES = false` |
| XSS | free text cleaned with `strip_tags()` on input, every output escaped with `e()` (`htmlspecialchars`) |
| CSRF | secret token in every POST form, checked with `hash_equals()` (logout too) |
| Passwords | `password_hash()` / `password_verify()` (bcrypt), never stored in plain text, no default password |
| Sessions | HttpOnly + SameSite cookie, `session_regenerate_id()` on login, `require_login()` on every admin page (it re-checks the database, so a deleted or revoked organizer is logged out at the next click) |
| Brute force | 5 failed logins → 5-minute lock (per session) |
| Uploads | real type checked with `finfo` (not the file name), `getimagesize()` for images, size limits, random file names, certificates stored in a folder the browser cannot open, photos folder cannot run scripts |
| Configuration | `config/`, `includes/`, `database/` blocked by `.htaccess`; DB errors never shown to visitors |
| Links | social links must start with `http(s)://` (blocks `javascript:` links) |
| Spam | hidden honeypot field on the contact form |

---

## 6. Testing that was done

Final verification (Stage 2, see [`docs/STAGE2_REPORT.md`](docs/STAGE2_REPORT.md)) on XAMPP's PHP 8.2.12
and MariaDB 10.4.32, using a separate test database so no real data was touched:

- **Automated end-to-end script: 75 checks, all passing.** Every public and admin page loads without PHP
  warnings; setup, login, CSRF and logout; conference editing (impossible dates and `javascript:` links
  refused); speakers, team and program CRUD with photo uploads (fake image refused); registration
  validation, student certificate, duplicate e-mail, capacity, waiting list and automatic promotion;
  search, filters, SQL-injection attempt; editing; certificate access; CSV export; deletion with cascade
  and file clean-up; contact form, honeypot and messages; and one check for every bug fixed in Stage 2.
- **Apache (XAMPP):** `config/`, `includes/`, `database/`, `uploads/certificates/`, `uploads/photos/`
  listing, `backup/` and a `.php` file inside `uploads/photos/` all return **403**; security headers present.
- **Responsive layout:** 11 public pages and 11 admin screens measured at 375, 768 and 1280 px:
  no horizontal overflow (66 combinations); no console errors on the registration page; gallery
  lightbox works.

---

## 7. Known limitations

- The database file contains the team's content: venue (University Constantine 2 – Abdelhamid Mehri),
  contact e-mail and phone, dates (10–12 December 2026), capacity 200, the organizing team with their
  photos and a 3-day program. Everything is editable from the dashboard.
- The **speakers are sample profiles (fictional people)** so the site can be demonstrated: replace them
  in *Dashboard → Speakers* when the real speakers are confirmed.
- The gallery uses **free illustrative photos from [Unsplash](https://unsplash.com)** (Unsplash License),
  not photos of the event; replace them after the event in `assets/images/gallery/` and the `$photos`
  list in `gallery.php`.
- No e-mails are sent (no mail server in XAMPP); confirmations are shown on screen and messages are
  stored in the database.
- The login lock is per browser session (fine for a university project; a real site would also limit by IP).
- Registration stays open until the organizers set a capacity or stop it; it does not close automatically
  when the conference starts (not decided by the team).
- `DEBUG_MODE` is `true` in `config/config.php` for local development: set it to `false` on a public server.
- Fonts, Bootstrap, jQuery and the map are loaded from CDNs, so an internet connection is needed for
  the full design.

---

## 8. Git workflow

The old repository content is kept in `backup/legacy-original/` (ignored by Git). To publish this
version safely without touching `main`:

```bash
git checkout -b nexus-rebuild
# copy the files of this folder into the repository (except backup/)
git add .
git commit -m "Rebuild NEXUS conference website (PHP/MySQL, organizer area, new brand)"
git push -u origin nexus-rebuild
```

Then open a Pull Request on GitHub so the three of you can review it before merging.

More documentation: [`docs/BRAND.md`](docs/BRAND.md) (logo & design system) ·
[`docs/TEAM-GUIDE.md`](docs/TEAM-GUIDE.md) (who does what + presentation notes).
