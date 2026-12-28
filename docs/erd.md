# Database design

Eighteen tables, all InnoDB with `utf8mb4_unicode_ci`. That collation exists in both MySQL 8 and MariaDB 10.4. The newer MySQL default does not, and importing it into XAMPP would fail.

`PK` is the row's own ID, `FK` points to another table, `UK` means no two rows may share the value.

## Diagram

```mermaid
erDiagram
    users ||--o{ password_resets : requests
    users ||--o{ remember_tokens : has
    users ||--|| portfolio_profiles : has
    users ||--|| portfolio_settings : has
    users ||--o{ projects : owns
    users ||--o{ skill_categories : owns
    users ||--o{ experiences : owns
    users ||--o{ education : owns
    users ||--o{ services : owns
    users ||--o{ social_links : owns
    users ||--o{ contact_messages : receives
    users ||--o{ files : owns
    users ||--o{ activity_logs : has
    projects ||--o{ project_images : contains
    projects ||--o{ project_links : contains
    skill_categories ||--o{ skills : groups
    files |o--o{ portfolio_profiles : "photo, logo, resume"
    files |o--o{ projects : cover
    files ||--o| project_images : image

    users {
        int id PK
        varchar full_name
        varchar username UK
        varchar email UK
        varchar password_hash
        int session_version "raise to end all sessions"
        datetime terms_accepted_at
        datetime created_at
        datetime updated_at
    }
    password_resets {
        int id PK
        int user_id FK
        char token_hash UK
        datetime expires_at
        datetime used_at
        datetime created_at
    }
    remember_tokens {
        int id PK
        int user_id FK
        char selector UK
        char validator_hash
        datetime expires_at
        datetime created_at
    }
    rate_limits {
        int id PK
        char key_hash "UK with action"
        varchar action
        int attempts
        datetime window_started_at
    }
    portfolio_profiles {
        int id PK
        int user_id FK, UK
        varchar professional_title
        varchar intro
        text bio
        varchar contact_email
        varchar phone
        varchar location
        varchar availability
        boolean show_email "default off"
        boolean show_phone "default off"
        boolean show_location "default off"
        boolean show_availability "default off"
        boolean show_resume "default off"
        int photo_file_id FK
        int logo_file_id FK
        int resume_file_id FK
        datetime created_at
        datetime updated_at
    }
    portfolio_settings {
        int id PK
        int user_id FK, UK
        varchar theme
        char accent "null means theme default"
        varchar font_pairing
        varchar background_style
        varchar hero_heading
        varchar hero_text
        text sections "JSON: order and visibility"
        varchar projects_button_label
        varchar contact_button_label
        varchar resume_button_label
        varchar footer_text
        boolean is_published "default off"
        boolean is_discoverable "default off"
        varchar seo_title
        varchar seo_description
        datetime published_at
        datetime created_at
        datetime updated_at
    }
    projects {
        int id PK
        int user_id FK
        varchar title
        varchar slug "UK with user_id"
        varchar short_description
        varchar category
        varchar role
        text technologies "one per line"
        varchar dev_status
        int cover_file_id FK
        varchar cover_alt
        text full_description
        text problem
        text solution
        text key_features "one per line"
        text process
        text challenges
        text results
        varchar video_url
        varchar live_url
        varchar github_url
        varchar figma_url
        boolean is_published "default off"
        boolean is_featured
        int sort_order
        datetime created_at
        datetime updated_at
    }
    project_images {
        int id PK
        int user_id FK
        int project_id FK
        int file_id FK, UK
        varchar alt_text
        int sort_order
        datetime created_at
        datetime updated_at
    }
    project_links {
        int id PK
        int user_id FK
        int project_id FK
        varchar label
        varchar url
        int sort_order
        datetime created_at
        datetime updated_at
    }
    skill_categories {
        int id PK
        int user_id FK
        varchar name
        boolean is_visible
        int sort_order
        datetime created_at
        datetime updated_at
    }
    skills {
        int id PK
        int user_id FK
        int category_id FK
        varchar name
        varchar icon
        boolean is_visible
        int sort_order
        datetime created_at
        datetime updated_at
    }
    experiences {
        int id PK
        int user_id FK
        varchar title
        varchar organization
        varchar type "employment, internship, freelance, volunteer, academic"
        varchar location
        date start_date
        date end_date
        boolean is_current
        text description
        text responsibilities
        text achievements
        boolean is_visible
        int sort_order
        datetime created_at
        datetime updated_at
    }
    education {
        int id PK
        int user_id FK
        varchar institution
        varchar program
        varchar field
        varchar location
        smallint start_year
        smallint graduation_year
        text description
        text coursework
        text distinctions
        boolean is_visible
        int sort_order
        datetime created_at
        datetime updated_at
    }
    services {
        int id PK
        int user_id FK
        varchar title
        varchar description
        varchar icon
        boolean is_visible
        int sort_order
        datetime created_at
        datetime updated_at
    }
    social_links {
        int id PK
        int user_id FK
        varchar platform
        varchar label
        varchar url
        boolean is_visible "default off"
        int sort_order
        datetime created_at
        datetime updated_at
    }
    contact_messages {
        int id PK
        int user_id FK "the recipient"
        varchar sender_name
        varchar sender_email
        varchar subject
        text body
        varchar status "unread, read, replied, archived"
        datetime emailed_at "null means not emailed"
        datetime created_at
        datetime updated_at
    }
    files {
        int id PK
        char public_id UK "random, used in URLs"
        int user_id FK
        varchar purpose "photo, logo, resume, cover, gallery"
        varchar stored_name UK
        varchar original_name
        varchar mime
        int size_bytes
        int width
        int height
        datetime created_at
        datetime updated_at
    }
    activity_logs {
        int id PK
        int user_id FK
        varchar action
        varchar subject
        datetime created_at
    }
```

