# Team guide & presentation notes

## 1. Who owns what (approved division)

The professor requires every student to work on **frontend and backend**. The project is therefore
divided into three **full-stack modules**. Each member owns one hard feature, two medium features and
some easy pages. The complete Arabic learning guide for each member is in
[`PROJECT_GUIDE_AR.html`](../PROJECT_GUIDE_AR.html).

| | Member 1 | Member 2 | Member 3 |
|---|---|---|---|
| Hard | Public registration (`registration.php`, `registration.js`, transaction, capacity, certificate upload) | Authentication & security (`login.php`, `logout.php`, `setup.php`, CSRF, `require_login()`, `init.php`, `db.php`, `config.php`) | Registration management (`admin/registrations.php`, `admin/registration-edit.php`, `admin/certificate.php`, `admin/export.php`, `promote_waitlist()`, `registration_filters()`) |
| Medium | Program (`program.php`, `admin/program.php`, `get_program_by_day()`); Contact (`contact.php`, `contact.js`, `admin/messages.php`) | Team & accounts (`admin/team.php`); Speakers (`admin/speakers.php`, photo upload, `admin.js`); Dashboard (`admin/index.php`) | Conference info (`admin/conference.php`); countdown (`main.js`, date functions) |
| Easy | `gallery.php`, `faq.php`, `venue.php`, `includes/map.php` | `about.php`, `team.php`, `speakers.php`, admin layout (`admin_header.php`, `admin_footer.php`, `admin.css`) | `index.php`, `header.php`, `footer.php`, base of `style.css`, `e()` / `post()` / validators |
| Tables | `inscriptions` + `inscription_sessions` (INSERT), `programme`, `messages_contact` | `organisateurs`, `intervenants` | `inscriptions` + `inscription_sessions` (UPDATE / DELETE / SELECT), `conference_info` |

**Shared files are divided by section**:
- `includes/functions.php`: input/output and validators → M3; flash, CSRF, auth, URLs → M2; uploads → M1.
- `includes/conference.php`: dates → M3; program → M1; `remaining_places()` → M1; status rules,
  waiting list, filters, counts → M3.
- `assets/css/style.css`: base and layout → M3; each member styles their own pages.
- `assets/js/main.js`: countdown and navbar → M3; lightbox → M1; `NexusValidation` → M1.
- `assets/js/admin.js`: confirm modal and photo preview → M2; status select → M3.

**Members 1 and 3 share one contract:** the registration status lifecycle (`pending`, `confirmed`,
`rejected`, `waitlist`) and `remaining = capacity − (confirmed + pending)`. M1 creates registrations,
M3 changes them; both must explain it the same way.

Everybody must be able to explain the request lifecycle (`init.php` → POST → validate → PDO → redirect
→ render), `e()`, prepared statements, CSRF and the 7-table schema.

## 2. Demo scenario for the professor (≈ 8 minutes)

1. **Home page** — brand, logo, countdown, remaining places. Resize the window to show the responsive design.
2. **Program / Speakers** (3 days, 6 sample speakers) → **log in** → add a speaker with a photo → link it
   to a session → refresh the public Program: the speaker appears.
3. **Conference info** → set capacity to **3** and a start date → the home countdown starts.
4. **Registration** as a visitor: choose *Student* → the certificate field appears; submit empty → errors;
   fill it correctly → confirmation with reference `NX-0000X`.
5. Register 2 more people → the form becomes **"Join the waiting list"**; register a 4th person.
6. **Dashboard**: statistics; **Registrations**: search, filter, open the certificate, **reject** one
   registration → the waiting-list person is promoted automatically.
7. **Export CSV**, **Messages** (send one from the Contact page first), **Logout**.

## 3. Likely questions & short answers

- *Why PHP pages instead of HTML?* — The content comes from MySQL and is editable by the organizers,
  so the pages must be generated on the server.
- *How do you prevent SQL injection?* — Only prepared statements with parameters (`?` / `:name`), never
  string concatenation of user input.
- *And XSS?* — `strip_tags()` when receiving text, `htmlspecialchars()` (our `e()` function) when displaying.
- *What is CSRF?* — Another website making the organizer's browser send a form (e.g. delete). Every form
  carries a random secret token stored in the session; requests without it are refused.
- *Why is there no default admin password in the SQL file?* — A known default password is a security
  hole. `setup.php` creates the first account once, then disables itself.
- *Why is a rejected registration not counted?* — The specification says remaining places =
  capacity − (confirmed + pending).

## 4. Check after installing XAMPP (2 minutes)

With Apache running, these addresses must show **403 Forbidden**:
- <http://localhost/nexus/config/config.php>
- <http://localhost/nexus/includes/db.php>
- <http://localhost/nexus/database/nexus_conference.sql>
- <http://localhost/nexus/uploads/certificates/>

If they don't, open `C:\xampp\apache\conf\httpd.conf`, find the `<Directory "C:/xampp/htdocs">` block
and make sure it contains `AllowOverride All`, then restart Apache.

## 5. What was kept from the old project

The previous repository (backed up in `backup/legacy-original/`) contained mostly unstyled HTML pages,
several empty files (`dashboard.html`, `speakers.html`, `gallery.html`, all JavaScript files,
`database.sql`), empty backend folders and the discontinued navy/blue palette. It was used as a
reference: the page names and responsibilities, the About texts (context, objectives, audience,
topics), the organizer roles and the registration/contact field lists were kept. Contradictory or
invented details found in it (two different venues, fixed dates in the past, fees, attendance
certificates, fake phone and e-mail) were **not** reused and are now "To Be Announced".
