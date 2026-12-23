-- =============================================================================
-- The African Executive Feature Summit 2027
-- Production MySQL Database Schema & Initial Seed Data
-- Character Set: utf8mb4 | Collation: utf8mb4_unicode_ci | Engine: InnoDB
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `african_executive_summit`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `african_executive_summit`;

-- -----------------------------------------------------------------------------
-- Table: registrations
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `registrations`;
CREATE TABLE `registrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pass_code` VARCHAR(32) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NOT NULL DEFAULT '',
    `company` VARCHAR(150) NOT NULL DEFAULT '',
    `job_title` VARCHAR(150) NOT NULL DEFAULT '',
    `industry` VARCHAR(100) NOT NULL DEFAULT '',
    `country` VARCHAR(100) NOT NULL DEFAULT '',
    `category` VARCHAR(50) NOT NULL DEFAULT 'Delegate',
    `status` VARCHAR(30) NOT NULL DEFAULT 'Confirmed',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_registrations_pass_code` (`pass_code`),
    KEY `idx_registrations_email` (`email`),
    KEY `idx_registrations_category` (`category`),
    KEY `idx_registrations_status` (`status`),
    KEY `idx_registrations_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: partner_inquiries
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `partner_inquiries`;
CREATE TABLE `partner_inquiries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company` VARCHAR(150) NOT NULL,
    `contact_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `tier_interest` VARCHAR(100) NOT NULL,
    `budget_range` VARCHAR(50) DEFAULT NULL,
    `message` TEXT DEFAULT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'New',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_partner_inquiries_email` (`email`),
    KEY `idx_partner_inquiries_status` (`status`),
    KEY `idx_partner_inquiries_tier` (`tier_interest`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: speaker_applications
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `speaker_applications`;
CREATE TABLE `speaker_applications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `organisation` VARCHAR(150) NOT NULL,
    `designation` VARCHAR(150) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `proposed_topic` VARCHAR(255) NOT NULL,
    `bio` TEXT NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_speaker_applications_email` (`email`),
    KEY `idx_speaker_applications_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: contact_messages
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `organisation` VARCHAR(150) DEFAULT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Unread',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_messages_email` (`email`),
    KEY `idx_contact_messages_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: speakers
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `speakers`;
CREATE TABLE `speakers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `designation` VARCHAR(150) NOT NULL,
    `organisation` VARCHAR(150) NOT NULL,
    `country` VARCHAR(100) NOT NULL,
    `country_code` VARCHAR(10) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `topic` VARCHAR(255) NOT NULL,
    `bio` TEXT NOT NULL,
    `photo_url` VARCHAR(255) NOT NULL,
    `is_keynote` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_speakers_keynote` (`is_keynote`),
    KEY `idx_speakers_sort_order` (`sort_order`),
    KEY `idx_speakers_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: admin_users
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(80) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) NOT NULL DEFAULT 'superadmin',
    `last_login` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_admin_users_username` (`username`),
    UNIQUE KEY `idx_admin_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: sessions
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `speaker_id` INT UNSIGNED DEFAULT NULL,
    `track_id` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `stage` VARCHAR(100) NOT NULL DEFAULT 'Main Plenary Hall',
    `day_date` VARCHAR(30) NOT NULL DEFAULT 'Day 1 ~ April 27, 2027',
    `start_time` VARCHAR(20) NOT NULL DEFAULT '10:00 AM',
    `end_time` VARCHAR(20) NOT NULL DEFAULT '11:00 AM',
    `format` VARCHAR(50) NOT NULL DEFAULT 'Keynote Address',
    `status` VARCHAR(30) NOT NULL DEFAULT 'Scheduled',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sessions_speaker_id` (`speaker_id`),
    KEY `idx_sessions_track_id` (`track_id`),
    KEY `idx_sessions_day_date` (`day_date`),
    CONSTRAINT `fk_sessions_speaker` FOREIGN KEY (`speaker_id`) REFERENCES `speakers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- INITIAL SEED DATA (Mirrors the SQLite Dataset)
-- =============================================================================

