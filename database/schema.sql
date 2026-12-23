-- =============================================================================
-- The African Executive Feature Summit 2027 Database Schema
-- =============================================================================

CREATE TABLE IF NOT EXISTS registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pass_code VARCHAR(32) UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    company VARCHAR(150) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    industry VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'Delegate',
    status VARCHAR(30) NOT NULL DEFAULT 'Confirmed',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS partner_inquiries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company VARCHAR(150) NOT NULL,
    contact_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    tier_interest VARCHAR(100) NOT NULL,
    budget_range VARCHAR(50),
    message TEXT,
    status VARCHAR(30) NOT NULL DEFAULT 'New',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS speaker_applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    organisation VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    proposed_topic VARCHAR(255) NOT NULL,
    bio TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    organisation VARCHAR(150),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Unread',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS speakers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NOT NULL,
    organisation VARCHAR(150) NOT NULL,
    country VARCHAR(100) NOT NULL,
    country_code VARCHAR(10) NOT NULL,
    category VARCHAR(100) NOT NULL,
    topic VARCHAR(255) NOT NULL,
    bio TEXT NOT NULL,
    photo_url VARCHAR(255) NOT NULL,
    is_keynote INTEGER DEFAULT 0,
    sort_order INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS admin_users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(80) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'superadmin',
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    speaker_id INTEGER,
    track_id VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    stage VARCHAR(100) NOT NULL DEFAULT 'Main Plenary Hall',
    day_date VARCHAR(30) NOT NULL DEFAULT 'Day 1 ~ April 27, 2027',
    start_time VARCHAR(20) NOT NULL DEFAULT '10:00 AM',
    end_time VARCHAR(20) NOT NULL DEFAULT '11:00 AM',
    format VARCHAR(50) NOT NULL DEFAULT 'Keynote Address',
    status VARCHAR(30) NOT NULL DEFAULT 'Scheduled',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- African Excellence Awards 2027 (also provisioned idempotently by App\Awards::ensureSchema)
CREATE TABLE IF NOT EXISTS award_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug VARCHAR(80) UNIQUE NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    eligibility TEXT NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'award',
    candidate_type VARCHAR(20) NOT NULL DEFAULT 'person',
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS award_candidates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    candidate_key VARCHAR(64) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NOT NULL DEFAULT '',
    organisation VARCHAR(180) NOT NULL DEFAULT '',
    country VARCHAR(100) NOT NULL DEFAULT '',
    bio TEXT,
    photo_url VARCHAR(255),
    status VARCHAR(20) NOT NULL DEFAULT 'Shortlisted',
    is_winner INTEGER NOT NULL DEFAULT 0,
    is_featured INTEGER NOT NULL DEFAULT 0,
    votes_count INTEGER NOT NULL DEFAULT 0,
    nominations_count INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME,
    UNIQUE(category_id, candidate_key)
);

CREATE TABLE IF NOT EXISTS award_nominations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_ref VARCHAR(24) UNIQUE NOT NULL,
    category_id INTEGER NOT NULL,
    candidate_id INTEGER,
    nominee_key VARCHAR(64) NOT NULL,
    nominee_name VARCHAR(150) NOT NULL,
    nominee_title VARCHAR(150) NOT NULL DEFAULT '',
    nominee_org VARCHAR(180) NOT NULL,
    nominee_country VARCHAR(100) NOT NULL,
    nominee_email VARCHAR(254),
    nominee_link VARCHAR(255),
    reason TEXT NOT NULL,
    nominator_name VARCHAR(150) NOT NULL,
    nominator_email VARCHAR(254) NOT NULL,
    nominator_email_hash VARCHAR(64) NOT NULL,
    nominator_org VARCHAR(180),
    nominator_country VARCHAR(100),
    relationship VARCHAR(50) NOT NULL DEFAULT 'Member of the Public',
    consent INTEGER NOT NULL DEFAULT 0,
    marketing_optin INTEGER NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    admin_note VARCHAR(500),
    ip_hash VARCHAR(64) NOT NULL,
    user_agent_hash VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS award_votes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    candidate_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    voter_name VARCHAR(150) NOT NULL,
    voter_email_hash VARCHAR(64) NOT NULL,
    voter_country VARCHAR(100),
    marketing_optin INTEGER NOT NULL DEFAULT 0,
    ip_hash VARCHAR(64) NOT NULL,
    user_agent_hash VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(category_id, voter_email_hash)
);

CREATE TABLE IF NOT EXISTS award_audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_id INTEGER,
    admin_username VARCHAR(80),
    action VARCHAR(60) NOT NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id INTEGER,
    details VARCHAR(500),
    ip_hash VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_award_candidates_status ON award_candidates(status);
CREATE INDEX IF NOT EXISTS idx_award_nominations_status ON award_nominations(status);
CREATE INDEX IF NOT EXISTS idx_award_nominations_email_hash ON award_nominations(nominator_email_hash);
CREATE INDEX IF NOT EXISTS idx_award_votes_candidate ON award_votes(candidate_id);

-- TAEF 2027 Speaker Nominations (also provisioned idempotently by App\SpeakerNominations::ensureSchema)
CREATE TABLE IF NOT EXISTS speaker_nominations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_ref VARCHAR(24) UNIQUE NOT NULL,
    nominator_name VARCHAR(150) NOT NULL,
    nominator_org VARCHAR(180) NOT NULL,
    nominator_title VARCHAR(150) NOT NULL,
    nominator_email VARCHAR(254) NOT NULL,
    nominator_email_hash VARCHAR(64) NOT NULL,
    nominator_phone VARCHAR(50) NOT NULL,
    nominee_name VARCHAR(150) NOT NULL,
    nominee_title VARCHAR(150) NOT NULL,
    nominee_org VARCHAR(180) NOT NULL,
    nominee_country VARCHAR(100) NOT NULL,
    nominee_email VARCHAR(254) NOT NULL,
    nominee_key VARCHAR(64) NOT NULL,
    bio TEXT NOT NULL,
    track VARCHAR(50) NOT NULL,
    session_format VARCHAR(50) NOT NULL,
    topic VARCHAR(255) NOT NULL,
    contribution TEXT NOT NULL,
    linkedin_url VARCHAR(255),
    speaking_links TEXT,
    publications TEXT,
    diversity_text TEXT NOT NULL,
    nominee_gender VARCHAR(30),
    confirm_accuracy INTEGER NOT NULL DEFAULT 0,
    confirm_no_guarantee INTEGER NOT NULL DEFAULT 0,
    confirm_nominee_informed INTEGER NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    admin_note VARCHAR(500),
    ip_hash VARCHAR(64) NOT NULL,
    user_agent_hash VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_speaker_nominations_status ON speaker_nominations(status);
CREATE INDEX IF NOT EXISTS idx_speaker_nominations_email_hash ON speaker_nominations(nominator_email_hash);

CREATE TABLE IF NOT EXISTS nominator_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kind VARCHAR(30) NOT NULL,
    nomination_id INTEGER NOT NULL DEFAULT 0,
    nomination_ref VARCHAR(24),
    to_email VARCHAR(254) NOT NULL,
    to_name VARCHAR(150),
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    channel VARCHAR(30) NOT NULL DEFAULT 'auto_thank_you',
    status VARCHAR(20) NOT NULL DEFAULT 'logged',
    admin_username VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_nominator_messages_nomination ON nominator_messages(kind, nomination_id);