## How the database protects ownership

The code checks ownership on every query. The database is a second lock in case the code has a bug.

- **Deleting a user deletes their rows.** Every table with `user_id` uses `ON DELETE CASCADE`. `rate_limits` holds no user ID, only a scrambled key.
- **A child cannot join someone else's parent.** `project_images`, `project_links`, and `skills` link by two columns together, for example (`project_id`, `user_id`) to `projects` (`id`, `user_id`). A row that mixes two owners is refused.
- **Gallery images check both sides.** The project and the file must each belong to the row's owner.
- **Other file links are checked in code.** `photo_file_id`, `logo_file_id`, `resume_file_id`, and `cover_file_id` use `ON DELETE SET NULL`. The two-column trick cannot be combined with that, because it would also try to empty `user_id`. The repository therefore only links a file it has just found with the owner's `user_id`, and `media.php` checks again.

## Indexes

| Table | Index | Why |
|---|---|---|
| Every ordered content table | (`user_id`, `sort_order`) | Lists in the owner's order |
| `projects` | unique (`user_id`, `slug`); unique (`id`, `user_id`); (`user_id`, `is_published`, `sort_order`) | Project pages, child links, public lists |
| `skill_categories`, `files` | unique (`id`, `user_id`) | Child links |
| `project_images`, `project_links` | (`project_id`, `user_id`, `sort_order`) | Gallery and link lists |
| `skills` | (`category_id`, `user_id`, `sort_order`) | Skills in a category |
| `portfolio_settings` | (`is_published`, `is_discoverable`, `published_at`) | Explore and the sitemap |
| `contact_messages` | (`user_id`, `status`, `created_at`) | Inbox filters and the unread count |
| `activity_logs` | (`user_id`, `created_at`) | Recent activity |
| `rate_limits` | unique (`key_hash`, `action`); (`window_started_at`) | Counting and cleanup |
| `password_resets`, `remember_tokens` | (`expires_at`) | Cleanup |

## Notes

- **Usernames, emails, and slugs** use `utf8mb4_bin`, which matches exactly. The general collation treats `e` and `é` as equal, which could mix up two accounts.
- **Dates** are stored in UTC in `DATETIME` columns.
- **Fixed choices** (theme, status, type) are short text checked by the app, not `ENUM`. Adding a choice later then needs no database change.
- **`sections`** is JSON in a `TEXT` column, always read and written whole. The app keeps known section names only and ignores the rest.
- **Skills need a category.** Deleting a category deletes its skills, so that dialog states how many will go.
- **Columns beyond the brief:** `users.session_version` and `terms_accepted_at`, `files.public_id`, `contact_messages.emailed_at`, `portfolio_settings.published_at` and `background_style`, `portfolio_profiles.show_resume` and `show_availability`, and `projects.cover_alt`.