-- 1. Confirmed Summit Speakers
INSERT INTO `speakers` (`id`, `full_name`, `designation`, `organisation`, `country`, `country_code`, `category`, `topic`, `bio`, `photo_url`, `is_keynote`, `sort_order`)
VALUES
(
    8,
    'Hon. Aden Duale',
    'Cabinet Secretary, Health (Chief Guest)',
    'Government of Kenya',
    'Kenya',
    'KE',
    'Corporate & Institutional Leaders',
    'Opening Ministerial Plenary: Sovereign Infrastructure, Continental Health Systems & Economic Resilience',
    'Distinguished Cabinet Secretary of Kenya serving as the official Summit Chief Guest, delivering the inaugural ministerial address on continental resilience, cross-border health technology, and pan-African collaboration.',
    'assets/images/chief-guest-aden-duale.jpg',
    1,
    0
),
(
    1,
    'Mbali Sebapu',
    'Founder & Group CEO',
    'Hermosa Flor Holdings',
    'South Africa',
    'ZA',
    'Business Founders & Entrepreneurs',
    'Building Continental Brand Equity and High-Growth Consumer Enterprises',
    'Celebrated entrepreneur and visionary corporate leader redefining the African beauty and luxury retail ecosystem, pioneering cross-border distribution and sustainable manufacturing.',
    'assets/images/vip-delegate-poster.jpg',
    1,
    1
),
(
    2,
    'Dr. Kwame Mensah',
    'Executive Vice Chairman',
    'Pan-African Infrastructure Fund',
    'Ghana',
    'GH',
    'Corporate & Institutional Leaders',
    'Financing Continental Energy Transition and AfCFTA Trade Corridors',
    'Senior economic strategist with over two decades of experience structuring sovereign infrastructure syndications, deep-sea logistics ports, and regional rail networks.',
    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=600&q=80',
    1,
    2
),
(
    3,
    'Amina Wambui',
    'Chief Technology Officer',
    'Apex Sovereign AI Labs',
    'Kenya',
    'KE',
    'Technology & Digital Transformation Leaders',
    'Deploying Sovereign AI Infrastructure & Localized LLMs for African Enterprise',
    'Pioneering artificial intelligence researcher and systems architect engineering large-scale foundational models adapted to African linguistic and financial structures.',
    'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=600&q=80',
    1,
    3
),
(
    4,
    'Farouk El-Sayed',
    'Managing Partner',
    'Nile Frontier Capital',
    'Egypt',
    'EG',
    'Investors & Financial Leaders',
    'The Next Era of Pan-African Private Equity: Cross-Border Buyouts & Valuations',
    'Oversees a $500M buyout portfolio across North, West, and East Africa focusing on industrial manufacturing, agritech logistics, and digital banking platforms.',
    'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=600&q=80',
    0,
    4
),
(
    5,
    'Ngozi Okonjo-Adeyemi',
    'Head of Trade Policy & Regional Integration',
    'AfCFTA Strategic Advisory Council',
    'Nigeria',
    'NG',
    'Industry Experts & Innovators',
    'Unlocking the $3.4T Single Market: Overcoming Border Friction & Digital Tariff Systems',
    'Renowned international trade economist spearheading digital customs harmonization and intra-African tariff reduction agreements across 54 member states.',
    'https://images.unsplash.com/photo-1580894732444-8ecded7900cd?auto=format&fit=crop&w=600&q=80',
    1,
    5
),
(
    6,
    'Jean-Luc Habimana',
    'Co-Founder & Managing Director',
    'Kigali Quantum Robotics',
    'Rwanda',
    'RW',
    'Emerging African Leaders',
    'Next-Gen Robotics & Autonomous Supply Chains for High-Density African Hubs',
    'Forbes 30 Under 30 honoree building hardware automation systems and autonomous logistics drones servicing rural hospitals and distributed agricultural hubs.',
    'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=600&q=80',
    0,
    6
),
(
    7,
    'Dr. Sarah Mensah',
    'Executive Director',
    'Pan-African Sovereign Fintech',
    'Pan-African',
    'AF',
    'Technology & Digital Transformation Leaders',
    'Decentralized Cross-Border Remittances',
    'Renowned fintech economist and central banking advisor.',
    'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=600&q=80',
    0,
    10
) ON DUPLICATE KEY UPDATE `full_name`=`full_name`;

