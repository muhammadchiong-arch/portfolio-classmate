# Architecture

How the app is put together, and why.

## 1. The path of a request

1. The browser asks for a page. Only `public/` can be reached.
2. `public/index.php` (public pages) or a file in `public/dashboard/` (private pages) loads `app/bootstrap.php`.
3. Bootstrap reads the config, sets error handling and security headers, and opens the database and session when a page needs them.
4. The page checks login, CSRF, and input, then calls a **repository** for data.
5. A **view** turns the data into HTML, escaping every value with `e()`.

| Layer | May do | May not do |
|---|---|---|
| Page (`public/`) | Read the request, choose what happens | Contain SQL |
| Library (`app/lib/`) | One general job, such as CSRF or uploads | Know about pages |
| Repository (`app/repositories/`) | All SQL | Read `$_GET`, `$_POST`, or print HTML |
| View (`app/views/`) | Print HTML | Query the database |

Private repository functions take the owner's ID as their **first required argument**. Forgetting it is an immediate error, not a silent leak.

Public pages use separate functions, such as `findPublicProject()`, that contain the publish rules. Pages, `media.php`, and the sitemap share them, so the rule for "is this public?" exists once.

## 2. Folders added to the brief's layout

| Path | Why |
|---|---|
| `app/bootstrap.php` | One shared start for every page |
| `app/vendor/phpmailer/` | PHPMailer, copied in, so Composer is not needed |
| `app/routes.php` | The list of public routes. A route is added only once its page works. |
| `.htaccess` in the project root | Fallback layout, below |

### When the web root cannot be `public/`

In XAMPP the whole project sits inside `htdocs`, so the browser could ask for `config.local.php` or `CLAUDE.md`. The root `.htaccess` sends every request into `public/` and refuses everything else. `app/`, `storage/`, `database/`, `tests/`, and `docs/` also carry their own deny file as a second lock.

If a host ignores `.htaccess` (Nginx does), these files give no protection. The deployment guide will require `public/` as the web root there.

## 3. Configuration

`config.local.php` holds the real values and is never committed. `config.local.example.php` lists them with safe examples.

| Value | Purpose |
|---|---|
| `APP_ENV` | `local` or `production`. Controls error detail and the style guide. |
| `APP_NAME`, `CONTACT_EMAIL` | Shown in the interface, footer, and Report link |
| `BASE_URL` | Every link is built from it. Reset emails use it too, never the address the browser claims. |
| `PRETTY_URLS` | Clean or fallback addresses |
| `APP_KEY` | Random secret for scrambling rate limit keys |
| `DB_*` | Database connection |
| `MAIL_MODE` | `file` saves emails in `storage/mail/` for testing. `smtp` sends them, and is required in production |
| `MAIL_FROM`, `SMTP_*` | Sender address and mail server login |

**Strict database mode.** XAMPP's database quietly cuts text that is too long. The app switches on strict mode for its own connection, so this becomes an error instead.

## 4. Accounts and sessions

Session files live in `storage/sessions/`, so another app on the same server cannot remove them early. `php tests/accounts.php` checks this section.

- **Passwords.** PHP's default method, bcrypt, silently ignores everything after 72 bytes. To support long passphrases, the password is first run through SHA-384, then `password_hash()`. Both steps live in one helper pair so they cannot drift apart.
- **Ending every session.** PHP cannot list a user's sessions. Instead `users.session_version` is copied into the session at login and compared on each request. Raising the number logs out every other device.
- **Timeouts.** 30 minutes idle, 12 hours total. Remember me uses a separate 30-day cookie that starts a new session. It is replaced at each use, and one reused with a wrong validator cancels all of that user's tokens.
- **Lockouts.** Attempts by email and by username are counted apart. A shared counter would let someone confirm which private email belongs to a public username.
- **Reset emails** are sent after the browser has its answer, so the waiting time does not reveal whether the account exists.
- **Cookies.** Limited to the app's own path, so other XAMPP projects do not share them.
- **Visitors** get a session cookie only on pages with a form, because CSRF needs one. The Privacy page says so.
- **Registration** must refuse a duplicate email, so it reveals that the address is in use. Login and reset do not. Rate limits slow anyone trying to exploit this.

| Rate limit | Allowed |
|---|---|
| Login, per account and per IP | 5 and 20 per 15 minutes |
| Reset request, per email and per IP | 3 and 10 per hour |
| Current password in Settings, per account | 5 per 15 minutes |
| Register, per IP | 10 per hour |
| Username check, per IP | 60 per 10 minutes |
| Contact, per sender IP and per recipient | 5 and 30 per hour |

The IP is the one that connected (`REMOTE_ADDR`). Headers that claim another IP are ignored because anyone can fake them.

## 5. Page security

- **SQL.** Emulated prepares are off, so one named placeholder cannot be used twice in a query. Repositories use separate names.
- **Content Security Policy.** Scripts load from our own files only. The owner's accent color goes into one `<style>` tag with a one-time code (nonce). Frames are limited to YouTube's no-cookie domain, Vimeo, and our own preview.
- **Video.** The app extracts the video ID and builds the embed address itself. The owner's text is never used as a frame address.
- **No CORS headers.** Other sites have no reason to read our responses.

## 6. Uploads and media

