# Requirements

This document turns `CLAUDE.md` into a checklist. Every feature below names the page it lives on, the tables it uses, the rule that protects it, and the phase that builds it. `CLAUDE.md` wins if the two ever disagree.

- Route codes (such as `D3`) are defined in [routes.md](routes.md).
- Tables are defined in [erd.md](erd.md).
- Decisions I made where the brief was silent are in [open-questions.md](open-questions.md).

## 1. Who uses it

| Person | Can do |
|---|---|
| Portfolio Owner (any registered account) | Manage only their own data |
| Visitor (not logged in) | View published portfolios, open links, download a public resume, send a message |

There is no admin. No table has a role column, and no page lists accounts.

## 2. Ownership and visibility rules

Each rule has a code so the feature map can point to it.

| Code | Rule | How it is enforced |
|---|---|---|
| **G** | Open to anyone. Contains no private data. | Rate limits and CSRF on every POST |
| **T** | Needs a secret emailed token | Token is stored hashed, expires in 30 minutes, works once |
| **O1** | My single row (profile, settings, account) | `WHERE user_id = :session_user_id`. No ID is accepted from the browser. |
| **O2** | One of my records | `WHERE id = :id AND user_id = :session_user_id`. No row found means 404. |
| **O3** | A child of one of my records (project image, project link, skill) | Same as O2, and the database itself rejects a child whose parent belongs to someone else |
| **P1** | Public portfolio | The portfolio is published, otherwise 404 |
| **P2** | Public project | P1, and the project is published, and the Projects section is visible, otherwise 404 |
| **P3** | Public item (skill, experience, contact detail and so on) | P1, and the item's own visible switch is on, and its section is visible. Hidden items are never fetched, so they cannot leak into the page source. |
| **F** | Uploaded file | The requester owns it (O2), or the place that uses it passes P1, P2 or P3 |

Rules O1 to O3 take the user ID from the session only. A user ID in a URL, form, or cookie is never read.

## 3. Feature map

### Accounts

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| A1 | Register, with terms agreement | R4 | `users`, `portfolio_profiles`, `portfolio_settings`, `rate_limits` | G | 4 |
| A2 | Live username check | R5 | `users`, `rate_limits` | G | 4 |
| A3 | Log in with email or username | R6 | `users`, `rate_limits` | G | 4 |
| A4 | Remember me | R6 | `remember_tokens` | G, then O1 | 4 |
| A5 | Log out | R7 | `remember_tokens` | O1 | 4 |
| A6 | Request a password reset | R8 | `users`, `password_resets`, `rate_limits` | G | 4 |
| A7 | Set a new password | R9 | `users`, `password_resets`, `remember_tokens` | T | 4 |

### Dashboard overview

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| B1 | Publish status, publish and unpublish. The public link and its copy button come with the page they point to. | D1 | `portfolio_settings`, `users` | O1 | 6, link in 7 |
| B2 | Setup checklist. The design step comes with the theme editor. | D1 | `portfolio_profiles`, `projects`, `portfolio_settings` | O1 | 6, design in 8 |
| B3 | Counts: projects, published, skills, experience, unread messages | D1 | `projects`, `skills`, `experiences`, `contact_messages` | O1 | 6, unread in 7 |
| B4 | Recent activity | D1 | `activity_logs` | O1 | 6 |
| B5 | Quick actions (links only) | D1 | none | O1 | 6, Customize design in 8 |

### Profile

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| C1 | Name, title, intro (160), bio, availability | D2 | `users`, `portfolio_profiles` | O1 | 5 |
| C2 | Email, phone, location, each with its own public switch, off by default | D2 | `portfolio_profiles` | O1 | 5 |
| C3 | Photo and logo | D2, M1 | `portfolio_profiles`, `files` | O1, F | 5 |
| C4 | Resume upload, replace, remove, public switch | D2, M1 | `portfolio_profiles`, `files` | O1, F | 5 |
| C5 | Social links, preset and custom | D2 | `social_links` | O2 | 5 |

### Projects

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| E1 | List, reorder, feature, publish, unpublish, delete | D3 | `projects`, `files` | O2 | 5 |
| E2 | Create and edit: Basics and Story tabs | D4 | `projects` | O2 | 5 |
| E3 | Cover image | D4, M1 | `projects`, `files` | O2, F | 5 |
| E4 | Gallery: upload, alt text, reorder, delete, 12 at most | D4, M1 | `project_images`, `files` | O3, F | 5 |
| E5 | Video link, YouTube or Vimeo only | D4 | `projects` | O2 | 5 |
| E6 | Live, GitHub, Figma, and extra links | D4 | `projects`, `project_links` | O2, O3 | 5 |
| E7 | Preview an unpublished project | R12 | `projects`, `project_images`, `project_links` | O2 | 5, final layout in 7 |

### Other content

