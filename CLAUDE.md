# Multi-User Portfolio Platform: Build Prompt

Plain PHP 8.1+ · MySQL/MariaDB · HTML · CSS · vanilla JavaScript

> **How to use this file**
> 1. Save it as `CLAUDE.md` in an empty project folder, for example `C:\xampp\htdocs\portfolio-platform`.
> 2. Open the folder in your coding agent and send: **"Read CLAUDE.md. Do Phase 1 only, then stop."**
> 3. Check the result against that phase's "Done when" list before you say "Do Phase 2".
>
> The starter message for every phase is in Section 15.

---

## 1. What you are building

A web app where anyone can register, fill in their own portfolio, choose a design, and publish it at their own URL. They never edit code to do it.

**Users:** students, developers, designers, freelancers, IT professionals, and people outside tech. Nothing in the interface may assume the owner is a developer.

**There are two kinds of people:**

| Person | Can do |
|---|---|
| Portfolio Owner (any registered account) | Manage only their own profile, content, files, messages, theme, and publish state |
| Visitor (not logged in) | View published portfolios, open project links, download public resumes, send a contact message |

**Success looks like this:** a new user can register, add a profile and one project, choose a theme, and publish, without help, and the page looks good even with little content.

## 2. Rules that never bend

If another section conflicts with these, these win.

1. **No admin of any kind.** No super admin, no admin role column, no page that manages other people's accounts.
2. **Ownership comes from the session only.** Never read a user ID from a form, URL, or cookie value. Every private query includes `user_id = :session_user_id`.
3. **Another user's record returns 404**, not 403, so nobody can learn that it exists.
4. **Nothing personal is hardcoded.** Missing details become a clearly labeled placeholder or an empty state.
5. **Nothing is invented.** No fake testimonials, user counts, client logos, skill percentages, or achievements.
6. **Nothing is dead.** Every visible button, link, and form works, or it is not shown yet.
7. **Nothing is called done until it was run.** Say "not tested" when you could not test something.
8. **Read a file before you change it.**
9. **One phase at a time.** Stop at the end of each phase and wait.

## 3. Stack and limits

| Use | Do not use |
|---|---|
| Plain PHP 8.1+, PDO, PHP sessions | Laravel, Symfony, Node backend, Next.js, React |
| SQL that runs on both MySQL 8 and MariaDB 10.4 | MySQL-only features (XAMPP ships MariaDB) |
| Hand-written CSS with custom properties, Grid, Flexbox | Tailwind, Bootstrap, UI kits |
| Vanilla JS modules, no build step | jQuery, bundlers, GSAP |
| Self-hosted fonts and icons | Google Fonts links, icon CDNs |

**Allowed third-party code:** PHPMailer (for password reset and message emails) and one self-hosted Phosphor Icons SVG sprite. Ask before adding anything else.

The app must run in a XAMPP subfolder and at a domain root. Build every URL from one `BASE_URL` config value with a `url()` helper.

## 4. Structure and routing

```
portfolio-platform/
  public/              web root (the only folder visitors can reach)
    index.php          front controller for public pages
    dashboard/         private pages
    media.php          serves uploaded files after a permission check
    assets/            css, js, fonts, icons
    .htaccess
  app/
    config.php         reads config.local.php, never holds secrets
    lib/               db, auth, csrf, validation, upload, mail, rate limit
    repositories/      one file per table group, all SQL lives here
    views/             layouts, components, pages
  database/            schema.sql, demo-seed.sql
  storage/             uploads, logs, mail (never public)
  tests/
  docs/
  config.local.example.php
```

If the host cannot point the domain at `public/`, provide a documented fallback layout and `.htaccess` files that deny `app/`, `storage/`, `database/`, and `tests/`.

**Public URLs**

| Clean URL | Fallback without rewrite |
|---|---|
| `/` , `/explore` | `index.php?r=home` , `index.php?r=explore` |
| `/portfolio/{username}` | `index.php?r=portfolio&u={username}` |
| `/portfolio/{username}/projects` | `index.php?r=projects&u={username}` |
| `/portfolio/{username}/project/{slug}` | `index.php?r=project&u={username}&p={slug}` |
| `/register` , `/login` , `/forgot-password` , `/reset-password` , `/terms` , `/privacy` | same pattern |

**Dashboard pages:** `index`, `profile`, `projects`, `project-edit`, `skills`, `experience`, `education`, `services`, `messages`, `appearance`, `settings`, all under `/dashboard/`.

