# Routes

GET only shows things. Every change is a POST with a CSRF token. After a successful POST the server redirects, so refreshing never repeats an action.

"Fallback" is the address used when the server has no URL rewriting. One config value, `PRETTY_URLS`, tells the `url()` helper which form to print, so no page writes an address by hand.

## Public

| Code | Method | Clean URL | Fallback | Purpose | Login |
|---|---|---|---|---|---|
| R1 | GET | `/` | `index.php?r=home` | Landing page | No |
| R2 | GET | `/explore` | `index.php?r=explore` | Discoverable portfolios, `page` for paging | No |
| R4 | GET, POST | `/register` | `index.php?r=register` | Create account | Guests only |
| R5 | POST | `/username-check` | `index.php?r=username-check` | Live availability, returns JSON | No |
| R6 | GET, POST | `/login` | `index.php?r=login` | Log in | Guests only |
| R7 | POST | `/logout` | `index.php?r=logout` | Log out | Yes |
| R8 | GET, POST | `/forgot-password` | `index.php?r=forgot-password` | Ask for a reset link | No |
| R9 | GET, POST | `/reset-password?token=` | `index.php?r=reset-password&token=` | Set a new password | Token |
| R10 | GET | `/portfolio/{username}` | `index.php?r=portfolio&u={username}` | Portfolio | No |
| R11 | GET | `/portfolio/{username}/projects` | `index.php?r=projects&u={username}` | All projects | No |
| R12 | GET | `/portfolio/{username}/project/{slug}` | `index.php?r=project&u={username}&p={slug}` | Case study | No |
| R13 | GET, POST | `/portfolio/{username}/contact` | `index.php?r=contact&u={username}` | Send a message. GET goes back to the form. | No |
| R14 | GET | `/terms` | `index.php?r=terms` | Terms | No |
| R15 | GET | `/privacy` | `index.php?r=privacy` | Privacy | No |
| R16 | GET | `/sitemap.xml` | `index.php?r=sitemap` | Discoverable pages only | No |
| R17 | GET | `/robots.txt` | `index.php?r=robots` | Crawler rules, points to the sitemap | No |

The code R3 is unused. R5, R7, R13, R16, and R17 are not in the brief's URL table. Its features need them.

**Preview.** R10, R11, and R12 accept `?preview=1`. It works only when the logged-in user owns that portfolio, and it shows unpublished content with the preview bar. For anyone else it is ignored and the normal rules apply.

## Dashboard

All need a login. A guest is sent to `/login` and returned afterwards, only to an address inside this app. The files exist on disk, so they work with or without rewriting.

| Code | File under `/dashboard/` | GET shows | POST actions |
|---|---|---|---|
| D1 | `index.php` | Overview | publish, unpublish |
| D2 | `profile.php` | Profile, contact, files, social links | save, upload photo, upload logo, upload resume, remove file; social link add, edit, delete, reorder, show, hide |
| D3 | `projects.php` | Project list | publish, unpublish, feature, unfeature, move up, move down, delete |
| D4 | `project-edit.php` | New (no `id`) or edit (`?id=`) | save, cover upload and removal, and extra links are saved with the project; gallery upload, alt text, reorder, delete are saved at once |
| D5 | `skills.php` | Categories and skills | create, edit, delete, reorder, show, hide |
| D6 | `experience.php` | List and form | same as D5 |
| D7 | `education.php` | List and form | same as D5 |
| D8 | `services.php` | List and form | same as D5 |
| D9 | `messages.php` | List (`?status=`), detail (`?id=`) | mark read, unread, or replied; archive; restore; delete |
| D10 | `appearance.php` | Theme editor | save |
| D11 | `settings.php` | Account, SEO, discovery, data | save each section, export, delete account |
| D12 | `appearance-preview.php` | The real portfolio inside the editor's frame, using checked but unsaved choices | none |

D12 is an addition. It lets the live preview use the real templates instead of a copy.

An `id` in a dashboard address is only a request. The query also requires `user_id` from the session, so another person's ID gives the same 404 as one that does not exist.

Opening an unread message does not mark it read, because GET must not change anything. The page sends a small POST once it has loaded, and a "Mark as read" button does the same without JavaScript.

## Files and local tools

| Code | Method | Address | Purpose |
|---|---|---|---|
| M1 | GET | `/media.php?f={public_id}&s={thumb or large}` | Serves one file after rule F. `public_id` is random, never the row number. |
| S1 | GET | `/index.php?r=style-guide` | Component gallery. Returns 404 unless `APP_ENV` is `local`. |
| S2 | GET | `/system-check`, `/index.php?r=system-check` | Checks PHP, folders, and the database, with a fix for each problem. Returns 404 unless `APP_ENV` is `local`. |

## Errors

| Case | Response |
|---|---|
| Unknown page, hidden content, someone else's record | 404, identical page in all three cases |
| Missing or wrong CSRF token | 403, "This form expired. Reload and try again." |
| Too many attempts | 429 with the waiting time |
| Upload larger than the server accepts | 413 with the size limit |
| Unexpected error | 500 friendly page; details go to `storage/logs/` |

## Reserved usernames

`admin`, `administrator`, `api`, `app`, `assets`, `contact`, `dashboard`, `explore`, `forgot-password`, `help`, `home`, `index`, `login`, `logout`, `media`, `portfolio`, `privacy`, `project`, `projects`, `register`, `reset-password`, `robots`, `root`, `security`, `settings`, `sitemap`, `style-guide`, `support`, `system`, `terms`, `username-check`, `www`