-- 2. Summit Plenary Sessions
INSERT INTO `sessions` (`id`, `speaker_id`, `track_id`, `title`, `stage`, `day_date`, `start_time`, `end_time`, `format`, `status`)
VALUES
(
    1,
    1,
    'leadership',
    'Plenary Opening Address: The Architecture of African Enterprise',
    'Main Plenary Hall ~ JW Marriott',
    'Day 1 ~ April 27, 2027',
    '09:30 AM',
    '10:30 AM',
    'Keynote Address',
    'Scheduled'
),
(
    2,
    3,
    'innovation-tech',
    'Deploying Sovereign AI Infrastructure & Enterprise Foundations',
    'Nairobi Frontier Stage',
    'Day 1 ~ April 27, 2027',
    '11:00 AM',
    '12:15 PM',
    'Executive Panel',
    'Scheduled'
),
(
    3,
    5,
    'investment-trade',
    'Unlocking the $3.4T Single Market: Cross-Border Tariff Harmonization',
    'AfCFTA Bilateral Room',
    'Day 1 ~ April 27, 2027',
    '02:00 PM',
    '03:30 PM',
    'Closed-Door Deal Roundtable',
    'Scheduled'
) ON DUPLICATE KEY UPDATE `title`=`title`;

-- -----------------------------------------------------------------------------
-- African Excellence Awards 2027 (non-destructive append; categories are seeded
-- idempotently by App\Awards::ensureSchema at runtime)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `award_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(80) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `eligibility` TEXT NOT NULL,
    `icon` VARCHAR(50) NOT NULL DEFAULT 'award',
    `candidate_type` VARCHAR(20) NOT NULL DEFAULT 'person',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_award_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `award_candidates` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `candidate_key` VARCHAR(64) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `designation` VARCHAR(150) NOT NULL DEFAULT '',
    `organisation` VARCHAR(180) NOT NULL DEFAULT '',
    `country` VARCHAR(100) NOT NULL DEFAULT '',
    `bio` TEXT DEFAULT NULL,
    `photo_url` VARCHAR(255) DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Shortlisted',
    `is_winner` TINYINT(1) NOT NULL DEFAULT 0,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `votes_count` INT NOT NULL DEFAULT 0,
    `nominations_count` INT NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_award_candidates_cat_key` (`category_id`, `candidate_key`),
    KEY `idx_award_candidates_status` (`status`),
    KEY `idx_award_candidates_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `award_nominations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `public_ref` VARCHAR(24) NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `candidate_id` INT UNSIGNED DEFAULT NULL,
    `nominee_key` VARCHAR(64) NOT NULL,
    `nominee_name` VARCHAR(150) NOT NULL,
    `nominee_title` VARCHAR(150) NOT NULL DEFAULT '',
    `nominee_org` VARCHAR(180) NOT NULL,
    `nominee_country` VARCHAR(100) NOT NULL,
    `nominee_email` VARCHAR(254) DEFAULT NULL,
    `nominee_link` VARCHAR(255) DEFAULT NULL,
    `reason` TEXT NOT NULL,
    `nominator_name` VARCHAR(150) NOT NULL,
    `nominator_email` VARCHAR(254) NOT NULL,
    `nominator_email_hash` VARCHAR(64) NOT NULL,
    `nominator_org` VARCHAR(180) DEFAULT NULL,
    `nominator_country` VARCHAR(100) DEFAULT NULL,
    `relationship` VARCHAR(50) NOT NULL DEFAULT 'Member of the Public',
    `consent` TINYINT(1) NOT NULL DEFAULT 0,
    `marketing_optin` TINYINT(1) NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
    `admin_note` VARCHAR(500) DEFAULT NULL,
    `ip_hash` VARCHAR(64) NOT NULL,
    `user_agent_hash` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_award_nominations_ref` (`public_ref`),
    KEY `idx_award_nominations_status` (`status`),
    KEY `idx_award_nominations_category` (`category_id`),
    KEY `idx_award_nominations_email_hash` (`nominator_email_hash`),
    KEY `idx_award_nominations_nominee` (`category_id`, `nominee_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `award_votes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `candidate_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `voter_name` VARCHAR(150) NOT NULL,
    `voter_email_hash` VARCHAR(64) NOT NULL,
    `voter_country` VARCHAR(100) DEFAULT NULL,
    `marketing_optin` TINYINT(1) NOT NULL DEFAULT 0,
    `ip_hash` VARCHAR(64) NOT NULL,
    `user_agent_hash` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_award_votes_cat_email` (`category_id`, `voter_email_hash`),
    KEY `idx_award_votes_candidate` (`candidate_id`),
    KEY `idx_award_votes_ip` (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `award_audit_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED DEFAULT NULL,
    `admin_username` VARCHAR(80) DEFAULT NULL,
    `action` VARCHAR(60) NOT NULL,
    `entity_type` VARCHAR(60) NOT NULL,
    `entity_id` INT UNSIGNED DEFAULT NULL,
    `details` VARCHAR(500) DEFAULT NULL,
    `ip_hash` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_award_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- TAEF 2027 Speaker Nominations (also provisioned idempotently at runtime)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `speaker_nominations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `public_ref` VARCHAR(24) NOT NULL,
    `nominator_name` VARCHAR(150) NOT NULL,
    `nominator_org` VARCHAR(180) NOT NULL,
    `nominator_title` VARCHAR(150) NOT NULL,
    `nominator_email` VARCHAR(254) NOT NULL,
    `nominator_email_hash` VARCHAR(64) NOT NULL,
    `nominator_phone` VARCHAR(50) NOT NULL,
    `nominee_name` VARCHAR(150) NOT NULL,
    `nominee_title` VARCHAR(150) NOT NULL,
    `nominee_org` VARCHAR(180) NOT NULL,
    `nominee_country` VARCHAR(100) NOT NULL,
    `nominee_email` VARCHAR(254) NOT NULL,
    `nominee_key` VARCHAR(64) NOT NULL,
    `bio` TEXT NOT NULL,
    `track` VARCHAR(50) NOT NULL,
    `session_format` VARCHAR(50) NOT NULL,
    `topic` VARCHAR(255) NOT NULL,
    `contribution` TEXT NOT NULL,
    `linkedin_url` VARCHAR(255) DEFAULT NULL,
    `speaking_links` TEXT DEFAULT NULL,
    `publications` TEXT DEFAULT NULL,
    `diversity_text` TEXT NOT NULL,
    `nominee_gender` VARCHAR(30) DEFAULT NULL,
    `confirm_accuracy` TINYINT(1) NOT NULL DEFAULT 0,
    `confirm_no_guarantee` TINYINT(1) NOT NULL DEFAULT 0,
    `confirm_nominee_informed` TINYINT(1) NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
    `admin_note` VARCHAR(500) DEFAULT NULL,
    `ip_hash` VARCHAR(64) NOT NULL,
    `user_agent_hash` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_speaker_nominations_ref` (`public_ref`),
    KEY `idx_speaker_nominations_status` (`status`),
    KEY `idx_speaker_nominations_track` (`track`),
    KEY `idx_speaker_nominations_email_hash` (`nominator_email_hash`),
    KEY `idx_speaker_nominations_nominee` (`nominee_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nominator_messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kind` VARCHAR(30) NOT NULL,
    `nomination_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `nomination_ref` VARCHAR(24) DEFAULT NULL,
    `to_email` VARCHAR(254) NOT NULL,
    `to_name` VARCHAR(150) DEFAULT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` TEXT NOT NULL,
    `channel` VARCHAR(30) NOT NULL DEFAULT 'auto_thank_you',
    `status` VARCHAR(20) NOT NULL DEFAULT 'logged',
    `admin_username` VARCHAR(100) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_nominator_messages_nomination` (`kind`, `nomination_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
