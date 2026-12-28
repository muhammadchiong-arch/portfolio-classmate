-- Portfolio Platform: database structure
-- Works on MySQL 8 and MariaDB 10.4 or newer (XAMPP uses MariaDB).
--
-- How to import with phpMyAdmin:
--   1. Create an empty database with the collation utf8mb4_unicode_ci.
--   2. Click that database in the left column so it is selected.
--   3. Open the Import tab, choose this file, and press Import (or Go).
--
-- This file only creates tables. It holds no accounts and no sample content.
-- It never deletes anything: importing it twice stops with "table already exists".

SET NAMES utf8mb4;

-- Accounts. There is no role column on purpose: nobody is an admin.
-- session_version goes up when every other session must end.
-- username and email use an exact-match collation, so look-alike letters
-- (e and é) can never be mistaken for the same account.
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  email VARCHAR(254) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  terms_accepted_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reset links. Only a hash of the token is stored.
CREATE TABLE password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_resets_token_hash (token_hash),
  KEY ix_password_resets_user (user_id),
  KEY ix_password_resets_expires_at (expires_at),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Remember me" cookies. Only a hash of the secret half is stored.
CREATE TABLE remember_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  validator_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_remember_tokens_selector (selector),
  KEY ix_remember_tokens_user (user_id),
  KEY ix_remember_tokens_expires_at (expires_at),
  CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Counts attempts. key_hash is a scrambled IP, email or user, never the real value.