**The username is the portfolio slug.** Do not store a second slug. Usernames are 3 to 30 characters: lowercase letters, numbers, single hyphens. Block reserved words such as `admin`, `dashboard`, `login`, `portfolio`, `api`, `assets`. Warn the owner that changing a username breaks old links.

## 5. Database

InnoDB, `utf8mb4`, foreign keys on, `created_at` and `updated_at` on every content table.

| Table | Purpose and key points |
|---|---|
| `users` | full name, unique username, unique email, password hash |
| `password_resets` | hashed token, expiry, used_at |
| `remember_tokens` | selector, hashed validator, expiry |
| `rate_limits` | hashed key, action, attempts, window start |
| `portfolio_profiles` | one per user: title, intro, bio, contact fields, one visibility flag per contact field, availability, resume |
| `portfolio_settings` | one per user: theme, accent, font pairing, hero text, section order and visibility, button labels, footer, `is_published`, `is_discoverable`, SEO title and description |
| `projects` | all project fields, `dev_status`, `is_published`, `is_featured`, `sort_order`, unique (`user_id`, `slug`) |
| `project_images` | gallery images, alt text, sort order |
| `project_links` | additional references: label and URL |
| `skill_categories`, `skills` | name, icon key, order, visibility |
| `experiences` | includes `type`: employment, internship, freelance, volunteer, academic |
| `education`, `services`, `social_links` | as described in Section 8 |
| `contact_messages` | belongs to the recipient; status: unread, read, replied, archived |
| `files` | owner, purpose, stored name, original name, MIME, size |
| `activity_logs` | the owner's own recent actions only |

- Every user-owned table has `user_id` with `ON DELETE CASCADE`. Child tables such as `project_images` also carry `user_id`.
- Index what the app filters or sorts by, starting with (`user_id`, `sort_order`).
- `schema.sql` creates structure only. `demo-seed.sql` is a **separate, optional** file. Its accounts are obviously fictional and labeled "Demo", and it must never be imported in production.

## 6. Security requirements

**Accounts**
- `password_hash()` and `password_verify()`. Minimum 10 characters. Allow paste and long passphrases.
- Regenerate the session ID on login and on password change. Expire after 30 minutes idle and 12 hours total.
- Cookies: `HttpOnly`, `SameSite=Lax`, `Secure` when on HTTPS.
- Login and reset show the same message whether or not the account exists. Limit attempts by account and by IP.
- Reset tokens: random 32 bytes, stored hashed, valid 30 minutes, single use. A successful reset ends all other sessions and remember tokens.
- Changing email or password, or deleting the account, requires the current password.
- In local development, write emails to `storage/mail/` so reset can be tested without an SMTP server.

**Requests and output**
- PDO prepared statements with emulation off. Whitelist column names used for sorting.
- CSRF token on every state-changing request. State never changes on GET, including logout.
- Escape on output with one `e()` helper. Long text supports line breaks only, no HTML.
- Accept only `http` and `https` in links. Add `rel="noopener"` to external links.
- Send a Content Security Policy without `unsafe-inline` scripts, plus `X-Content-Type-Options`, `Referrer-Policy`, and `frame-ancestors 'self'`.
- In production, show a friendly error page and write details to `storage/logs/`.

**Uploads**

| Type | Allowed | Limit |
|---|---|---|
| Images | JPG, PNG, WebP | 5 MB each, 12 images per project |
| Resume | PDF | 5 MB |

- Check extension and real MIME type (`finfo`). Reject SVG. Re-encode images with GD, which also strips location data. Create a thumbnail and a large size.
- Store outside the web root under random names. Serve only through `media.php`, which allows a file when the requester owns it, or when the portfolio **and** the item using the file are published.
- Project video is a YouTube or Vimeo link, embedded from an allowlist. No video uploads.
- Replacing or deleting a record also deletes its file. Account deletion removes all rows and all files.

**Contact form:** server validation, CSRF, a honeypot field, and a limit per sender IP and per recipient. Store the message first, then try to email the owner. A failed email must not lose the message.

## 7. Behavior to get right