Each supports create, edit, delete, reorder, and hide.

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| H1 | Skill categories | D5 | `skill_categories` | O2 | 6 |
| H2 | Skills, icon picker, autocomplete suggestions | D5 | `skills` | O3 | 6 |
| H3 | Experience. Academic work is labeled academic. | D6 | `experiences` | O2 | 6 |
| H4 | Education | D7 | `education` | O2 | 6 |
| H5 | Services | D8 | `services` | O2 | 6 |

### Messages

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| J1 | List with status filter | D9 | `contact_messages` | O1 | 7 |
| J2 | Detail; mark read, unread, or replied; archive; delete | D9 | `contact_messages` | O2 | 7 |
| J3 | Reply through the owner's own email app | D9 | `contact_messages` | O2 | 7 |

### Appearance

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| K1 | Theme, accent, font pairing, background style | D10 | `portfolio_settings` | O1 | 8 |
| K2 | Hero text, button labels, footer text | D10 | `portfolio_settings` | O1 | 8 |
| K3 | Photo and logo (same controls as C3) | D10, M1 | `portfolio_profiles`, `files` | O1, F | 8 |
| K4 | Section order and visibility | D10 | `portfolio_settings` | O1 | 8 |
| K5 | Live preview before saving | D10, D12 | `portfolio_settings` | O1 | 8 |

### Settings

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| L1 | Change name or username | D11 | `users` | O1 | 4 |
| L2 | Change email or password (current password needed) | D11 | `users`, `remember_tokens` | O1 | 4 |
| L3 | SEO title and description | D11 | `portfolio_settings` | O1 | 7 |
| L4 | Discovery switch | D11 | `portfolio_settings` | O1 | 7 |
| L5 | Export my data as JSON | D11 | every user-owned table except secrets | O1 | 6 |
| L6 | Delete account (password and typed username needed) | D11 | `users`, `files`, everything by cascade | O1 | 4, files proven in 5 |

### Public pages

| ID | Feature | Page | Tables | Rule | Phase |
|---|---|---|---|---|---|
| N1 | Landing page with the working hero demo | R1 | `portfolio_settings`, `portfolio_profiles`, `users` (gallery only) | G, P1 | 8 |
| N2 | Explore, paginated | R2 | `portfolio_settings`, `portfolio_profiles`, `users` | P1 and discoverable | 8 |
| N3 | Portfolio page | R10 | `users`, `portfolio_profiles`, `portfolio_settings`, `skill_categories`, `skills`, `experiences`, `education`, `services`, `social_links`, `projects` | P1, P2, P3 | 7 |
| N4 | All projects, paginated | R11 | `projects` | P2 | 7 |
| N5 | Project case study | R12 | `projects`, `project_images`, `project_links` | P2 | 7 |
| N6 | Contact form | R13 | `contact_messages`, `rate_limits` | P1 | 7 |
| N7 | Resume download | M1 | `files`, `portfolio_profiles` | F | 7 |
| N8 | Owner preview bar | R10, R11, R12 | `portfolio_settings` | O1 | 7 |
| N9 | Report link (opens an email) | R10, R11, R12 | none | P1 | 7 |
| N10 | Terms and Privacy | R14, R15 | none | G | 4 |
| N11 | Sitemap and robots | R16, R17 | `portfolio_settings`, `users`, `projects` | P1 and discoverable | 7 |

## 4. What "hidden" means

| Owner action | Effect for visitors |
|---|---|
| Unpublish portfolio | Every page and file of that portfolio returns 404 |
| Unpublish project | Its page and images return 404, and it leaves every list and the sitemap |
| Hide the Projects section | Same as unpublishing every project, until the section is shown again |
| Hide any other section or item | It is left out of the page, navigation, source, and structured data |
| Turn off a contact switch | The value never reaches the page |
| Published but not discoverable | The page works for people with the link, sends `noindex`, and is absent from Explore and the sitemap |

## 5. Field limits

The server checks these. Forms show them. The database columns match them.

| Field | Limit |
|---|---|
| Full name | 1 to 100 characters |
| Username | 3 to 30; lowercase letters, numbers, single hyphens; none at the start or end |
| Email | 254 |
| Password | 10 to 200 |
| Titles and names of content | 150 |
| Project slug | 80 |
| Intro | 160 |
| Project short description, service description | 300 and 600 |
| Bio, project story fields, other long text | 5,000 each |
| SEO title and description | 70 and 160 |
| Footer text, button labels | 200 and 30 |
| Links | 500 |
| Contact message | 10 to 3,000 |
| Images | JPG, PNG, WebP; 5 MB; 24 megapixels |
| Resume | PDF, 5 MB |

## 6. Quality targets

WCAG 2.2 AA. No sideways scrolling at 360, 768, 1024, and 1440 px, or at 200% zoom. LCP under 2.5s, INP under 200ms, CLS under 0.1. Works in a XAMPP subfolder and at a domain root, with or without URL rewriting.

## 7. Not included

Admin tools, custom CSS or JavaScript from owners, video uploads, in-app replies, search on Explore, email address verification, two-factor login, analytics, and multiple portfolios per account.
