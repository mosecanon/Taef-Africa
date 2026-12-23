<?php
namespace App;

use PDO;

/**
 * Nominator thank-you + reply messaging for TAEF 2027.
 *
 * - Automatically thanks every nominator the moment a nomination is recorded
 *   (speaker nominations and award nominations).
 * - Powers the admin "Reply / Thank you" action in both nomination desks.
 * - Every message is logged in `nominator_messages`, even when the hosting
 *   mail transport cannot accept it, so the secretariat always has a record
 *   (and the admin UI also offers a mailto: fallback link).
 *
 * Sending uses PHP mail() with the summit domain address as From — on cPanel
 * that is delivered by the server's own mail system. Override with the
 * TAEF_MAIL_FROM environment variable if a different sender is preferred.
 */
class NominatorMailer
{
    public const KIND_SPEAKER = 'speaker_nomination';
    public const KIND_AWARD = 'award_nomination';

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function ensureSchema(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS `nominator_messages` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } else {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS nominator_messages (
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
                )"
            );
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_nominator_messages_nomination ON nominator_messages(kind, nomination_id)');
        }
    }

    public static function fromAddress(): string
    {
        $env = getenv('TAEF_MAIL_FROM');
        $from = is_string($env) && trim($env) !== '' ? trim($env) : 'partner@taef.africa';
        return filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : 'partner@taef.africa';
    }

    public static function fromName(): string
    {
        return 'TAEF 2027 Secretariat';
    }

    /**
     * @return array{0:string,1:string} [subject, plain-text body]
     */
    public static function speakerThankYou(array $n): array
    {
        $first = self::firstName((string) ($n['nominator_name'] ?? ''));
        $nominee = (string) ($n['nominee_name'] ?? 'your nominee');
        $ref = (string) ($n['public_ref'] ?? '');
        $subject = 'Thank you for nominating ' . $nominee . ' — TAEF 2027';

        $body = "Dear {$first},\n\n"
            . "Thank you for participating in the TAEF 2027 speaker nomination process.\n\n"
            . "We have received your nomination of {$nominee}"
            . (!empty($n['track']) ? " for the {$n['track']} thematic track" : '')
            . " and logged it for review by the TAEF organising team"
            . ($ref !== '' ? " (reference: {$ref})" : '')
            . ".\n\n"
            . "A member of our secretariat may be in touch if we need any further detail. "
            . "Please note that nomination does not guarantee selection — every nomination is considered carefully "
            . "and fairly against the summit's thematic tracks.\n\n"
            . "Thank you again for helping us shape conversations that matter for Africa's future.\n\n"
            . "Warm regards,\n"
            . "TAEF 2027 Secretariat\n"
            . "The African Executive Feature Summit\n"
            . "partner@taef.africa";

        return [$subject, $body];
    }

    /**
     * @return array{0:string,1:string} [subject, plain-text body]
     */
    public static function awardThankYou(array $n, string $categoryTitle = ''): array
    {
        $first = self::firstName((string) ($n['nominator_name'] ?? ''));
        $nominee = (string) ($n['nominee_name'] ?? 'your nominee');
        $ref = (string) ($n['public_ref'] ?? '');
        $subject = 'Thank you for your African Excellence Awards nomination — TAEF 2027';

        $body = "Dear {$first},\n\n"
            . "Thank you for participating in the African Excellence Awards 2027 nomination process.\n\n"
            . "We have received your nomination of {$nominee}"
            . ($categoryTitle !== '' ? " in the {$categoryTitle} category" : '')
            . " and logged it confidentially for verification"
            . ($ref !== '' ? " (reference: {$ref})" : '')
            . ".\n\n"
            . "Verified nominations are shortlisted by our panel, after which the public voting phase opens. "
            . "We may contact you if corroborating detail would strengthen the case.\n\n"
            . "Thank you again for recognising excellence and helping us shine a light on African leadership.\n\n"
            . "Warm regards,\n"
            . "TAEF 2027 Secretariat\n"
            . "The African Executive Feature Summit\n"
            . "partner@taef.africa";

        return [$subject, $body];
    }

    /**
     * Send (and always log) a message to a nominator.
     *
     * @return array{ok:bool,logged:bool,status:string,message:string}
     */
    public function sendMessage(
        string $kind,
        int $nominationId,
        string $ref,
        string $toEmail,
        string $toName,
        string $subject,
        string $body,
        string $channel = 'auto_thank_you',
        ?string $adminUsername = null
    ): array {
        $this->ensureSchema();
        $toEmail = strtolower(trim($toEmail));
        $subject = trim($subject);
        $body = trim($body);

        $accepted = false;
        if (filter_var($toEmail, FILTER_VALIDATE_EMAIL) && $subject !== '' && $body !== '') {
            $accepted = $this->deliver($toEmail, $toName, $subject, $body);
        }

        $status = $accepted ? 'sent' : 'logged';
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO nominator_messages
                 (kind, nomination_id, nomination_ref, to_email, to_name, subject, body, channel, status, admin_username)
                 VALUES (:kind, :nid, :ref, :email, :name, :subject, :body, :channel, :status, :admin)'
            );
            $stmt->execute([
                ':kind' => $kind,
                ':nid' => $nominationId,
                ':ref' => $ref !== '' ? $ref : null,
                ':email' => $toEmail,
                ':name' => $toName !== '' ? $toName : null,
                ':subject' => $subject,
                ':body' => $body,
                ':channel' => $channel,
                ':status' => $status,
                ':admin' => $adminUsername,
            ]);
        } catch (\Throwable $e) {
            error_log('NominatorMailer log failed: ' . $e->getMessage());
            return ['ok' => false, 'logged' => false, 'status' => 'failed', 'message' => 'The message could not be recorded.'];
        }

        return [
            'ok' => $accepted,
            'logged' => true,
            'status' => $status,
            'message' => $accepted
                ? 'Message sent to ' . $toEmail . '.'
                : 'Message saved to the log. The mail server did not accept it just now — use the “Open in my mail app” fallback in the desk if needed.',
        ];
    }

    /** Automatic thank-you right after a speaker nomination is recorded. */
    public function autoThankSpeaker(array $n, int $nominationId, string $ref): void
    {
        try {
            [$subject, $body] = self::speakerThankYou($n);
            $this->sendMessage(
                self::KIND_SPEAKER,
                $nominationId,
                $ref,
                (string) ($n['nominator_email'] ?? ''),
                (string) ($n['nominator_name'] ?? ''),
                $subject,
                $body,
                'auto_thank_you',
                null
            );
        } catch (\Throwable $e) {
            error_log('Auto thank-you (speaker) failed: ' . $e->getMessage());
        }
    }

    /** Automatic thank-you right after an award nomination is recorded. */
    public function autoThankAward(array $n, int $nominationId, string $ref, string $categoryTitle = ''): void
    {
        try {
            [$subject, $body] = self::awardThankYou($n, $categoryTitle);
            $this->sendMessage(
                self::KIND_AWARD,
                $nominationId,
                $ref,
                (string) ($n['nominator_email'] ?? ''),
                (string) ($n['nominator_name'] ?? ''),
                $subject,
                $body,
                'auto_thank_you',
                null
            );
        } catch (\Throwable $e) {
            error_log('Auto thank-you (award) failed: ' . $e->getMessage());
        }
    }

    private function deliver(string $toEmail, string $toName, string $subject, string $body): bool
    {
        $from = self::fromAddress();
        $boundary = 'taef_' . bin2hex(random_bytes(8));
        $headers = [
            'From: ' . self::fromName() . ' <' . $from . '>',
            'Reply-To: ' . self::fromName() . ' <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: TAEF-Summit/1.0',
        ];

        $textPart = wordwrap($body, 78, "\n", true);
        $htmlBody = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#1f2937;max-width:640px;margin:0 auto;padding:24px;">'
            . '<div style="background:#050806;border-radius:16px;padding:18px 22px;margin-bottom:20px;">'
            . '<span style="color:#b4f233;font-family:monospace;font-size:11px;letter-spacing:2px;">TAEF 2027 · THE AFRICAN EXECUTIVE FEATURE SUMMIT</span>'
            . '</div>'
            . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'))
            . '</div>';

        $message = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n" . $textPart . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n\r\n" . $htmlBody . "\r\n\r\n"
            . '--' . $boundary . '--';

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $sent = @mail($toEmail, $encodedSubject, $message, implode("\r\n", $headers), '-f' . $from);
        return (bool) $sent;
    }

    private static function firstName(string $fullName): string
    {
        $fullName = trim($fullName);
        if ($fullName === '') {
            return 'partner';
        }
        $parts = preg_split('/\s+/u', $fullName) ?: [];
        return $parts[0] ?? 'partner';
    }
}