- **Publish states are separate.** A project shows publicly only when the project and the portfolio are both published. `dev_status` (Live, In Development, Completed, Prototype, Maintenance, Archived) is only a label chosen by the owner. Never imply the site was checked.
- **Discovery is opt-in.** Publishing makes the URL work. A second switch lists the portfolio on `/explore`. Published but not discoverable pages send `noindex` and stay out of the sitemap. Explain both switches in plain words beside the controls.
- **Preview works before publishing**, for the logged-in owner only, with a slim "Preview: only you can see this" bar.
- **Empty sections disappear from the public page.** A user with no services has no Services heading and no Services nav link.
- **Reordering** works with Move up and Move down buttons. Drag and drop is an extra on top.
- **Undo beats confirm.** Hide, unpublish, archive, and reorder take effect at once with an Undo toast. Use a confirmation dialog only for permanent deletion. Deleting an account also requires typing the username.
- **Unsaved changes** trigger a warning before leaving a form. After a validation error, keep everything the user typed.

## 8. Features

**Landing page:** see Section 10.

**Register:** full name, username (with live availability check), email, password, confirm password, agree to Terms and Privacy. **Login:** email or username, password, Remember me.

**Dashboard overview:** publish status with the public link and a copy button, a setup checklist until the basics are done, counts (projects, published, skills, experience, unread messages), recent activity, and quick actions: Add project, Edit profile, Upload resume, Customize design. No decorative charts.

**Profile:** full name, professional title, short intro (max 160 characters), bio, photo, logo, email, phone, location, availability, resume, social links (GitHub, LinkedIn, Facebook, Instagram, website, custom). Every contact detail has its own "Show publicly" switch, **off by default**.

**Projects** (the core module): create, edit, delete, preview, publish, feature, reorder, manage gallery.
- *Required:* title, short description.
- *Optional, grouped into tabs:*
  - Basics: slug (auto-filled), category, role, technologies, status, cover image
  - Story: full description, problem, solution, key features, development process, challenges and how they were solved, results
  - Media: gallery, video link
  - Links: live site, GitHub, Figma, additional references

**Project page:** a case study in this order: overview, problem, solution, role, technologies, features, process, challenges, gallery, results, links. Skip any part the owner left blank.

**Skills:** owner-defined categories, icon picker, reorder, show or hide. Suggested categories and tools appear only as autocomplete and are never added automatically. No percentage bars.

**Experience:** title, organization, type, location, start, end or current, description, responsibilities, achievements. Academic projects are labeled as academic, never as employment.

**Education:** institution, program, field, location, start year, graduation year, description, coursework, distinctions.

**Services:** title, description, icon, order, visibility.

**Messages:** list with filters, detail view, mark read, unread, or replied, archive, delete. "Reply" opens the owner's own email app.

**Appearance:** theme, accent color, font pairing, background style, hero text, photo, logo, section order and visibility, button labels, footer text. A live preview sits beside the controls and updates before saving. Owners can only choose from controls. Never accept custom CSS or JavaScript.

**Settings:** name, email, username, password, SEO title and description, discovery switch, export my data (JSON), delete account.

## 9. Design system

### 9.1 Direction

> **Design read:** a publishing tool for people whose work should stand out more than the tool. Quiet, precise, typographic. The owner's images and words carry the color. The platform stays neutral.

| Surface | Layout variety | Motion | Density | Priority |
|---|---|---|---|---|
| Landing page | 7/10 | 5/10 | 4/10 | Show the product working |
| Public portfolio | 6/10 | 4/10 | 3/10 | The owner's work |
| Dashboard | 3/10 | 2/10 | 5/10 | Speed and clarity |

The dashboard is a tool. Keep it calm and predictable, and do not apply landing page styling to it.

### 9.2 Color

Use semantic tokens only. No raw hex values in component CSS. The default theme keeps the original palette, with two contrast fixes marked below.

| Token | Dark Minimalist | Light Corporate | Modern Blue | Neutral Professional |
|---|---|---|---|---|
| `--bg` | `#0B0D10` | `#F6F7F9` | `#0A1530` | `#EFF0EF` |
| `--surface` | `#141820` | `#FFFFFF` | `#111F42` | `#FAFAFA` |
| `--surface-2` | `#1C222C` | `#ECEFF3` | `#182A56` | `#E3E5E3` |
| `--text` | `#F5F7FA` | `#14181F` | `#F2F5FC` | `#191B1A` |
| `--text-2` | `#929BAA` | `#4A5361` | `#A9B6D3` | `#4B504D` |
| `--text-muted` | `#8791A1` (fixed) | `#5F6978` | `#8E9DBF` | `#5B615E` |
| `--border` (decorative) | `#29313D` | `#DCE1E8` | `#24386B` | `#D0D4D1` |
| `--border-input` | `#667183` | `#7D8796` | `#6B7CA3` | `#7A817D` |
| `--accent` | `#648CFF` | `#1F4FD8` | `#7FB2FF` | `#1E6B52` |
| `--on-accent` | `#0B0D10` (fixed) | `#FFFFFF` | `#0A1530` | `#FFFFFF` |
| `--success` | `#42C995` | `#0D6E4A` | `#42C995` | `#0D6E4A` |
| `--warning` | `#F5B942` | `#8A5A00` | `#F5B942` | `#8A5A00` |
| `--error` | `#F16B75` | `#B52836` | `#FF8A93` | `#B52836` |