1. If the request exceeds PHP's own limit, PHP discards the whole form, CSRF token included. The app detects this first and explains the size limit instead of showing a confusing security error.
2. Check size, extension, and real type.
3. Check pixel dimensions **before** opening the image. A small file can expand to fill the server's memory.
4. Turn the photo upright using its EXIF data, then re-encode, which removes location data.
5. Save `thumb` (480px) and `large` (1600px) as WebP under random names. The original is not kept.
6. Add the `files` row, link it, then remove the file it replaced.

PHP needs its `gd` extension for this. `/system-check` says so when it is missing. One account can upload 200 files per hour.

The gallery has its own form, separate from the project's, so its changes save at once and unsaved text stays on the page. With JavaScript, images upload one per request, so twelve large photos do not exceed the server's limit together.

`media.php` sends `nosniff` and asks browsers to check back before reusing a file, so unpublishing takes effect at once. Resumes are sent as downloads.

`php tests/isolation.php` uses two accounts to check this section, and that neither can reach the other.

**Deletion order:** collect file names, delete rows, then delete files. If the last step fails, the file is unreachable because nothing serves a file without a row, and the failure is logged.

### Skills, experience, education, and services

These work the same way, so they share one page controller, one repository, and one form. `app/content-kinds.php` describes each kind: its table, page, and fields. Adding a field means adding one line there and one column in the database. Table and column names come only from that file, never from the browser.

`php tests/content.php` checks create, edit, delete, reorder, and hide for each kind, that two accounts cannot reach each other's entries, and the overview page.

### Public pages

`app/repositories/public.php` is the only file that reads content for visitors. Its queries ask only for visible rows, and a hidden contact detail comes back from the database as NULL. A template therefore never holds a hidden value, so it cannot print one by mistake, in the page or in the structured data. A new public page should read through this file too.

`open_portfolio()` decides who may see a portfolio: anyone when it is published, its owner with `?preview=1`, and otherwise nobody, with the same 404 as a username that does not exist.

The data export reads the tables listed in `app/repositories/export.php`. A test fails when a new table belongs to a user but is not listed there, either as exported or as left out on purpose.

`php tests/public.php` checks this section: the content cases, hidden content in every theme, the contact form, messages, search engines, and the export.

## 7. Themes and design

- **Components** live in `app/views/components`, one PHP file each, drawn with `component('button', [...])`. Values are escaped inside the component. A page loads the CSS and JavaScript of the components it used, and nothing else, without a build step.
- **Style guide.** `/style-guide` shows every component in every state, in each theme. It opens only in local mode. `tests/design.php` checks the rules in Section 9 that a script can check.
- **Without JavaScript**, menus and tabs show all their content and the navigation stays open on phones. Dialogs cannot open, so a page that deletes something must also offer a plain confirmation page.
- **Checkbox.** The brief's list has only a switch. Registration and "Remember me" need a checkbox, so the switch component has a checkbox style. Its corners are square, because a 10px corner on a box that small looks like a radio button.
- `tokens.css` holds the only raw color values. `app/themes.php` repeats the five per theme that the server needs, and a test keeps the two equal. A theme is one attribute on `<html>`, so a page cannot mix two.
- Platform pages use Light Corporate or Dark Minimalist. They follow the system first; a choice is kept in a cookie so the server can print the right theme without a flash.
- Each theme has its own hero and project layout. The landing page demo loads those same templates.
- **Accent check.** The server tests the accent against `--bg`, `--surface`, and `--surface-2`, not only the background, because accent text appears on all three. It then shifts lightness until all reach 4.5:1.

### Contrast check of the brief's colors

I calculated all four themes from the values in Section 9.2.

| Check | Lowest result | Needed |
|---|---|---|
| Text, accent, and status colors on `--bg`, `--surface`, `--surface-2` | 4.68:1 (Neutral warning on `--surface-2`) | 4.5:1 |
| Button text on the accent | 6.24:1 | 4.5:1 |
| `--on-accent` as text on a red button | 6.32:1 | 4.5:1 |
| Input border on those three surfaces | 3.15:1 | 3:1 |
| Input border on `--surface-3` (Dark) | **2.93:1, fails** | 3:1 |

So text fields must not sit directly on `--surface-3`. Dialogs that contain a form use `--surface`. The brief's two stated "before" figures (3.99 and 3.12) are correct.

## 8. Email

PHPMailer sends through SMTP. Locally, each email is written to `storage/mail/` instead. Contact messages are saved first and emailed second, with the visitor's address as Reply-To, never as From. A failed email is logged and does not lose the message.

## 9. JavaScript

Plain modules, one per behaviour. Pages work without it, except the landing demo, live preview, and drag and drop. Undo is a normal POST that performs the opposite action.

## 10. Third-party code

Checked on 28 December 2026. All were downloadable from this workspace.

| Item | Version | License |
|---|---|---|
| PHPMailer | 7.5.0 | LGPL-2.1, confirm when added |
| Phosphor Icons | 2.1.1 | MIT |
| Bricolage Grotesque, Geist, JetBrains Mono | npm packages 6.0.2, 6.0.1, 6.0.1 | OFL-1.1 |

## 11. Main risks

| Risk | Answer |
|---|---|
| A query forgets the owner check | Required first argument, two-column links, isolation tests from Phase 5 on |
| Hidden data leaks through a side door (source, sitemap, media) | One shared set of public queries, never fetch hidden values |
| Works on MySQL, fails on XAMPP's MariaDB | Shared features only. Phase 2 tests on MariaDB. |
| XAMPP has the GD image extension turned off | Startup check with a clear message, and a step in the setup guide |
| Large photos exhaust memory on cheap hosting | Pixel limit checked before decoding |
