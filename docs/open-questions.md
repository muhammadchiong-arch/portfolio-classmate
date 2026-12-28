# Open questions

Nothing here blocks Phase 2. Each item has a safe default that I will use unless you say otherwise.

## Please answer when you can

| # | Question | Default | Needed by |
|---|---|---|---|
| 1 | Should people prove they own their email address before the account sends mail to it? | **No**, the brief does not ask for it. The risk: someone can register with another person's address, and contact notifications then go to that person. Rate limits reduce this but do not remove it. | **Phase 2**, because it changes the database |
| 2 | When someone changes their username, can another person take the old one? | **Yes, at once.** The owner is warned that old links break. The risk: a stranger could then answer at those old links. Holding old names needs one more table. | **Phase 2**, same reason |
| 3 | What is the platform called? | "Portfolio Platform", from one config value | Phase 3 |
| 4 | Which address receives reports and general contact? | A labeled placeholder in config | Phase 4 |
| 5 | Who will review the Terms and Privacy text? | I write plain drafts, marked as drafts. They are not legal advice. | Before going live |
| 6 | Where will it be hosted? | Shared Apache hosting with PHP 8.1+ | Phase 10 |

## Decisions I made

Tell me if any of these is wrong.

| Topic | Decision |
|---|---|
| Resume | Has its own public switch, off by default. Resumes often contain a phone number and address. |
| Social links and availability | Also off until the owner turns them on, like other contact details |
| Contact email | Separate from the login email, so the login address is never exposed by accident |
| Full name | Always shown once the portfolio is published |
| Hiding the Projects section | Project pages return 404 too, not only the section |
| Publishing | Never blocked for missing content. The checklist suggests what to add. |
| Featured projects | Any number. Layouts with one large slot use the first in the owner's order. |
| Error button text | Uses the theme's own button text color, never the owner's accent text color |
| Covers without an image | Three typographic styles, picked from the title. They use neutral colors, because the accent is reserved for actions. |
| Background style | Three choices: plain, soft tint, fine lines |
| Current password | Needed for email, password, and account deletion. Not for name or username. |
| Dashboard | Follows the platform's light or dark setting, not the owner's portfolio theme |
| Overview page | Shows only what works. Customize design arrives in Phase 8. |
| Skills and other content | Shown by default, unlike contact details, because people add them to be seen. Each has its own switch. |
| Experience dates | Month and year, both optional. One without the other is refused, because the page could not show it well. |
| List size | At most 100 entries per list, so a script cannot fill the database |
| Image format | Every upload becomes WebP in two sizes. All current browsers show it, and files are much smaller. |
| Extra project links | Saved together with the project, not one by one. Up to 10. |
| Discovery | Turning it on has no effect until the portfolio is published, and the page says so |
| Preview | Drafts appear in it, marked as drafts. Hidden details stay hidden, because the preview shows what visitors will get. The contact form is off. |
| Project order | Featured projects come first on the portfolio page. The page with all projects uses the owner's own order. |
| Suspected spam | Refused with a clear message instead of a fake "sent", so a real person who is caught can fix it |
| Reading a message | Opening it changes nothing by itself, because state never changes on GET. A small script then marks it as read. Without JavaScript there is a button. |
| Reply | Opens the owner's own email app. The site does not send replies. |
| Contact emails | Go to the login address, which visitors never see |

## Limits to know about

- **Sitemap and robots** only work for search engines when the app is at a domain root, not in a subfolder.
- **Anyone with the link** can open a published portfolio. "Not discoverable" is not the same as private.
- **`noindex` is a request.** Major search engines follow it, but it is not a lock.