Dark Minimalist also keeps `--surface-3: #222A35` for menus and dialogs.

**Why the two fixes:** the original muted text `#6F7887` reaches only 3.99:1 on cards, below the 4.5:1 minimum. White text on the accent `#648CFF` reaches only 3.12:1, so buttons use dark text.

- One accent per page. Use it for primary actions, links, focus, and the active state only.
- **Custom accent colors are checked on the server.** Pick dark or white button text automatically, whichever has more contrast. If the accent is below 4.5:1 against the theme background, shift its lightness until it passes and show the owner the adjusted color.
- Never signal status by color alone. Add text or an icon.
- A page has one theme from top to bottom. The platform's own pages offer light and dark, following the system setting first.

### 9.3 Typography

| Role | Font | Notes |
|---|---|---|
| Headings | Bricolage Grotesque (variable) | More character than Space Grotesk; adjusts its shape by size |
| Body and UI | Geist (variable) | Clear at small sizes |
| Technical labels | JetBrains Mono | Code, URLs, and tech tags only |

Self-host as WOFF2 with `font-display: swap` and preload the two main files. Offer owners three fixed pairings: this one, an all-Geist pairing, and a system-font pairing.

| Style | Size | Line height | Letter spacing |
|---|---|---|---|
| Display | `clamp(2.5rem, 1.6rem + 3.6vw, 4.25rem)` | 1.05 | -0.025em |
| H1 | `clamp(2rem, 1.5rem + 2vw, 3rem)` | 1.1 | -0.02em |
| H2 | `clamp(1.5rem, 1.3rem + 1vw, 2.125rem)` | 1.15 | -0.015em |
| H3 | `1.25rem` | 1.3 | -0.01em |
| Body | `1rem` | 1.6 | 0 |
| Small | `0.875rem` | 1.5 | 0.005em |

Paragraphs are at most 65 characters wide. Dashboard page titles use the H3 to H2 range, never Display.

### 9.4 Space, shape, depth

- **Spacing:** 4, 8, 12, 16, 24, 32, 48, 64, 96, 128 px, written in rem. Page width 1200px. Dashboard form width 720px.
- **Radius:** controls 10px, cards and dialogs 16px, tags and avatars full. No other values.
- **Cards** are only for things you can open or move, such as a project. Group everything else with space or a single divider.
- **Depth:** use surface color first and shadow second. Shadows only on things that float: menus, dialogs, toasts.
- **Translucency** is allowed only on the sticky public header: `blur(16px)` over an 80% opaque background, with a solid fallback for `prefers-reduced-transparency`.

### 9.5 Components

Build each once, as a PHP partial with its own CSS, and show them all on one local-only style guide page.

Button (primary, secondary, quiet, danger) · text field · textarea with counter · select · switch · file upload with preview · dialog (native `<dialog>`) · dropdown menu · tabs · project card · list row · tag · alert · toast · empty state · skeleton · pagination · sidebar · public header

- Every interactive component has: default, hover, pressed, focus-visible, disabled, and loading.
- Labels sit above fields. Errors sit below and say how to fix the problem. Placeholders are never labels.
- Touch targets are at least 44 by 44 px. The focus ring is 2px accent with a 2px gap.
- Empty states say what goes here and offer one button to add it.
- Button labels name the action: "Save profile", "Publish portfolio", never "Submit". Labels stay on one line. The same action has the same label everywhere.

### 9.6 Motion

Motion must explain something: what changed, where it came from, or that a press was received. If it explains nothing, remove it.

| Moment | Spec |
|---|---|
| Button press | `scale(0.97)`, 100ms, starts on pointer down |
| Hover on project card | Image `scale(1.02)`, 250ms, only on devices that can hover |
| Menu | Grows from the button that opened it, 160ms in, 120ms out |
| Dialog | Fade plus `scale(0.97)` to 1, 220ms |
| Mobile navigation | Slides in and leaves by the same edge, can be reversed midway |
| Hero entrance | One sequence, 60ms stagger, under 700ms total |
| Scroll reveal | Fade plus 16px rise, once, at most 3 sections per page |

