<?php
namespace App;

/**
 * Shared security primitives for public forms and APIs.
 *
 * Defences, in order: strict same-origin enforcement, an explicit CORS
 * allow-list (same-origin by default), rotating CSRF tokens, per-IP
 * file-backed rate limiting with locking, payload-size caps, strict
 * input validation, and HMAC-hashed identifiers — raw IP addresses and
 * voter/nominator emails are never used as lookup keys in logs.
 */
class Security
{
    private const SECRET_FALLBACK_WARNED = 'aefs_security_secret_fallback';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = self::isHttps();
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        return (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    private static function secret(): string
    {
        $secret = getenv('APP_SECRET') ?: getenv('AEFS_APP_SECRET') ?: '';
        if ($secret === '') {
            if (!headers_sent() && empty($_SESSION[self::SECRET_FALLBACK_WARNED])) {
                error_log('AEFS security notice: APP_SECRET is not set; identifier hashing uses a development fallback. Set APP_SECRET in production.');
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION[self::SECRET_FALLBACK_WARNED] = 1;
                }
            }
            $secret = 'aefs-development-secret-change-in-production';
        }
        return (string) $secret;
    }

    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return 'unknown';
        }
        return $ip;
    }

    public static function ipHash(): string
    {
        return hash_hmac('sha256', self::clientIp(), self::secret());
    }

    public static function emailHash(string $email): string
    {
        return hash_hmac('sha256', strtolower(trim($email)), self::secret());
    }

    public static function userAgentHash(): string
    {
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512);
        return hash('sha256', $ua);
    }

    /* ---------------------------------------------------------------- CSRF */

    public static function csrfToken(bool $rotate = false): string
    {
        self::startSession();
        if ($rotate || empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            try {
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            } catch (\Throwable $e) {
                $_SESSION['_csrf_token'] = hash('sha256', uniqid('', true) . microtime(true));
            }
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function validateCsrf(array $data): bool
    {
        self::startSession();
        $expected = (string) ($_SESSION['_csrf_token'] ?? '');
        if ($expected === '') {
            return false;
        }
        $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($provided === '') {
            $provided = (string) ($data['_csrf'] ?? $data['csrf_token'] ?? $data['_token'] ?? '');
        }
        return $provided !== '' && hash_equals($expected, $provided);
    }

    /* ------------------------------------------------------------ CORS/origin */

    private static function serverOrigin(): string
    {
        $scheme = self::isHttps() ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?? '';
        return $host !== '' ? $scheme . '://' . $host : '';
    }

    /** @return string[] */
    private static function allowedOrigins(): array
    {
        $allowed = [];
        $self = self::serverOrigin();
        if ($self !== '') {
            $allowed[] = $self;
        }
        $extra = getenv('AEFS_CORS_ALLOWED_ORIGINS') ?: getenv('CORS_ALLOWED_ORIGINS') ?: '';
        if ($extra !== '') {
            foreach (explode(',', $extra) as $origin) {
                $origin = rtrim(trim($origin), '/');
                if ($origin !== '' && preg_match('#^https?://[A-Za-z0-9.\-]+(?::\d+)?$#', $origin)) {
                    $allowed[] = $origin;
                }
            }
        }
        return array_values(array_unique($allowed));
    }

    private static function requestOrigin(): string
    {
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        return $origin !== '' ? rtrim($origin, '/') : '';
    }

    public static function isAllowedOrigin(string $origin): bool
    {
        return $origin !== '' && in_array($origin, self::allowedOrigins(), true);
    }

    /** Emit CORS headers when the Origin is allow-listed. Returns true if allowed. */
    public static function applyCorsHeaders(): bool
    {
        $origin = self::requestOrigin();
        if ($origin === '') {
            return true;
        }
        if (!self::isAllowedOrigin($origin)) {
            return false;
        }
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, X-CSRF-Token, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
        return true;
    }

    /** Handle an OPTIONS preflight. Exits. */
    public static function handlePreflight(): void
    {
        self::sendSecurityHeaders(true);
        $origin = self::requestOrigin();
        if ($origin !== '' && !self::isAllowedOrigin($origin)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Cross-origin requests are not permitted.']);
            exit;
        }
        self::applyCorsHeaders();
        http_response_code(204);
        header('Content-Length: 0');
        exit;
    }

    /**
     * Same-origin enforcement for state-changing requests.
     * Browsers always send Origin on POST fetch/XHR/form submissions, so
     * awards endpoints require an allow-listed Origin (or a matching
     * Referer). Legacy endpoints pass $requireOrigin=false but still
     * reject requests whose Origin/Referer name a foreign site.
     */
    public static function isSameOriginRequest(bool $requireOrigin = true): bool
    {
        $origin = self::requestOrigin();
        if ($origin !== '') {
            return self::isAllowedOrigin($origin);
        }
        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '') {
            $parts = parse_url($referer);
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $refOrigin = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');
                return self::isAllowedOrigin(strtolower($refOrigin));
            }
            return false;
        }
        return !$requireOrigin;
    }

    /* ----------------------------------------------------------- Rate limit */

    /**
     * Fixed-window, file-backed rate limiter with advisory locking.
     * Bucket keys are hashed before touching disk. Returns
     * ['allowed' => bool, 'remaining' => int, 'retry_after' => int].
     */
    public static function rateLimit(string $bucket, int $limit, int $windowSeconds): array
    {
        $dir = __DIR__ . '/../cache/rate-limits';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            // Fail closed only for the strict awards buckets is handled by
            // callers; logging keeps the failure visible.
            error_log('AEFS security notice: unable to create rate-limit directory.');
            return ['allowed' => true, 'remaining' => $limit, 'retry_after' => 0];
        }
        $key = hash('sha256', $bucket . '|' . self::clientIp() . '|' . self::secret());
        $file = $dir . '/' . $key . '.json';
        $now = time();

        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return ['allowed' => true, 'remaining' => $limit, 'retry_after' => 0];
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $state = $raw ? json_decode($raw, true) : null;
        if (!is_array($state) || !isset($state['start'], $state['count']) || ($now - (int) $state['start']) >= $windowSeconds) {
            $state = ['start' => $now, 'count' => 0];
        }
        $state['count'] = (int) $state['count'] + 1;
        $allowed = $state['count'] <= $limit;
        $retryAfter = max(0, $windowSeconds - ($now - (int) $state['start']));

        fseek($fh, 0);
        ftruncate($fh, 0);
        fwrite($fh, json_encode($state));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - (int) $state['count']),
            'retry_after' => $allowed ? 0 : $retryAfter,
        ];
    }

    /* ------------------------------------------------------------- Headers */

    public static function sendSecurityHeaders(bool $isApi = false): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header($isApi ? 'X-Frame-Options: DENY' : 'X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        if ($isApi) {
            header('Cache-Control: no-store');
        }
    }

    /* ------------------------------------------------------ Input hygiene */

    /** Trim, strip NUL/control characters (preserving newlines), cap length. */
    public static function cleanText($value, int $maxLength = 255): string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return '';
        }
        $value = str_replace("\0", '', (string) $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = trim($value);
        if (mb_strlen($value) > $maxLength) {
            $value = mb_substr($value, 0, $maxLength);
        }
        return $value;
    }

    public static function lengthOf($value): int
    {
        return is_string($value) ? mb_strlen(trim($value)) : 0;
    }

    public static function isValidEmail(string $email): bool
    {
        $email = trim($email);
        return $email !== '' && mb_strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidHttpUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || mb_strlen($url) > 255) {
            return false;
        }
        // Allow URLs without scheme by prepending http:// for validation
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'http://' . $url;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        return !empty($parts['scheme'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && !empty($parts['host'])
            && strpos($parts['host'], '.') !== false;
    }

    /**
     * More lenient URL validation for user-provided links (accepts veenafrica.com, example.org, etc.)
     */
    public static function isValidLenientUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || mb_strlen($url) > 255) {
            return false;
        }
        // Allow URLs without scheme
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'http://' . $url;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        return !empty($parts['host']) && strpos($parts['host'], '.') !== false;
    }

    public static function truthy($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }
        return false;
    }

    /** Neutralise spreadsheet formula injection in CSV exports. */
    public static function csvCell($value): string
    {
        $value = (string) ($value ?? '');
        if ($value !== '' && preg_match('/^[\s]*[=+\-@|%]/', $value)) {
            $value = "'" . $value;
        }
        return $value;
    }
}
