<?php
namespace App;

use PDO;
use Exception;

/**
 * TAEF 2027 Speaker Nominations — domain service.
 * Third-party nominations (partner/sponsor/ambassador nominates a speaker),
 * distinct from self-service speaker_applications. Idempotent schema
 * provisioning for SQLite + MySQL, deduplication, admin status workflow.
 */
class SpeakerNominations
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /** @return string[] */
    public static function tracks(): array
    {
        return ['Governance', 'Enterprise', 'Frontier', 'Trade', 'Culture', 'Sustainability'];
    }

    /** @return array<string,string> short label => full track title */
    public static function trackTitles(): array
    {
        return [
            'Governance' => 'Leadership, Governance & Institutional Excellence',
            'Enterprise' => 'Investment, Enterprise & Economic Transformation',
            'Frontier' => 'Technology, Artificial Intelligence & Innovation',
            'Trade' => 'Infrastructure, Trade & Industrialisation',
            'Culture' => "Africa's Creative Economy",
            'Sustainability' => 'Sustainable Development & Social Impact',
        ];
    }

    /** @return string[] */
    public static function formats(): array
    {
        return ['Keynote', 'Plenary', 'Fireside', 'Masterclass'];
    }

    /** @return string[] */
    public static function genders(): array
    {
        return ['Female', 'Male', 'Prefer not to disclose', 'Not known'];
    }

    /** @return string[] */
    public static function statuses(): array
    {
        return ['Pending', 'Under Review', 'Shortlisted', 'Invited', 'Rejected'];
    }

    public function ensureSchema(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS `speaker_nominations` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } else {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS speaker_nominations (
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
                )"
            );
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_speaker_nominations_status ON speaker_nominations(status)');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_speaker_nominations_email_hash ON speaker_nominations(nominator_email_hash)');
        }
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

    public function todayCountForEmailHash(string $emailHash): int
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "SELECT COUNT(*) FROM speaker_nominations WHERE nominator_email_hash = :h AND DATE(created_at) = CURDATE()"
            : "SELECT COUNT(*) FROM speaker_nominations WHERE nominator_email_hash = :h AND DATE(created_at) = DATE('now')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':h' => $emailHash]);
        return (int) $stmt->fetchColumn();
    }

    public function pendingCount(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM speaker_nominations WHERE status = 'Pending'")->fetchColumn();
    }

    /**
     * @return array{ok:bool,status:int,message:string,ref:?string}
     */
    public function submit(array $d): array
    {
        $nomineeKey = self::nomineeKey($d['nominee_name'], $d['nominee_org']);
        $emailHash = Security::emailHash($d['nominator_email']);

        $dup = $this->pdo->prepare(
            'SELECT id FROM speaker_nominations WHERE track = :track AND nominee_key = :key AND nominator_email_hash = :hash LIMIT 1'
        );
        $dup->execute([':track' => $d['track'], ':key' => $nomineeKey, ':hash' => $emailHash]);
        if ($dup->fetch() !== false) {
            return ['ok' => false, 'status' => 409, 'message' => 'You have already nominated this speaker for this track. Additional nominations from other nominators are welcome.', 'ref' => null];
        }

        try {
            $rand = strtoupper(bin2hex(random_bytes(3)));
        } catch (\Throwable $e) {
            $rand = strtoupper(substr(hash('sha256', uniqid('', true)), 0, 6));
        }
        $ref = 'SPK27-' . $rand;
        $exists = $this->pdo->prepare('SELECT id FROM speaker_nominations WHERE public_ref = :ref');
        $exists->execute([':ref' => $ref]);
        if ($exists->fetch() !== false) {
            $ref .= 'X';
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO speaker_nominations
             (public_ref, nominator_name, nominator_org, nominator_title, nominator_email, nominator_email_hash,
              nominator_phone, nominee_name, nominee_title, nominee_org, nominee_country, nominee_email, nominee_key,
              bio, track, session_format, topic, contribution, linkedin_url, speaking_links, publications,
              diversity_text, nominee_gender, confirm_accuracy, confirm_no_guarantee, confirm_nominee_informed,
              status, ip_hash, user_agent_hash)
             VALUES
             (:ref, :nn_name, :nn_org, :nn_title, :nn_email, :nn_hash, :nn_phone,
              :ne_name, :ne_title, :ne_org, :ne_country, :ne_email, :key,
              :bio, :track, :format, :topic, :contrib, :linkedin, :speaking, :pubs,
              :diversity, :gender, :c1, :c2, :c3, \'Pending\', :ip, :ua)'
        );
        $stmt->execute([
            ':ref' => $ref,
            ':nn_name' => $d['nominator_name'],
            ':nn_org' => $d['nominator_org'],
            ':nn_title' => $d['nominator_title'],
            ':nn_email' => strtolower(trim($d['nominator_email'])),
            ':nn_hash' => $emailHash,
            ':nn_phone' => $d['nominator_phone'],
            ':ne_name' => $d['nominee_name'],
            ':ne_title' => $d['nominee_title'],
            ':ne_org' => $d['nominee_org'],
            ':ne_country' => $d['nominee_country'],
            ':ne_email' => strtolower(trim($d['nominee_email'])),
            ':key' => $nomineeKey,
            ':bio' => $d['bio'],
            ':track' => $d['track'],
            ':format' => $d['session_format'],
            ':topic' => $d['topic'],
            ':contrib' => $d['contribution'],
            ':linkedin' => $d['linkedin_url'] !== '' ? $d['linkedin_url'] : null,
            ':speaking' => $d['speaking_links'] !== '' ? $d['speaking_links'] : null,
            ':pubs' => $d['publications'] !== '' ? $d['publications'] : null,
            ':diversity' => $d['diversity_text'],
            ':gender' => $d['nominee_gender'] !== '' ? $d['nominee_gender'] : null,
            ':c1' => $d['confirm_accuracy'] ? 1 : 0,
            ':c2' => $d['confirm_no_guarantee'] ? 1 : 0,
            ':c3' => $d['confirm_nominee_informed'] ? 1 : 0,
            ':ip' => Security::ipHash(),
            ':ua' => Security::userAgentHash(),
        ]);

        return ['ok' => true, 'status' => 201, 'message' => 'Thank you. Your speaker nomination has been received.', 'ref' => $ref, 'id' => (int) $this->pdo->lastInsertId()];
    }

    public function setStatus(int $id, string $status, ?string $note, ?int $adminId = null, ?string $adminUsername = null): array
    {
        if (!in_array($status, self::statuses(), true)) {
            return ['ok' => false, 'message' => 'Invalid status.'];
        }
        $stmt = $this->pdo->prepare('SELECT id FROM speaker_nominations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if ($stmt->fetch() === false) {
            return ['ok' => false, 'message' => 'Nomination not found.'];
        }
        $this->pdo->prepare('UPDATE speaker_nominations SET status = :s, admin_note = :note WHERE id = :id')
            ->execute([':s' => $status, ':note' => $note, ':id' => $id]);

        // Reuse the awards audit log table for admin actions.
        try {
            $a = new Awards();
            $a->audit($adminId, $adminUsername, 'speaker_nomination.' . strtolower(str_replace(' ', '_', $status)), 'speaker_nomination', $id);
        } catch (\Throwable $e) {
            error_log('Speaker nomination audit failed: ' . $e->getMessage());
        }
        return ['ok' => true, 'message' => 'Nomination status updated to ' . $status . '.'];
    }
}