- Default easing: `cubic-bezier(0.16, 1, 0.3, 1)`. No bounce, except when a user drags or flicks something.
- Animate only `transform` and `opacity`. Never block clicks while something animates.
- Use IntersectionObserver, never a scroll event listener.
- Content is visible without JavaScript. Hide elements for reveal only after JS confirms it is running.
- With `prefers-reduced-motion`, replace movement with a short fade or nothing.

### 9.7 Do not ship these

- Purple or neon gradients, glowing blobs, glass cards, gradient text
- A row of three identical feature cards
- Small uppercase labels above every section heading (at most one per three sections)
- Numbered labels such as "01 / About" or "Step 1"
- "Scroll to explore" cues, custom cursors, more than one marquee
- Fake dashboards or browser windows drawn from boxes
- Filler words: elevate, seamless, unleash, empower, next-gen
- Em dashes in interface text
- Emoji as icons, or mixed icon families

## 10. Landing page

The one thing people should remember: **the hero is the product.** Visitors try it before they register.

**1. Hero** (split layout, fits one screen on a laptop)
- Headline: "Build Your Professional Identity. Showcase Your Work."
- Text: "Create, customize, and manage your own professional portfolio through one simple platform."
- Buttons: **Get Started** and **Explore Portfolios**
- On the right: a real, working mini portfolio. The visitor types a name and picks one of the four themes, and it changes instantly. Reuse the real portfolio templates and theme tokens, not a drawing. Label it "Sample". Nothing is saved or sent.

**2. Features** (asymmetric grid, exactly six cells, two of them larger): portfolio creation, project management, skills and tools, resume management, customizable design, contact management. At least three cells show the real component, such as an actual project card or theme picker.

**3. How it works** (one horizontal sequence, vertical on phones): Create an account, Customize your profile, Add your projects, Choose your design, Publish.

**4. Portfolio gallery:** real portfolios that opted in to discovery. If there are fewer than three, hide this section. `/explore` then shows an honest empty state inviting people to publish the first one.

**5. Closing call to action**, using the same "Get Started" label.

**6. Footer:** short description, navigation, Terms, Privacy, and contact email from config.

No testimonials, user counts, or "trusted by" logos.

## 11. Public portfolio

- Each theme sets colors **and** hero layout, so portfolios do not all look the same:

| Theme | Hero | Projects |
|---|---|---|
| Dark Minimalist | Large type on the left, photo on the right | Mixed-size grid |
| Light Corporate | Compact header with photo, title, and contact buttons | Even two-column grid |
| Modern Blue | Featured project beside the intro | One large, then smaller |
| Neutral Professional | Text only, editorial | Wide list with thumbnails |

- **It must look finished with little content.** Test each theme with: no photo, no cover images, one project, a very long name, a 2,000-character bio, and 30 projects.
- With no photo, the text takes the full width. With no cover image, use a typographic cover made from the project title. Never show a gray avatar or a broken image.
- Header: name or logo, links to the sections that exist, one contact button. It marks the current section and becomes a menu on phones.

## 12. Accessibility, responsiveness, SEO, speed

- **WCAG 2.2 AA.** Everything works by keyboard, focus moves into and out of dialogs correctly, there is a skip link, headings are in order, and errors are announced. Ask for alt text on every project image.
- **Mobile first.** Check at 360, 768, 1024, and 1440 px, and at 200% zoom. No sideways scrolling. Tables become stacked rows on phones. The sidebar becomes a slide-in menu. Use `100dvh`, not `100vh`.
- **SEO:** unique title and description per page, Open Graph tags, canonical URL, `Person` structured data built only from public fields, `sitemap.xml` with discoverable portfolios only, `robots.txt`, favicon. Unpublished pages return 404.
- **Speed targets on a mid-range phone:** LCP under 2.5s, INP under 200ms, CLS under 0.1. Set image dimensions, use `srcset`, lazy-load images below the first screen, and cache static files with a version in the filename or query.

## 13. Build phases

At the end of each phase: run the checks, list what passed, what failed, and what you could not test, then **stop and wait**.

