<?php
namespace App;

use PDO;
use Exception;

/**
 * African Excellence Awards 2027 — domain service.
 *
 * Owns schema provisioning (idempotent, works for both the existing
 * SQLite deployment and production MySQL), category seeding, phase
 * calculation, nomination/vote persistence and admin shortlisting.
 * All queries are prepared statements; vote increments are atomic.
 */
class Awards
{
    private PDO $pdo;
    private array $config;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->config = require __DIR__ . '/../config/awards.php';
    }

    public function config(): array
    {
        return $this->config;
    }

    /* -------------------------------------------------------------- Schema */

    public function ensureSchema(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $isMysql = $driver === 'mysql';

        $statements = $isMysql ? [
            "CREATE TABLE IF NOT EXISTS `award_categories` (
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
                PRIMARY KEY (`id`), UNIQUE KEY `uq_award_categories_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `award_candidates` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL,
                `candidate_key` VARCHAR(64) NOT NULL,
                `full_name` VARCHAR(150) NOT NULL,
                `designation` VARCHAR(150) NOT NULL DEFAULT '',
                `organisation` VARCHAR(180) NOT NULL DEFAULT '',
                `country` VARCHAR(100) NOT NULL DEFAULT '',
                `bio` TEXT,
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `award_nominations` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `award_votes` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `award_audit_log` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] : [
            "CREATE TABLE IF NOT EXISTS award_categories (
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
            )",
            "CREATE TABLE IF NOT EXISTS award_candidates (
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
            )",
            "CREATE TABLE IF NOT EXISTS award_nominations (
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
            )",
            "CREATE TABLE IF NOT EXISTS award_votes (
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
            )",
            "CREATE TABLE IF NOT EXISTS award_audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER,
                admin_username VARCHAR(80),
                action VARCHAR(60) NOT NULL,
                entity_type VARCHAR(60) NOT NULL,
                entity_id INTEGER,
                details VARCHAR(500),
                ip_hash VARCHAR(64) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
        ];

        foreach ($statements as $sql) {
            $this->pdo->exec($sql);
        }
        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_award_candidates_status ON award_candidates(status)',
            'CREATE INDEX IF NOT EXISTS idx_award_nominations_status ON award_nominations(status)',
            'CREATE INDEX IF NOT EXISTS idx_award_nominations_email_hash ON award_nominations(nominator_email_hash)',
            'CREATE INDEX IF NOT EXISTS idx_award_votes_candidate ON award_votes(candidate_id)',
        ] as $indexSql) {
            if (!$isMysql) {
                $this->pdo->exec($indexSql);
            }
        }

        $this->seedCategories();
    }

    private function seedCategories(): void
    {
        // Get valid slugs from config
        $validSlugs = array_column($this->config['categories'], 'slug');
        $placeholders = implode(',', array_fill(0, count($validSlugs), '?'));
        
        // Remove categories no longer in config
        if ($validSlugs) {
            $delStmt = $this->pdo->prepare("DELETE FROM award_categories WHERE slug NOT IN ($placeholders)");
            $delStmt->execute($validSlugs);
        }
        
        $check = $this->pdo->prepare('SELECT id FROM award_categories WHERE slug = :slug');
        $insert = $this->pdo->prepare(
            'INSERT INTO award_categories (slug, title, description, eligibility, icon, candidate_type, sort_order, is_active)
             VALUES (:slug, :title, :description, :eligibility, :icon, :candidate_type, :sort_order, 1)'
        );
        $update = $this->pdo->prepare(
            'UPDATE award_categories SET title = :title, description = :description, eligibility = :eligibility, icon = :icon, candidate_type = :candidate_type, sort_order = :sort_order, is_active = 1 WHERE slug = :slug'
        );
        foreach ($this->config['categories'] as $i => $cat) {
            $check->execute([':slug' => $cat['slug']]);
            if ($check->fetch() === false) {
                $insert->execute([
                    ':slug' => $cat['slug'],
                    ':title' => $cat['title'],
                    ':description' => $cat['description'],
                    ':eligibility' => $cat['eligibility'],
                    ':icon' => $cat['icon'],
                    ':candidate_type' => $cat['candidate_type'],
                    ':sort_order' => $i + 1,
                ]);
            } else {
                // Update existing category in case config changed
                $update->execute([
                    ':slug' => $cat['slug'],
                    ':title' => $cat['title'],
                    ':description' => $cat['description'],
                    ':eligibility' => $cat['eligibility'],
                    ':icon' => $cat['icon'],
                    ':candidate_type' => $cat['candidate_type'],
                    ':sort_order' => $i + 1,
                ]);
            }
        }
    }

    /* --------------------------------------------------------------- Phase */

    /** @return array{key:string,label:string,nominations_open:bool,voting_open:bool,next_deadline_ts:?int,next_deadline_label:string} */
    public function phase(): array
    {
        $tz = new \DateTimeZone('Africa/Nairobi');
        $now = new \DateTimeImmutable('now', $tz);
        $t = $this->config['timeline'];
        $at = fn(string $iso) => new \DateTimeImmutable($t[$iso], $tz);

        $nomOpen = $at('nominations_open');
        $nomClose = $at('nominations_close')->modify('+1 second');
        $voteOpen = $at('voting_open');
        $voteClose = $at('voting_close')->modify('+1 second');

        $key = 'upcoming';
        $nextTs = null;
        $nextLabel = '';
        if ($now < $nomOpen) {
            $key = 'upcoming'; $nextTs = $nomOpen->getTimestamp(); $nextLabel = 'Nominations open';
        } elseif ($now < $nomClose) {
            $key = 'nominations'; $nextTs = $nomClose->getTimestamp(); $nextLabel = 'Nominations close';
        } elseif ($now < $voteOpen) {
            $key = 'verification'; $nextTs = $voteOpen->getTimestamp(); $nextLabel = 'Public voting opens';
        } elseif ($now < $voteClose) {
            $key = 'voting'; $nextTs = $voteClose->getTimestamp(); $nextLabel = 'Public voting closes';
        } else {
            $key = 'results'; $nextLabel = 'Winners revealed at the Gala';
        }

        $labels = [
            'upcoming' => 'Nominations opening soon',
            'nominations' => 'Nominations open',
            'verification' => 'Verification & shortlisting',
            'voting' => 'Public voting open',
            'results' => 'Results & Gala reveal',
        ];

        $forced = getenv('AWARDS_FORCE_PHASE') ?: '';
        if (in_array($forced, array_keys($labels), true)) {
            $key = $forced;
            // Keep a sane countdown anchored to the real matching deadline where possible.
            if ($key === 'nominations') { $nextTs = $nomClose->getTimestamp(); $nextLabel = 'Nominations close'; }
            if ($key === 'voting') { $nextTs = $voteClose->getTimestamp(); $nextLabel = 'Public voting closes'; }
            if ($key === 'verification') { $nextTs = $voteOpen->getTimestamp(); $nextLabel = 'Public voting opens'; }
        }

        return [
            'key' => $key,
            'label' => $labels[$key],
            'nominations_open' => $key === 'nominations',
            'voting_open' => $key === 'voting',
            'next_deadline_ts' => $nextTs,
            'next_deadline_label' => $nextLabel,
        ];
    }

    /* ------------------------------------------------------------- Queries */

    public function categoriesWithCounts(): array
    {
        $rows = $this->pdo->query(
            'SELECT c.*, COUNT(DISTINCT cand.id) AS candidate_count,
                    COALESCE(SUM(cand.votes_count), 0) AS vote_total
             FROM award_categories c
             LEFT JOIN award_candidates cand
               ON cand.category_id = c.id AND cand.status = \'Shortlisted\'
             WHERE c.is_active = 1
             GROUP BY c.id
             ORDER BY c.sort_order ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['candidate_count'] = (int) $row['candidate_count'];
            $row['vote_total'] = (int) $row['vote_total'];
        }
        unset($row);
        return $rows;
    }

    public function categoryBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM award_categories WHERE slug = :slug AND is_active = 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function candidates(?string $categorySlug = null): array
    {
        $sql = 'SELECT cand.*, c.slug AS category_slug, c.title AS category_title, c.candidate_type
                FROM award_candidates cand
                JOIN award_categories c ON c.id = cand.category_id
                WHERE cand.status = \'Shortlisted\'';
        $params = [];
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= ' AND c.slug = :slug';
            $params[':slug'] = $categorySlug;
        }
        $sql .= ' ORDER BY cand.category_id ASC, cand.is_featured DESC, cand.votes_count DESC, cand.full_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $maxByCategory = [];
        foreach ($rows as $r) {
            $maxByCategory[$r['category_id']] = max($maxByCategory[$r['category_id']] ?? 0, (int) $r['votes_count']);
        }
        $totals = [];
        foreach ($rows as $r) {
            $totals[$r['category_id']] = ($totals[$r['category_id']] ?? 0) + (int) $r['votes_count'];
        }
        foreach ($rows as &$r) {
            $r['votes_count'] = (int) $r['votes_count'];
            $r['nominations_count'] = (int) $r['nominations_count'];
            $r['is_winner'] = (int) $r['is_winner'];
            $r['is_featured'] = (int) $r['is_featured'];
            $max = $maxByCategory[$r['category_id']] ?? 0;
            $r['vote_percent'] = $max > 0 ? round(((int) $r['votes_count'] / $max) * 100, 1) : 0.0;
            $r['category_vote_total'] = (int) ($totals[$r['category_id']] ?? 0);
        }
        unset($r);
        return $rows;
    }

    public function stats(): array
    {
        $nominations = (int) $this->pdo->query("SELECT COUNT(*) FROM award_nominations WHERE status != 'Rejected'")->fetchColumn();
        $votes = (int) $this->pdo->query('SELECT COUNT(*) FROM award_votes')->fetchColumn();
        $candidates = (int) $this->pdo->query("SELECT COUNT(*) FROM award_candidates WHERE status = 'Shortlisted'")->fetchColumn();
        $countries = (int) $this->pdo->query("SELECT COUNT(DISTINCT nominee_country) FROM award_nominations")->fetchColumn();
        return [
            'nominations' => $nominations,
            'votes' => $votes,
            'candidates' => $candidates,
            'countries' => $countries,
            'categories' => count($this->config['categories']),
        ];
    }

    public static function nomineeKey(string $name, string $organisation): string
    {
        $normalise = static function (string $value): string {
            $value = mb_strtolower(trim($value));
            $value = preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? $value;
            return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
        };
        return hash('sha256', $normalise($name) . '|' . $normalise($organisation));
    }

    private function newPublicRef(): string
    {
        try {
            $rand = strtoupper(bin2hex(random_bytes(3)));
        } catch (\Throwable $e) {
            $rand = strtoupper(substr(hash('sha256', uniqid('', true)), 0, 6));
        }
        return 'AEF27-' . $rand;
    }

    /* ---------------------------------------------------------- Nominations */

    public function nominationsTodayForEmailHash(string $emailHash): int
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "SELECT COUNT(*) FROM award_nominations WHERE nominator_email_hash = :h AND DATE(created_at) = CURDATE()"
            : "SELECT COUNT(*) FROM award_nominations WHERE nominator_email_hash = :h AND DATE(created_at) = DATE('now')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':h' => $emailHash]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{ok:bool,status:int,message:string,ref:?string}
     */
    public function submitNomination(array $d): array
    {
        $nomineeKey = self::nomineeKey($d['nominee_name'], $d['nominee_org']);
        $emailHash = Security::emailHash($d['nominator_email']);

        $dup = $this->pdo->prepare(
            'SELECT id FROM award_nominations
             WHERE category_id = :cat AND nominee_key = :key AND nominator_email_hash = :hash
             LIMIT 1'
        );
        $dup->execute([':cat' => $d['category_id'], ':key' => $nomineeKey, ':hash' => $emailHash]);
        if ($dup->fetch() !== false) {
            return ['ok' => false, 'status' => 409, 'message' => 'You have already nominated this person in this category. Multiple nominations from different nominators help strengthen a case.', 'ref' => null];
        }

        $ref = $this->newPublicRef();
        // Extremely unlikely collision guard.
        $exists = $this->pdo->prepare('SELECT id FROM award_nominations WHERE public_ref = :ref');
        $exists->execute([':ref' => $ref]);
        if ($exists->fetch() !== false) {
            $ref = $this->newPublicRef() . 'X';
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO award_nominations
             (public_ref, category_id, nominee_key, nominee_name, nominee_title, nominee_org, nominee_country,
              nominee_email, nominee_link, reason, nominator_name, nominator_email, nominator_email_hash,
              nominator_org, nominator_country, relationship, consent, marketing_optin, status, ip_hash, user_agent_hash)
             VALUES
             (:ref, :cat, :key, :nname, :ntitle, :norg, :ncountry, :nemail, :nlink, :reason,
              :name, :email, :hash, :org, :country, :rel, :consent, :optin, \'Pending\', :ip, :ua)'
        );
        $stmt->execute([
            ':ref' => $ref,
            ':cat' => $d['category_id'],
            ':key' => $nomineeKey,
            ':nname' => $d['nominee_name'],
            ':ntitle' => $d['nominee_title'],
            ':norg' => $d['nominee_org'],
            ':ncountry' => $d['nominee_country'],
            ':nemail' => $d['nominee_email'] !== '' ? $d['nominee_email'] : null,
            ':nlink' => $d['nominee_link'] !== '' ? $d['nominee_link'] : null,
            ':reason' => $d['reason'],
            ':name' => $d['nominator_name'],
            ':email' => strtolower(trim($d['nominator_email'])),
            ':hash' => $emailHash,
            ':org' => $d['nominator_org'] !== '' ? $d['nominator_org'] : null,
            ':country' => $d['nominator_country'] !== '' ? $d['nominator_country'] : null,
            ':rel' => $d['relationship'],
            ':consent' => $d['consent'] ? 1 : 0,
            ':optin' => $d['marketing_optin'] ? 1 : 0,
            ':ip' => Security::ipHash(),
            ':ua' => Security::userAgentHash(),
        ]);

        return ['ok' => true, 'status' => 201, 'message' => 'Thank you. Your nomination has been received and logged confidentially for verification.', 'ref' => $ref, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /* ---------------------------------------------------------------- Votes */

    /**
     * @return array{ok:bool,status:int,message:string,candidate:?array}
     */
    public function castVote(array $d): array
    {
        $emailHash = Security::emailHash($d['voter_email']);

        $this->pdo->beginTransaction();
        try {
            $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $lockClause = $driver === 'mysql' ? ' FOR UPDATE' : '';
            $stmt = $this->pdo->prepare(
                "SELECT cand.*, c.slug AS category_slug
                 FROM award_candidates cand
                 JOIN award_categories c ON c.id = cand.category_id
                 WHERE cand.id = :id AND cand.status = 'Shortlisted'" . $lockClause
            );
            $stmt->execute([':id' => $d['candidate_id']]);
            $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($candidate === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'status' => 404, 'message' => 'This candidate is not on the current shortlist.', 'candidate' => null];
            }

            $dup = $this->pdo->prepare('SELECT id FROM award_votes WHERE category_id = :cat AND voter_email_hash = :hash LIMIT 1');
            $dup->execute([':cat' => $candidate['category_id'], ':hash' => $emailHash]);
            if ($dup->fetch() !== false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'status' => 409, 'message' => 'You have already cast a vote in this category. One vote per category, per email address.', 'candidate' => null];
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO award_votes (candidate_id, category_id, voter_name, voter_email_hash, voter_country, marketing_optin, ip_hash, user_agent_hash)
                 VALUES (:cand, :cat, :name, :hash, :country, :optin, :ip, :ua)'
            );
            $ins->execute([
                ':cand' => $candidate['id'],
                ':cat' => $candidate['category_id'],
                ':name' => $d['voter_name'],
                ':hash' => $emailHash,
                ':country' => $d['voter_country'] !== '' ? $d['voter_country'] : null,
                ':optin' => $d['marketing_optin'] ? 1 : 0,
                ':ip' => Security::ipHash(),
                ':ua' => Security::userAgentHash(),
            ]);

            $upd = $this->pdo->prepare('UPDATE award_candidates SET votes_count = votes_count + 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
            $upd->execute([':id' => $candidate['id']]);

            $this->pdo->commit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // Unique-constraint race (SQLite 23000 / MySQL 23000).
            if (strpos((string) $e->getCode(), '23000') !== false) {
                return ['ok' => false, 'status' => 409, 'message' => 'You have already cast a vote in this category. One vote per category, per email address.', 'candidate' => null];
            }
            error_log('Award vote error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'message' => 'Your vote could not be recorded. Please try again shortly.', 'candidate' => null];
        }

        $fresh = $this->pdo->prepare('SELECT id, category_id, votes_count FROM award_candidates WHERE id = :id');
        $fresh->execute([':id' => $d['candidate_id']]);
        $row = $fresh->fetch(PDO::FETCH_ASSOC);
        $totalStmt = $this->pdo->prepare("SELECT COALESCE(SUM(votes_count),0) FROM award_candidates WHERE category_id = :cat AND status = 'Shortlisted'");
        $totalStmt->execute([':cat' => $row['category_id']]);
        $row['category_vote_total'] = (int) $totalStmt->fetchColumn();
        $row['votes_count'] = (int) $row['votes_count'];

        return ['ok' => true, 'status' => 200, 'message' => 'Your vote has been recorded. Thank you for recognising African excellence.', 'candidate' => $row];
    }

    /* ---------------------------------------------------------------- Admin */

    public function audit(?int $adminId, ?string $adminUsername, string $action, string $entityType, ?int $entityId, ?string $details = null): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO award_audit_log (admin_id, admin_username, action, entity_type, entity_id, details, ip_hash)
                 VALUES (:aid, :auser, :action, :etype, :eid, :details, :ip)'
            );
            $stmt->execute([
                ':aid' => $adminId,
                ':auser' => $adminUsername,
                ':action' => $action,
                ':etype' => $entityType,
                ':eid' => $entityId,
                ':details' => $details !== null ? mb_substr($details, 0, 500) : null,
                ':ip' => Security::ipHash(),
            ]);
        } catch (\Throwable $e) {
            error_log('Award audit log failed: ' . $e->getMessage());
        }
    }

    public function shortlistNomination(int $nominationId, ?int $adminId = null, ?string $adminUsername = null): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM award_nominations WHERE id = :id');
            $stmt->execute([':id' => $nominationId]);
            $nom = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($nom === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Nomination not found.'];
            }

            $key = $nom['nominee_key'];
            $existing = $this->pdo->prepare('SELECT id FROM award_candidates WHERE category_id = :cat AND candidate_key = :key');
            $existing->execute([':cat' => $nom['category_id'], ':key' => $key]);
            $existingRow = $existing->fetch(PDO::FETCH_ASSOC);

            if ($existingRow === false) {
                $ins = $this->pdo->prepare(
                    'INSERT INTO award_candidates (category_id, candidate_key, full_name, designation, organisation, country, bio, status, nominations_count)
                     VALUES (:cat, :key, :name, :title, :org, :country, :bio, \'Shortlisted\', 1)'
                );
                $bio = mb_strlen($nom['reason']) > 600 ? mb_substr($nom['reason'], 0, 600) : $nom['reason'];
                $ins->execute([
                    ':cat' => $nom['category_id'],
                    ':key' => $key,
                    ':name' => $nom['nominee_name'],
                    ':title' => $nom['nominee_title'],
                    ':org' => $nom['nominee_org'],
                    ':country' => $nom['nominee_country'],
                    ':bio' => $bio,
                ]);
                $candidateId = (int) $this->pdo->lastInsertId();
            } else {
                $candidateId = (int) $existingRow['id'];
                $this->pdo->prepare("UPDATE award_candidates SET status = 'Shortlisted', updated_at = CURRENT_TIMESTAMP WHERE id = :id")
                    ->execute([':id' => $candidateId]);
            }

            // Link every corroborating nomination for the same nominee.
            $link = $this->pdo->prepare(
                "UPDATE award_nominations SET candidate_id = :cid, status = 'Shortlisted'
                 WHERE category_id = :cat AND nominee_key = :key AND status != 'Rejected'"
            );
            $link->execute([':cid' => $candidateId, ':cat' => $nom['category_id'], ':key' => $key]);

            $count = $this->pdo->prepare('SELECT COUNT(*) FROM award_nominations WHERE candidate_id = :cid');
            $count->execute([':cid' => $candidateId]);
            $this->pdo->prepare('UPDATE award_candidates SET nominations_count = :n WHERE id = :id')
                ->execute([':n' => (int) $count->fetchColumn(), ':id' => $candidateId]);

            $this->pdo->commit();
            $this->audit($adminId, $adminUsername, 'nomination.shortlisted', 'nomination', $nominationId, 'Candidate #' . $candidateId);
            return ['ok' => true, 'message' => 'Nominee shortlisted and published to public voting.', 'candidate_id' => $candidateId];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Award shortlist error: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Shortlisting failed. Please try again.'];
        }
    }

    public function setWinner(int $candidateId, ?int $adminId = null, ?string $adminUsername = null): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM award_candidates WHERE id = :id');
            $stmt->execute([':id' => $candidateId]);
            $cand = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cand === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Candidate not found.'];
            }
            $this->pdo->prepare('UPDATE award_candidates SET is_winner = 0 WHERE category_id = :cat')
                ->execute([':cat' => $cand['category_id']]);
            $this->pdo->prepare("UPDATE award_candidates SET is_winner = 1, status = 'Shortlisted', updated_at = CURRENT_TIMESTAMP WHERE id = :id")
                ->execute([':id' => $candidateId]);
            $this->pdo->commit();
            $this->audit($adminId, $adminUsername, 'candidate.winner', 'candidate', $candidateId, 'Category #' . $cand['category_id']);
            return ['ok' => true, 'message' => 'Winner recorded for this category.'];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Could not record winner.'];
        }
    }

    public function setCandidateStatus(int $candidateId, string $status, ?int $adminId = null, ?string $adminUsername = null): array
    {
        if (!in_array($status, ['Shortlisted', 'Withdrawn'], true)) {
            return ['ok' => false, 'message' => 'Invalid candidate status.'];
        }
        $stmt = $this->pdo->prepare('SELECT id FROM award_candidates WHERE id = :id');
        $stmt->execute([':id' => $candidateId]);
        if ($stmt->fetch() === false) {
            return ['ok' => false, 'message' => 'Candidate not found.'];
        }
        $this->pdo->prepare('UPDATE award_candidates SET status = :s, is_winner = 0, updated_at = CURRENT_TIMESTAMP WHERE id = :id')
            ->execute([':s' => $status, ':id' => $candidateId]);
        $this->audit($adminId, $adminUsername, 'candidate.' . strtolower($status), 'candidate', $candidateId);
        return ['ok' => true, 'message' => 'Candidate status updated.'];
    }
}
