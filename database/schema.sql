-- Diktáty – schéma databázy (MySQL 8 / MariaDB 10.5+).
-- Import: cez phpMyAdmin alebo `mysql diktaty < database/schema.sql`.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email              VARCHAR(190) NOT NULL,
  role               ENUM('user','admin') NOT NULL DEFAULT 'user',
  stripe_customer_id VARCHAR(64) NULL,
  preferred_voice_id INT UNSIGNED NULL,
  terms_accepted_at  DATETIME NULL,
  terms_version      VARCHAR(20) NULL,
  checkout_consent_at DATETIME NULL,          -- súhlas so začatím služby pred uplynutím lehoty na odstúpenie
  created_at         DATETIME NOT NULL,
  last_login_at      DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_stripe (stripe_customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jednorazové prihlasovacie kódy z e-mailu.
CREATE TABLE IF NOT EXISTS login_codes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email       VARCHAR(190) NOT NULL,
  code_hash   CHAR(64) NOT NULL,
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at  DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  ip          VARCHAR(45) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_login_codes_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Prihlásené zariadenia (najviac 3 na účet).
CREATE TABLE IF NOT EXISTS devices (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  token_hash   CHAR(64) NOT NULL,
  name         VARCHAR(80) NOT NULL,
  user_agent   VARCHAR(255) NOT NULL DEFAULT '',
  ip           VARCHAR(45) NOT NULL DEFAULT '',
  created_at   DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_devices_token (token_hash),
  KEY ix_devices_user (user_id),
  CONSTRAINT fk_devices_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS children (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  name       VARCHAR(40) NOT NULL,
  grade      TINYINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_children_user (user_id),
  CONSTRAINT fk_children_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hlasy ElevenLabs, ktoré aplikácia ponúka.
CREATE TABLE IF NOT EXISTS voices (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  eleven_voice_id VARCHAR(64) NOT NULL,
  name            VARCHAR(60) NOT NULL,
  model           VARCHAR(60) NOT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  is_default      TINYINT(1) NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_voices_eleven (eleven_voice_id, model)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dictations (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  source        ENUM('catalog','user') NOT NULL,
  -- katalóg: draft -> approved -> published (-> archived); používateľ: generating -> private | failed
  status        ENUM('draft','approved','published','archived','generating','private','failed') NOT NULL,
  owner_user_id INT UNSIGNED NULL,
  kind          ENUM('ai','own') NOT NULL DEFAULT 'ai',
  title         VARCHAR(120) NOT NULL DEFAULT '',
  grade         TINYINT UNSIGNED NOT NULL,
  topic         VARCHAR(80) NOT NULL DEFAULT '',
  focus_label   VARCHAR(255) NOT NULL DEFAULT '',
  words         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  chars         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  sentences     MEDIUMTEXT NOT NULL,   -- JSON: [{"text": "...", "chunks": ["...", ...]}]
  focus_words   TEXT NOT NULL,         -- JSON: ["...", ...]
  search_text   TEXT NOT NULL,         -- názov, téma, zameranie a text na vyhľadávanie
  is_free       TINYINT(1) NOT NULL DEFAULT 0,
  paid_by       ENUM('plan','credit') NULL,     -- čím používateľ zaplatil diktát na mieru
  error         VARCHAR(255) NOT NULL DEFAULT '',
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL,
  published_at  DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_dictations_catalog (source, status, grade),
  KEY ix_dictations_owner (owner_user_id, created_at),
  CONSTRAINT fk_dictations_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dictation_focus (
  dictation_id INT UNSIGNED NOT NULL,
  focus_id     VARCHAR(40) NOT NULL,
  PRIMARY KEY (dictation_id, focus_id),
  KEY ix_dictation_focus_focus (focus_id),
  CONSTRAINT fk_dictation_focus FOREIGN KEY (dictation_id) REFERENCES dictations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nahrávka jedného textu jedným hlasom. Rovnaký text sa nikdy nevyrába dvakrát.
CREATE TABLE IF NOT EXISTS audio_clips (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  voice_id   INT UNSIGNED NOT NULL,
  text_hash  CHAR(64) NOT NULL,
  chars      SMALLINT UNSIGNED NOT NULL,
  bytes      INT UNSIGNED NOT NULL,
  path       VARCHAR(160) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_audio_clips (voice_id, text_hash),
  CONSTRAINT fk_audio_clips_voice FOREIGN KEY (voice_id) REFERENCES voices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stav ozvučenia diktátu daným hlasom.
CREATE TABLE IF NOT EXISTS dictation_audio (
  dictation_id INT UNSIGNED NOT NULL,
  voice_id     INT UNSIGNED NOT NULL,
  status       ENUM('pending','ready','error') NOT NULL DEFAULT 'pending',
  clips_total  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  clips_done   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  error        VARCHAR(255) NOT NULL DEFAULT '',
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (dictation_id, voice_id),
  CONSTRAINT fk_dictation_audio_d FOREIGN KEY (dictation_id) REFERENCES dictations (id) ON DELETE CASCADE,
  CONSTRAINT fk_dictation_audio_v FOREIGN KEY (voice_id) REFERENCES voices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jedno písanie diktátu.
CREATE TABLE IF NOT EXISTS attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  child_id     INT UNSIGNED NULL,
  dictation_id INT UNSIGNED NOT NULL,
  started_at   DATETIME NOT NULL,
  finished_at  DATETIME NULL,
  errors       SMALLINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_attempts_user (user_id, started_at),
  KEY ix_attempts_dictation (dictation_id),
  CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_attempts_child FOREIGN KEY (child_id) REFERENCES children (id) ON DELETE SET NULL,
  CONSTRAINT fk_attempts_dictation FOREIGN KEY (dictation_id) REFERENCES dictations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Diktáty z katalógu, ktoré si používateľ bez predplatného otvoril v danom mesiaci.
CREATE TABLE IF NOT EXISTS unlocks (
  user_id      INT UNSIGNED NOT NULL,
  dictation_id INT UNSIGNED NOT NULL,
  month        CHAR(7) NOT NULL,       -- "2026-11"
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (user_id, dictation_id, month),
  CONSTRAINT fk_unlocks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_unlocks_dictation FOREIGN KEY (dictation_id) REFERENCES dictations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id                INT UNSIGNED NOT NULL,
  stripe_subscription_id VARCHAR(64) NOT NULL,
  plan                   VARCHAR(30) NOT NULL,
  billing_interval       ENUM('month','year') NOT NULL DEFAULT 'month',
  status                 VARCHAR(30) NOT NULL,   -- stav zo Stripe: active, trialing, past_due, canceled...
  current_period_end     DATETIME NULL,
  cancel_at_period_end   TINYINT(1) NOT NULL DEFAULT 0,
  created_at             DATETIME NOT NULL,
  updated_at             DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscriptions_stripe (stripe_subscription_id),
  KEY ix_subscriptions_user (user_id),
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kredity na diktáty na mieru nad rámec mesačného balíčka (+ nákup, − použitie).
CREATE TABLE IF NOT EXISTS credits (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  delta      INT NOT NULL,
  reason     ENUM('welcome','purchase','use','admin','refund') NOT NULL,
  ref        VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_credits_user (user_id),
  UNIQUE KEY uq_credits_ref (user_id, reason, ref),
  CONSTRAINT fk_credits_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Spracované udalosti zo Stripe (aby sa žiadna nezapočítala dvakrát).
CREATE TABLE IF NOT EXISTS stripe_events (
  id          VARCHAR(80) NOT NULL,
  type        VARCHAR(80) NOT NULL,
  received_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hlásenia „Našiel som chybu“.
CREATE TABLE IF NOT EXISTS reports (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NULL,
  dictation_id   INT UNSIGNED NULL,
  voice_id       INT UNSIGNED NULL,
  sentence_index SMALLINT UNSIGNED NULL,
  category       ENUM('text','voice','tech','other') NOT NULL,
  message        TEXT NOT NULL,
  context        TEXT NOT NULL,         -- JSON: adresa stránky, zariadenie, krok diktátu
  status         ENUM('new','resolved','rejected') NOT NULL DEFAULT 'new',
  admin_note     TEXT NULL,
  created_at     DATETIME NOT NULL,
  resolved_at    DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_reports_status (status, created_at),
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_dictation FOREIGN KEY (dictation_id) REFERENCES dictations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fronta úloh pre výrobu katalógu (texty a hlas).
CREATE TABLE IF NOT EXISTS jobs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch        CHAR(12) NOT NULL,
  type         ENUM('text','audio') NOT NULL,
  payload      TEXT NOT NULL,          -- JSON
  status       ENUM('queued','running','done','failed') NOT NULL DEFAULT 'queued',
  dictation_id INT UNSIGNED NULL,
  done_units   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  total_units  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error        VARCHAR(255) NOT NULL DEFAULT '',
  locked_at    DATETIME NULL,
  lock_token   CHAR(16) NULL,          -- kto si úlohu práve vzal
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  finished_at  DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_jobs_queue (status, id),
  KEY ix_jobs_batch (batch)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Skutočná spotreba platených služieb (podklad pre stránku Náklady).
CREATE TABLE IF NOT EXISTS api_usage (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service       ENUM('claude','tts') NOT NULL,
  purpose       ENUM('catalog','user') NOT NULL,
  user_id       INT UNSIGNED NULL,
  dictation_id  INT UNSIGNED NULL,
  input_tokens  INT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  chars         INT UNSIGNED NOT NULL DEFAULT 0,
  cost_usd      DECIMAL(10,5) NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_api_usage_time (created_at),
  KEY ix_api_usage_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Počítadlá na obmedzenie počtu pokusov (prihlasovanie, generovanie, hlásenia).
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket       VARCHAR(120) NOT NULL,
  window_start INT UNSIGNED NOT NULL,
  hits         INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