| Phase | Build | Done when |
|---|---|---|
| **1. Plan** | `docs/requirements.md`, `docs/architecture.md`, ERD (Mermaid), route list, open questions | Every feature in Section 8 maps to a page, a table, and an ownership rule |
| **2. Foundation** | Folders, config, database connection, `schema.sql`, routing, error pages, `.htaccess` | Schema imports cleanly in phpMyAdmin; a test page loads with and without rewrite |
| **3. Design system** | Tokens, fonts, icons, all components, style guide page | Every component is shown in all states and all four themes, at 360 and 1440 px |
| **4. Accounts** | Register, login, logout, remember me, password reset, sessions, settings, account deletion | The Accounts tests in Section 14 pass |
| **5. Profile and projects** | Profile, uploads, `media.php`, full project module | Two test accounts cannot reach each other's data or files |
| **6. Remaining content** | Skills, experience, education, services, overview page | Create, edit, delete, reorder, and hide work in each |
| **7. Public pages** | Portfolio, project pages, contact form, messages, SEO | The content cases in Section 11 look right; hidden content never leaks |
| **8. Appearance and landing** | Theme editor with live preview, landing page, explore page | Custom accents stay readable; the hero demo works by keyboard |
| **9. QA** | Full Section 14 run, fixes, `docs/qa-report.md` | All isolation and security tests pass |
| **10. Handover** | `README.md`, `docs/xampp-setup.md`, `docs/deployment.md` | Someone new can install it using only the guide |

## 14. Tests

Write the isolation and security tests as a PHP script in `tests/` that anyone can run again. Check the rest in a browser. Record evidence, not just "passed".

**Accounts:** register, duplicate email and username refused, login, wrong password limited, logout, session expiry, reset link works once and then fails, expired link fails.

**Isolation** (must pass before deployment): log in as User B and try to view, edit, delete, reorder, publish, and replace User A's profile, projects, images, resume, settings, and messages, by changing IDs in URLs, form fields, and `media.php`. Every attempt returns 404 and changes nothing.

**Privacy:** hidden contact details do not appear in the page source or structured data. Unpublished portfolios, projects, and their files return 404 when logged out.

**Attacks:** SQL injection in every search and ID, script tags in every text field, `javascript:` links, missing or wrong CSRF token, a PHP file renamed to `.jpg`, an oversized file.

**Content:** changes persist after refresh, form input survives errors, contact messages reach the right owner, the resume downloads.

**Design:** keyboard-only run, reduced motion, all four themes, all four widths, no console errors, and a check against Section 9.7.

**`docs/qa-report.md` lists:** passed, failed, issues found, fixes made, not tested and why, remaining limits.

**Guides must cover:** installing XAMPP, creating the project folder, starting Apache and MySQL, creating the database, importing the SQL, setting credentials, creating the first account, local testing, uploading to hosting, production config, HTTPS, folder permissions, backups, and testing the live site. `config.local.php` and `storage/` contents stay in `.gitignore`.

**Reported content:** because there is no admin, each public portfolio has a small "Report" link that opens an email to the address in config. `docs/deployment.md` explains how the person who runs the server can take down illegal content directly in the database.

## 15. Starter messages

**How to work with me:** explain key decisions in simple words, since I am still learning. Keep the summary at the end of each phase short. If something is unclear, choose the safest option, tell me, and continue. Ask only when a wrong guess would mean redoing a phase.

```
Phase 1:  Read CLAUDE.md. Do Phase 1 only. Do not write app code yet. Stop when done.
Phase 2:  Phase 1 is approved. Do Phase 2 only. Tell me exactly how to import the schema. Stop.
Phase 3:  Do Phase 3 only. Follow Section 9 exactly. Check it against 9.7, then stop.
Phase 4:  Do Phase 4 only. Run the Accounts tests and show the results. Stop.
Phase 5:  Do Phase 5 only. Run the isolation tests with two accounts and show the results. Stop.
Phase 6:  Do Phase 6 only. Reuse existing components. Stop.
Phase 7:  Do Phase 7 only. Test every content case in Section 11. Stop.
Phase 8:  Do Phase 8 only. Follow Section 10. Check it against 9.7, then stop.
Phase 9:  Do Phase 9 only. Fix what fails, rerun it, and write the QA report. Stop.
Phase 10: Do Phase 10 only. Follow your own setup guide from zero to check it. Stop.
```

If a new chat loses track:

```
Read CLAUDE.md and the docs folder. Tell me which phase we are in, what is done, and what is untested. Do not change anything yet.
```