CREATE TABLE rate_limits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  action VARCHAR(40) NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rate_limits_key_hash_action (key_hash, action),
  KEY ix_rate_limits_window_started_at (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uploaded files. public_id is random and is the only ID used in web addresses.
CREATE TABLE files (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  purpose VARCHAR(20) NOT NULL,
  stored_name VARCHAR(100) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_files_public (public_id),
  UNIQUE KEY uq_files_stored_name (stored_name),
  UNIQUE KEY uq_files_id_user (id, user_id),
  KEY ix_files_user_purpose (user_id, purpose),
  CONSTRAINT fk_files_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per user. Every show_ switch starts off.
CREATE TABLE portfolio_profiles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  professional_title VARCHAR(150) NULL,
  intro VARCHAR(160) NULL,
  bio TEXT NULL,
  contact_email VARCHAR(254) NULL,
  phone VARCHAR(40) NULL,
  location VARCHAR(150) NULL,
  availability VARCHAR(150) NULL,
  show_email TINYINT(1) NOT NULL DEFAULT 0,
  show_phone TINYINT(1) NOT NULL DEFAULT 0,
  show_location TINYINT(1) NOT NULL DEFAULT 0,
  show_availability TINYINT(1) NOT NULL DEFAULT 0,
  show_resume TINYINT(1) NOT NULL DEFAULT 0,
  photo_file_id INT UNSIGNED NULL,
  logo_file_id INT UNSIGNED NULL,
  resume_file_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_portfolio_profiles_user (user_id),
  CONSTRAINT fk_portfolio_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_portfolio_profiles_photo FOREIGN KEY (photo_file_id) REFERENCES files (id) ON DELETE SET NULL,
  CONSTRAINT fk_portfolio_profiles_logo FOREIGN KEY (logo_file_id) REFERENCES files (id) ON DELETE SET NULL,
  CONSTRAINT fk_portfolio_profiles_resume FOREIGN KEY (resume_file_id) REFERENCES files (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per user. A new portfolio is neither published nor discoverable.
-- accent NULL means the theme's own colour. sections NULL means the default order.
CREATE TABLE portfolio_settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  theme VARCHAR(40) NOT NULL DEFAULT 'dark-minimalist',
  accent CHAR(7) NULL,
  font_pairing VARCHAR(40) NOT NULL DEFAULT 'bricolage-geist',
  background_style VARCHAR(40) NOT NULL DEFAULT 'plain',
  hero_heading VARCHAR(150) NULL,
  hero_text VARCHAR(300) NULL,
  sections TEXT NULL,
  projects_button_label VARCHAR(30) NULL,
  contact_button_label VARCHAR(30) NULL,
  resume_button_label VARCHAR(30) NULL,
  footer_text VARCHAR(200) NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  is_discoverable TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(70) NULL,
  seo_description VARCHAR(160) NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_portfolio_settings_user (user_id),
  KEY ix_portfolio_settings_is_published_is_discoverable_published_at (is_published, is_discoverable, published_at),
  CONSTRAINT fk_portfolio_settings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- technologies and key_features hold one entry per line.
CREATE TABLE projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  slug VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  short_description VARCHAR(300) NOT NULL,
  category VARCHAR(150) NULL,
  role VARCHAR(150) NULL,
  technologies TEXT NULL,
  dev_status VARCHAR(30) NULL,
  cover_file_id INT UNSIGNED NULL,
  cover_alt VARCHAR(255) NULL,
  full_description TEXT NULL,
  problem TEXT NULL,
  solution TEXT NULL,
  key_features TEXT NULL,
  process TEXT NULL,
  challenges TEXT NULL,
  results TEXT NULL,
  video_url VARCHAR(500) NULL,
  live_url VARCHAR(500) NULL,
  github_url VARCHAR(500) NULL,
  figma_url VARCHAR(500) NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_projects_user_slug (user_id, slug),
  UNIQUE KEY uq_projects_id_user (id, user_id),
  KEY ix_projects_user_sort_order (user_id, sort_order),
  KEY ix_projects_user_is_published_sort_order (user_id, is_published, sort_order),
  CONSTRAINT fk_projects_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_projects_cover FOREIGN KEY (cover_file_id) REFERENCES files (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The project and the file must both belong to the same user as the row.
CREATE TABLE project_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  project_id INT UNSIGNED NOT NULL,
  file_id INT UNSIGNED NOT NULL,
  alt_text VARCHAR(255) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_project_images_file (file_id),
  KEY ix_project_images_project_user_sort_order (project_id, user_id, sort_order),
  KEY ix_project_images_user (user_id),
  CONSTRAINT fk_project_images_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_project_images_project FOREIGN KEY (project_id, user_id) REFERENCES projects (id, user_id) ON DELETE CASCADE,
  CONSTRAINT fk_project_images_file FOREIGN KEY (file_id, user_id) REFERENCES files (id, user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_links (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  project_id INT UNSIGNED NOT NULL,
  label VARCHAR(150) NOT NULL,
  url VARCHAR(500) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_project_links_project_user_sort_order (project_id, user_id, sort_order),
  KEY ix_project_links_user (user_id),
  CONSTRAINT fk_project_links_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_project_links_project FOREIGN KEY (project_id, user_id) REFERENCES projects (id, user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skill_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_skill_categories_id_user (id, user_id),
  KEY ix_skill_categories_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_skill_categories_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skills (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  icon VARCHAR(60) NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_skills_category_user_sort_order (category_id, user_id, sort_order),
  KEY ix_skills_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_skills_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_skills_category FOREIGN KEY (category_id, user_id) REFERENCES skill_categories (id, user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- type is employment, internship, freelance, volunteer or academic.
CREATE TABLE experiences (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  organization VARCHAR(150) NULL,
  type VARCHAR(20) NOT NULL,
  location VARCHAR(150) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  description TEXT NULL,
  responsibilities TEXT NULL,
  achievements TEXT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_experiences_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_experiences_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE education (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  institution VARCHAR(150) NOT NULL,
  program VARCHAR(150) NULL,
  field VARCHAR(150) NULL,
  location VARCHAR(150) NULL,
  start_year SMALLINT UNSIGNED NULL,
  graduation_year SMALLINT UNSIGNED NULL,
  description TEXT NULL,
  coursework TEXT NULL,
  distinctions TEXT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_education_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_education_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description VARCHAR(600) NULL,
  icon VARCHAR(60) NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_services_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_services_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hidden until the owner turns each one on.
CREATE TABLE social_links (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  platform VARCHAR(30) NOT NULL,
  label VARCHAR(150) NULL,
  url VARCHAR(500) NOT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_social_links_user_sort_order (user_id, sort_order),
  CONSTRAINT fk_social_links_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_id is the person who receives the message.
-- status is unread, read, replied or archived. emailed_at NULL means no email went out.
CREATE TABLE contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  sender_name VARCHAR(100) NOT NULL,
  sender_email VARCHAR(254) NOT NULL,
  subject VARCHAR(150) NULL,
  body TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'unread',
  emailed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_contact_messages_user_status_created_at (user_id, status, created_at),
  CONSTRAINT fk_contact_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The owner's own recent actions. Nobody else can see them.
CREATE TABLE activity_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  action VARCHAR(60) NOT NULL,
  subject VARCHAR(150) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_activity_logs_user_created_at (user_id, created_at),
  CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
