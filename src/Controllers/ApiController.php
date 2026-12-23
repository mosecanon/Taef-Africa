<?php
namespace App\Controllers;

use App\Database;
use App\Cache;
use App\Security;
use App\Awards;
use App\SpeakerNominations;
use App\NominatorMailer;
use PDO;
use Exception;

class ApiController
{
    private ?string $rawBodyCache = null;
    private bool $rawBodyTooLarge = false;

    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        Security::sendSecurityHeaders(true);
        Security::applyCorsHeaders();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function readRawBody(int $maxBytes = 32768): string
    {
        if ($this->rawBodyCache !== null) {
            return $this->rawBodyCache;
        }
        $fh = fopen('php://input', 'rb');
        if ($fh === false) {
            $this->rawBodyCache = '';
            return '';
        }
        $raw = stream_get_contents($fh, $maxBytes + 1);
        fclose($fh);
        $this->rawBodyTooLarge = strlen($raw) > $maxBytes;
        $this->rawBodyCache = $this->rawBodyTooLarge ? '' : $raw;
        return $this->rawBodyCache;
    }

    private function getRequestData(): array
    {
        $raw = $this->readRawBody();
        if ($raw !== '') {
            $data = json_decode($raw, true);
            if (is_array($data)) {
                return $data;
            }
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                return ['__invalid_json' => true];
            }
        }
        return is_array($_POST) ? $_POST : [];
    }

    /**
     * Common guard for every public POST: CORS/origin enforcement,
     * payload cap, per-IP rate limiting and (optionally) CSRF.
     * Returns the decoded request data. Exits with JSON on failure.
     */
    private function guardPost(string $action, int $limit, int $window, bool $requireCsrf = false, bool $requireOrigin = true): array
    {
        Security::sendSecurityHeaders(true);
        $this->readRawBody();

        if ($this->rawBodyTooLarge) {
            $this->jsonResponse(['success' => false, 'message' => 'Submitted payload is too large.'], 413);
        }

        if (!Security::isSameOriginRequest($requireOrigin)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the Summit website.'], 403);
        }

        $rate = Security::rateLimit('api:' . $action, $limit, $window);
        header('X-RateLimit-Limit: ' . $limit);
        header('X-RateLimit-Remaining: ' . $rate['remaining']);
        if (!$rate['allowed']) {
            header('Retry-After: ' . max(1, $rate['retry_after']));
            $this->jsonResponse(['success' => false, 'message' => 'Too many submissions. Please wait a few minutes and try again.'], 429);
        }

        $data = $this->getRequestData();
        if (!empty($data['__invalid_json'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid request body.'], 400);
        }

        if ($requireCsrf && !Security::validateCsrf($data)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Security token expired. Please refresh the page and try again.',
                'csrf_token' => Security::csrfToken(true),
            ], 403);
        }

        return $data;
    }

    /** Anti-bot friction: honeypot field must stay empty; form must age briefly. */
    private function guardBotTrap(array $data): bool
    {
        $honeypot = (string) ($data['website_url'] ?? $data['company_website'] ?? '');
        if (trim($honeypot) !== '') {
            return false;
        }
        $started = (int) ($data['form_started_at'] ?? 0);
        // Values older than 2s pass; missing values from API clients are
        // tolerated because CSRF + origin + rate limits already apply.
        if ($started > 0 && (time() - $started) < 2) {
            return false;
        }
        return true;
    }

    private function awardsConfig(): array
    {
        return require __DIR__ . '/../../config/awards.php';
    }

    private function awardsService(): Awards
    {
        $awards = new Awards();
        $awards->ensureSchema();
        return $awards;
    }

    public function register(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('register', (int) $cfg['limits']['register_ip_per_hour'], 3600, false, false);

        $fullName = trim($data['full_name'] ?? $data['name'] ?? '');
        $email    = trim($data['email'] ?? '');
        $phone    = trim($data['phone'] ?? $data['telephone'] ?? '+254 700 000 000');
        $company  = trim($data['company'] ?? $data['organisation'] ?? $data['organization'] ?? '');
        $jobTitle = trim($data['job_title'] ?? $data['designation'] ?? $data['title'] ?? '');
        $industry = trim($data['industry'] ?? $data['sector'] ?? 'Executive Leadership');
        $country  = trim($data['country'] ?? '');
        $category = trim($data['category'] ?? 'Delegate');

        if (!$fullName || !$email || !$company || !$jobTitle || !$country) {
            $this->jsonResponse([
                'success' => false,
                'status'  => 'error',
                'message' => 'Please provide all required executive credentials (Full Name, Corporate Email, Enterprise, Title, Country).'
            ], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse([
                'success' => false,
                'status'  => 'error',
                'message' => 'Please provide a valid corporate email address.'
            ], 422);
        }

        try {
            $pdo = Database::getConnection();

            // Generate high-prestige unique VIP pass code
            $hash = strtoupper(substr(md5(uniqid($email . time(), true)), 0, 6));
            $prefix = ($category === 'Speaker') ? 'SPK' : (($category === 'Sponsor' || $category === 'Strategic Partner') ? 'PTR' : 'VIP');
            $passCode = "AEFS-27-{$prefix}-{$hash}";

            $stmt = $pdo->prepare("
                INSERT INTO registrations (pass_code, full_name, email, phone, company, job_title, industry, country, category, status)
                VALUES (:pass_code, :full_name, :email, :phone, :company, :job_title, :industry, :country, :category, 'Confirmed')
            ");

            $stmt->execute([
                ':pass_code'  => $passCode,
                ':full_name'  => $fullName,
                ':email'      => $email,
                ':phone'      => $phone,
                ':company'    => $company,
                ':job_title'  => $jobTitle,
                ':industry'   => $industry,
                ':country'    => $country,
                ':category'   => $category
            ]);

            // Clear registration cache if any
            Cache::getInstance()->forget('page_register');

            $regPayload = [
                'pass_code'   => $passCode,
                'full_name'   => $fullName,
                'company'     => $company,
                'job_title'   => $jobTitle,
                'category'    => $category,
                'country'     => $country,
                'venue'       => 'JW Marriott Hotel, Nairobi, Kenya',
                'dates'       => 'April 27, 2027',
                'status'      => 'Confirmed',
                'ics_download'=> true
            ];

            $this->jsonResponse([
                'success'      => true,
                'status'       => 'success',
                'message'      => 'Your executive registration has been confirmed.',
                'registration' => $regPayload,
                'data'         => $regPayload
            ], 201);
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            $this->jsonResponse([
                'success' => false,
                'status'  => 'error',
                'message' => 'A system error occurred while generating your pass. Please try again.'
            ], 500);
        }
    }

    public function partnerInquiry(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('partner', (int) $cfg['limits']['partner_ip_per_hour'], 3600, true, true);

        $company      = trim($data['company'] ?? '');
        $contactName  = trim($data['contact_name'] ?? '');
        $email        = trim($data['email'] ?? '');
        $phone        = trim($data['phone'] ?? '');
        $tierInterest = trim($data['tier_interest'] ?? 'Strategic Corporate Partner');
        $budgetRange  = trim($data['budget_range'] ?? 'Undisclosed');
        $message      = trim($data['message'] ?? '');

        if (!$company || !$contactName || !$email) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Please provide company name, executive contact, and corporate email.'
            ], 422);
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO partner_inquiries (company, contact_name, email, phone, tier_interest, budget_range, message)
                VALUES (:company, :contact_name, :email, :phone, :tier_interest, :budget_range, :message)
            ");
            $stmt->execute([
                ':company'       => $company,
                ':contact_name'  => $contactName,
                ':email'         => $email,
                ':phone'         => $phone,
                ':tier_interest' => $tierInterest,
                ':budget_range'  => $budgetRange,
                ':message'       => $message
            ]);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Thank you. The Summit Corporate Secretariat will transmit the confidential partnership dossier to your office within 24 business hours.',
                'dossier_url' => '#download-dossier'
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Unable to submit partner inquiry.'], 500);
        }
    }

    public function speakerApplication(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('speaker-pitch', (int) $cfg['limits']['speaker_ip_per_hour'], 3600, false, false);

        $fullName      = trim($data['full_name'] ?? '');
        $email         = trim($data['email'] ?? '');
        $phone         = trim($data['phone'] ?? '');
        $organisation  = trim($data['organisation'] ?? '');
        $designation   = trim($data['designation'] ?? '');
        $category      = trim($data['category'] ?? 'Corporate & Institutional Leaders');
        $proposedTopic = trim($data['proposed_topic'] ?? '');
        $bio           = trim($data['bio'] ?? '');

        if (!$fullName || !$email || !$organisation || !$designation || !$proposedTopic) {
            $this->jsonResponse(['success' => false, 'message' => 'Please complete all required fields.'], 422);
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO speaker_applications (full_name, email, phone, organisation, designation, category, proposed_topic, bio)
                VALUES (:full_name, :email, :phone, :organisation, :designation, :category, :proposed_topic, :bio)
            ");
            $stmt->execute([
                ':full_name'      => $fullName,
                ':email'          => $email,
                ':phone'          => $phone,
                ':organisation'   => $organisation,
                ':designation'    => $designation,
                ':category'       => $category,
                ':proposed_topic' => $proposedTopic,
                ':bio'            => $bio
            ]);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Your expression of interest has been received by the Plenary Advisory Board.'
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Submission failed.'], 500);
        }
    }

    public function contactMessage(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('contact', (int) $cfg['limits']['contact_ip_per_hour'], 3600, false, false);

        $fullName     = trim($data['full_name'] ?? '');
        $email        = trim($data['email'] ?? '');
        $organisation = trim($data['organisation'] ?? '');
        $subject      = trim($data['subject'] ?? 'General Enquiry');
        $message      = trim($data['message'] ?? '');

        if (!$fullName || !$email || !$message) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide your name, email, and message.'], 422);
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (full_name, email, organisation, subject, message)
                VALUES (:full_name, :email, :organisation, :subject, :message)
            ");
            $stmt->execute([
                ':full_name'     => $fullName,
                ':email'         => $email,
                ':organisation'  => $organisation,
                ':subject'       => $subject,
                ':message'       => $message
            ]);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Your enquiry has been dispatched to the executive organizing team.'
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Submission failed.'], 500);
        }
    }

    /** Fresh CSRF token for same-origin fetch clients (never cached). */
    public function csrfToken(): void
    {
        Security::sendSecurityHeaders(true);
        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the Summit website.'], 403);
        }
        $cfg = $this->awardsConfig();
        $rate = Security::rateLimit('api:csrf', (int) $cfg['limits']['csrf_per_hour'], 3600);
        if (!$rate['allowed']) {
            header('Retry-After: ' . max(1, $rate['retry_after']));
            $this->jsonResponse(['success' => false, 'message' => 'Too many requests. Please try again shortly.'], 429);
        }
        $this->jsonResponse([
            'success' => true,
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    /** Public awards metadata: categories, phase and aggregate counters. */
    public function getAwardsMeta(): void
    {
        Security::sendSecurityHeaders(true);
        $rate = Security::rateLimit('api:awards-meta', 300, 3600);
        if (!$rate['allowed']) {
            header('Retry-After: ' . max(1, $rate['retry_after']));
            $this->jsonResponse(['success' => false, 'message' => 'Too many requests.'], 429);
        }
        try {
            $awards = $this->awardsService();
            $this->jsonResponse([
                'success' => true,
                'phase' => $awards->phase(),
                'categories' => $awards->categoriesWithCounts(),
                'stats' => $awards->stats(),
            ]);
        } catch (Exception $e) {
            error_log('Awards meta error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Awards information is temporarily unavailable.'], 500);
        }
    }

    /** Shortlisted candidates only. Empty until the shortlist is published. */
    public function getAwardCandidates(): void
    {
        Security::sendSecurityHeaders(true);
        $rate = Security::rateLimit('api:awards-candidates', 300, 3600);
        if (!$rate['allowed']) {
            header('Retry-After: ' . max(1, $rate['retry_after']));
            $this->jsonResponse(['success' => false, 'message' => 'Too many requests.'], 429);
        }
        $slug = Security::cleanText($_GET['category'] ?? '', 80);
        try {
            $awards = $this->awardsService();
            $phase = $awards->phase();
            $candidates = in_array($phase['key'], ['voting', 'verification', 'results'], true)
                ? $awards->candidates($slug !== '' ? $slug : null)
                : [];
            $this->jsonResponse([
                'success' => true,
                'phase' => $phase['key'],
                'voting_open' => $phase['voting_open'],
                'candidates' => $candidates,
            ]);
        } catch (Exception $e) {
            error_log('Awards candidates error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Candidates are temporarily unavailable.'], 500);
        }
    }

    public function submitNomination(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('award-nominate', (int) $cfg['limits']['nominate_ip_per_hour'], 3600, true, true);

        if (!$this->guardBotTrap($data)) {
            $this->jsonResponse(['success' => false, 'message' => 'Submission could not be verified. Please try again.'], 422);
        }

        try {
            $awards = $this->awardsService();
        } catch (Exception $e) {
            error_log('Award nomination setup error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Nominations are temporarily unavailable.'], 500);
        }
        $phase = $awards->phase();
        if (!$phase['nominations_open']) {
            $this->jsonResponse(['success' => false, 'message' => 'Nominations are not currently open. ' . $cfg['display']['nominations']], 403);
        }

        $categorySlug = Security::cleanText($data['category'] ?? '', 80);
        $category = $awards->categoryBySlug($categorySlug);
        if ($category === null) {
            $this->jsonResponse(['success' => false, 'message' => 'Please select a valid award category.'], 422);
        }

        $nomineeName = Security::cleanText($data['nominee_name'] ?? '', 150);
        $nomineeTitle = Security::cleanText($data['nominee_title'] ?? '', 150);
        $nomineeOrg = Security::cleanText($data['nominee_org'] ?? '', 180);
        $nomineeCountry = Security::cleanText($data['nominee_country'] ?? '', 100);
        $nomineeEmail = Security::cleanText($data['nominee_email'] ?? '', 254);
        $nomineeLink = Security::cleanText($data['nominee_link'] ?? '', 255);
        $reason = Security::cleanText($data['reason'] ?? '', 2000);
        $nominatorName = Security::cleanText($data['nominator_name'] ?? '', 150);
        $nominatorEmail = Security::cleanText($data['nominator_email'] ?? '', 254);
        $nominatorOrg = Security::cleanText($data['nominator_org'] ?? '', 180);
        $nominatorCountry = Security::cleanText($data['nominator_country'] ?? '', 100);
        $relationship = Security::cleanText($data['relationship'] ?? 'Member of the Public', 50);
        $allowedRelationships = ['Self', 'Colleague / Team Member', 'Client or Partner', 'Member of the Public', 'Other'];
        if (!in_array($relationship, $allowedRelationships, true)) {
            $relationship = 'Member of the Public';
        }
        $consent = Security::truthy($data['consent'] ?? false);

                $errors = [];
        $fieldErrors = [];
        if (mb_strlen($nomineeName) < 2) { $errors[] = 'Please provide the nominee\'s full name.'; $fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }
        if (mb_strlen($nomineeOrg) < 2) { $errors[] = 'Please provide the nominee\'s organisation.'; $fieldErrors['nominee_org'] = 'Please provide the nominee\'s organisation.'; }
        if (!in_array($nomineeCountry, $cfg['countries'], true)) { $errors[] = 'Please select the nominee\'s country.'; $fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }
        if ($nomineeEmail !== '' && !Security::isValidEmail($nomineeEmail)) { $errors[] = 'The nominee email provided is not valid.'; $fieldErrors['nominee_email'] = 'The nominee email provided is not valid.'; }
        if ($nomineeLink !== '' && !Security::isValidLenientUrl($nomineeLink)) { $errors[] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; $fieldErrors['nominee_link'] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; }
        if (mb_strlen($reason) < 10) { $errors[] = 'Please tell us why this leader deserves recognition, in at least 10 characters.'; $fieldErrors['reason'] = 'Please tell us why this leader deserves recognition, in at least 10 characters.'; }
        if (mb_strlen($nominatorName) < 2) { $errors[] = 'Please provide your name.'; $fieldErrors['nominator_name'] = 'Please provide your name.'; }
        if (!Security::isValidEmail($nominatorEmail)) { $errors[] = 'Please provide a valid email address.'; $fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }
        if ($nominatorCountry !== '' && !in_array($nominatorCountry, $cfg['countries'], true) && $nominatorCountry !== 'Diaspora / Other') { $errors[] = 'Please select your country or Diaspora / Other.'; $fieldErrors['nominator_country'] = 'Please select your country or Diaspora / Other.'; }
        if (!$consent) { $errors[] = 'Please confirm your nomination is accurate to the best of your knowledge.'; $fieldErrors['consent'] = 'Please confirm your nomination is accurate to the best of your knowledge.'; }
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors, 'field_errors' => $fieldErrors], 422);
        }$perEmail = Security::rateLimit('award-nominate-email:' . Security::emailHash($nominatorEmail), (int) $cfg['limits']['nominate_email_per_day'], 86400);
        if (!$perEmail['allowed'] || $awards->nominationsTodayForEmailHash(Security::emailHash($nominatorEmail)) >= (int) $cfg['limits']['nominate_email_per_day']) {
            header('Retry-After: 3600');
            $this->jsonResponse(['success' => false, 'message' => 'You have reached the daily nomination limit for this email address.'], 429);
        }

        try {
            $result = $awards->submitNomination([
                'category_id' => (int) $category['id'],
                'nominee_name' => $nomineeName,
                'nominee_title' => $nomineeTitle,
                'nominee_org' => $nomineeOrg,
                'nominee_country' => $nomineeCountry,
                'nominee_email' => $nomineeEmail,
                'nominee_link' => $nomineeLink,
                'reason' => $reason,
                'nominator_name' => $nominatorName,
                'nominator_email' => $nominatorEmail,
                'nominator_org' => $nominatorOrg,
                'nominator_country' => $nominatorCountry,
                'relationship' => $relationship,
                'consent' => $consent,
                'marketing_optin' => Security::truthy($data['marketing_optin'] ?? false),
            ]);
        } catch (Exception $e) {
            error_log('Award nomination error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Your nomination could not be recorded. Please try again.'], 500);
        }

        // Automated thank-you to the nominator (never blocks the submission).
        if (!empty($result['ok']) && !empty($result['ref'])) {
            try {
                (new NominatorMailer())->autoThankAward([
                    'nominator_name' => $nominatorName,
                    'nominator_email' => $nominatorEmail,
                    'nominee_name' => $nomineeName,
                    'public_ref' => $result['ref'],
                ], (int) ($result['id'] ?? 0), (string) $result['ref'], (string) ($category['title'] ?? ''));
            } catch (Exception $e) {
                error_log('Auto thank-you (award) skipped: ' . $e->getMessage());
            }
        }

        $this->jsonResponse([
            'success' => $result['ok'],
            'message' => $result['message'],
            'reference' => $result['ref'],
            'csrf_token' => Security::csrfToken(true),
        ], $result['status']);
    }

    public function castVote(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('award-vote', (int) $cfg['limits']['vote_ip_per_hour'], 3600, true, true);

        if (!$this->guardBotTrap($data)) {
            $this->jsonResponse(['success' => false, 'message' => 'Vote could not be verified. Please try again.'], 422);
        }

        try {
            $awards = $this->awardsService();
        } catch (Exception $e) {
            error_log('Award vote setup error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Voting is temporarily unavailable.'], 500);
        }
        $phase = $awards->phase();
        if (!$phase['voting_open']) {
            $this->jsonResponse(['success' => false, 'message' => 'Public voting is not currently open.'], 403);
        }

        $candidateId = (int) ($data['candidate_id'] ?? 0);
        $voterName = Security::cleanText($data['voter_name'] ?? '', 150);
        $voterEmail = Security::cleanText($data['voter_email'] ?? '', 254);
        $voterCountry = Security::cleanText($data['voter_country'] ?? '', 100);
        $consent = Security::truthy($data['consent'] ?? false);

        $errors = [];
        if ($candidateId <= 0) $errors[] = 'Please select a candidate.';
        if (mb_strlen($voterName) < 2) $errors[] = 'Please provide your name.';
        if (!Security::isValidEmail($voterEmail)) $errors[] = 'Please provide a valid email address.';
        if ($voterCountry !== '' && !in_array($voterCountry, $cfg['countries'], true) && $voterCountry !== 'Diaspora / Other') $errors[] = 'Please select your country or Diaspora / Other.';
        if (!$consent) $errors[] = 'Please confirm your vote.';
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
        }

        try {
            $result = $awards->castVote([
                'candidate_id' => $candidateId,
                'voter_name' => $voterName,
                'voter_email' => $voterEmail,
                'voter_country' => $voterCountry,
                'marketing_optin' => Security::truthy($data['marketing_optin'] ?? false),
            ]);
        } catch (Exception $e) {
            error_log('Award vote error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Your vote could not be recorded. Please try again.'], 500);
        }

        $this->jsonResponse([
            'success' => $result['ok'],
            'message' => $result['message'],
            'candidate' => $result['candidate'],
            'csrf_token' => Security::csrfToken(true),
        ], $result['status']);
    }

    public function submitSpeakerNomination(): void
    {
        $cfg = $this->awardsConfig();
        $data = $this->guardPost('speaker-nominate', 8, 3600, true, true);

        if (!$this->guardBotTrap($data)) {
            $this->jsonResponse(['success' => false, 'message' => 'Submission could not be verified. Please try again.'], 422);
        }

        try {
            $service = new SpeakerNominations();
            $service->ensureSchema();
        } catch (Exception $e) {
            error_log('Speaker nomination setup error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Nominations are temporarily unavailable.'], 500);
        }

        $countries = array_merge($cfg['countries'], ['Diaspora / Other']);

        $nominatorName = Security::cleanText($data['nominator_name'] ?? '', 150);
        $nominatorOrg = Security::cleanText($data['nominator_org'] ?? '', 180);
        $nominatorTitle = Security::cleanText($data['nominator_title'] ?? '', 150);
        $nominatorEmail = Security::cleanText($data['nominator_email'] ?? '', 254);
        $nominatorPhone = Security::cleanText($data['nominator_phone'] ?? '', 50);
        $nomineeName = Security::cleanText($data['nominee_name'] ?? '', 150);
        $nomineeTitle = Security::cleanText($data['nominee_title'] ?? '', 150);
        $nomineeOrg = Security::cleanText($data['nominee_org'] ?? '', 180);
        $nomineeCountry = Security::cleanText($data['nominee_country'] ?? '', 100);
        $nomineeEmail = Security::cleanText($data['nominee_email'] ?? '', 254);
        $bio = Security::cleanText($data['bio'] ?? '', 3000);
        $track = Security::cleanText($data['track'] ?? '', 50);
        $format = Security::cleanText($data['session_format'] ?? '', 50);
        $topic = Security::cleanText($data['topic'] ?? '', 255);
        $contribution = Security::cleanText($data['contribution'] ?? '', 3000);
        $linkedin = Security::cleanText($data['linkedin_url'] ?? '', 255);
        $speakingLinks = Security::cleanText($data['speaking_links'] ?? '', 2000);
        $publications = Security::cleanText($data['publications'] ?? '', 2000);
        $diversity = Security::cleanText($data['diversity_text'] ?? '', 2000);
        $gender = Security::cleanText($data['nominee_gender'] ?? 'Not known', 30);
        if (!in_array($gender, SpeakerNominations::genders(), true)) {
            $gender = 'Not known';
        }

        $confirmAccuracy = isset($data['confirm_accuracy']) && is_array($data['confirm_accuracy'])
            ? in_array('accuracy', $data['confirm_accuracy'], true)
            : Security::truthy($data['confirm_accuracy'] ?? false);
        $confirmNoGuarantee = isset($data['confirm_no_guarantee']) && is_array($data['confirm_no_guarantee'])
            ? in_array('no_guarantee', $data['confirm_no_guarantee'], true)
            : Security::truthy($data['confirm_no_guarantee'] ?? false);
        $confirmInformed = isset($data['confirm_nominee_informed']) && is_array($data['confirm_nominee_informed'])
            ? in_array('nominee_informed', $data['confirm_nominee_informed'], true)
            : Security::truthy($data['confirm_nominee_informed'] ?? false);

        $bioWords = $bio === '' ? 0 : count(preg_split('/\s+/u', trim($bio)) ?: []);

                $errors = [];
        $fieldErrors = [];
        if (mb_strlen($nominatorName) < 2) { $errors[] = 'Please provide your full name.'; $fieldErrors['nominator_name'] = 'Please provide your full name.'; }
        if (mb_strlen($nominatorOrg) < 2) { $errors[] = 'Please provide your organisation.'; $fieldErrors['nominator_org'] = 'Please provide your organisation.'; }
        if (mb_strlen($nominatorTitle) < 2) { $errors[] = 'Please provide your professional title.'; $fieldErrors['nominator_title'] = 'Please provide your professional title.'; }
        if (!Security::isValidEmail($nominatorEmail)) { $errors[] = 'Please provide a valid email address.'; $fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }
        if (mb_strlen($nominatorPhone) < 7) { $errors[] = 'Please provide your phone number including country code.'; $fieldErrors['nominator_phone'] = 'Please provide your phone number including country code.'; }
        if (mb_strlen($nomineeName) < 2) { $errors[] = 'Please provide the nominee\'s full name.'; $fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }
        if (mb_strlen($nomineeTitle) < 2) { $errors[] = 'Please provide the nominee\'s professional title.'; $fieldErrors['nominee_title'] = 'Please provide the nominee\'s professional title.'; }
        if (mb_strlen($nomineeOrg) < 2) { $errors[] = 'Please provide the nominee\'s organisation.'; $fieldErrors['nominee_org'] = 'Please provide the nominee’s organisation.'; }
        if (!in_array($nomineeCountry, $countries, true)) { $errors[] = 'Please select the nominee\'s country.'; $fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }
        if (!Security::isValidEmail($nomineeEmail)) { $errors[] = 'Please provide a valid nominee email address.'; $fieldErrors['nominee_email'] = 'Please provide a valid nominee email address.'; }
        $bioWords = $bio === '' ? 0 : count(preg_split('/\s+/u', trim($bio)) ?: []);
        if ($bioWords < 20) { $errors[] = 'Please provide a biography of at least 20 words.'; $fieldErrors['bio'] = 'Please provide a biography of at least 20 words.'; }
        if ($bioWords > 150) { $errors[] = 'Biography exceeds 150 words (' . $bioWords . ' words). Please shorten it.'; $fieldErrors['bio'] = 'Biography exceeds 150 words (' . $bioWords . ' words). Please shorten it.'; }
        if (!in_array($track, SpeakerNominations::tracks(), true)) { $errors[] = 'Please select the most relevant thematic track.'; $fieldErrors['track'] = 'Please select the most relevant thematic track.'; }
        if (!in_array($format, SpeakerNominations::formats(), true)) { $errors[] = 'Please select a preferred speaking format.'; $fieldErrors['session_format'] = 'Please select a preferred speaking format.'; }
        if (mb_strlen($topic) < 5) { $errors[] = 'Please provide the proposed topic.'; $fieldErrors['topic'] = 'Please provide the proposed topic.'; }
        if (mb_strlen($contribution) < 1) { $errors[] = 'Please explain the proposed contribution.'; $fieldErrors['contribution'] = 'Please explain the proposed contribution.'; }
        if ($linkedin !== '' && !Security::isValidLenientUrl($linkedin)) { $errors[] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; $fieldErrors['linkedin_url'] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; }
        if (mb_strlen($diversity) < 10) { $errors[] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 10 characters).'; $fieldErrors['diversity_text'] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 10 characters).'; }
        if (!$confirmAccuracy || !$confirmNoGuarantee || !$confirmInformed) { $errors[] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_accuracy'] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_no_guarantee'] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_nominee_informed'] = 'Please confirm all three declaration statements.'; }
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors, 'field_errors' => $fieldErrors], 422);
        }$emailHash = Security::emailHash($nominatorEmail);
        $perEmail = Security::rateLimit('speaker-nominate-email:' . $emailHash, 5, 86400);
        if (!$perEmail['allowed'] || $service->todayCountForEmailHash($emailHash) >= 5) {
            header('Retry-After: 3600');
            $this->jsonResponse(['success' => false, 'message' => 'You have reached the daily nomination limit for this email address.'], 429);
        }

        try {
            $result = $service->submit([
                'nominator_name' => $nominatorName,
                'nominator_org' => $nominatorOrg,
                'nominator_title' => $nominatorTitle,
                'nominator_email' => $nominatorEmail,
                'nominator_phone' => $nominatorPhone,
                'nominee_name' => $nomineeName,
                'nominee_title' => $nomineeTitle,
                'nominee_org' => $nomineeOrg,
                'nominee_country' => $nomineeCountry,
                'nominee_email' => $nomineeEmail,
                'bio' => $bio,
                'track' => $track,
                'session_format' => $format,
                'topic' => $topic,
                'contribution' => $contribution,
                'linkedin_url' => $linkedin,
                'speaking_links' => $speakingLinks,
                'publications' => $publications,
                'diversity_text' => $diversity,
                'nominee_gender' => $gender,
                'confirm_accuracy' => $confirmAccuracy,
                'confirm_no_guarantee' => $confirmNoGuarantee,
                'confirm_nominee_informed' => $confirmInformed,
            ]);
        } catch (Exception $e) {
            error_log('Speaker nomination error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Your nomination could not be recorded. Please try again.'], 500);
        }

        // Automated thank-you to the nominator (never blocks the submission).
        if (!empty($result['ok']) && !empty($result['ref'])) {
            try {
                (new NominatorMailer())->autoThankSpeaker([
                    'nominator_name' => $nominatorName,
                    'nominator_email' => $nominatorEmail,
                    'nominee_name' => $nomineeName,
                    'nominee_title' => $nomineeTitle,
                    'nominee_org' => $nomineeOrg,
                    'track' => $track,
                    'public_ref' => $result['ref'],
                ], (int) ($result['id'] ?? 0), (string) $result['ref']);
            } catch (Exception $e) {
                error_log('Auto thank-you (speaker) skipped: ' . $e->getMessage());
            }
        }

        $this->jsonResponse([
            'success' => $result['ok'],
            'message' => $result['message'],
            'reference' => $result['ref'],
            'csrf_token' => Security::csrfToken(true),
        ], $result['status']);
    }

    public function getSpeakers(): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM speakers ORDER BY is_keynote DESC, sort_order ASC");
        $speakers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'success' => true,
            'count' => count($speakers),
            'speakers' => $speakers
        ]);
    }

    public function systemStatus(): void
    {
        $cache = Cache::getInstance();
        $pdo = Database::getConnection();

        $stmt = $pdo->query("SELECT count(*) as count FROM registrations");
        $regCount = $stmt->fetchColumn();

        $this->jsonResponse([
            'summit' => 'The African Executive Feature Summit 2027',
            'status' => 'ONLINE',
            'cache_driver' => $cache->getDriverName(),
            'redis_connected' => $cache->isRedisConnected(),
            'database_status' => 'PDO Connected',
            'total_registrations' => (int)$regCount,
            'timestamp' => date('c')
        ]);
    }

    /** GET /admin/api/users - List all admin users */
    public function adminListUsers(): void
    {
        Security::sendSecurityHeaders(true);

        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the admin panel.'], 403);
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT id, username, email, role, last_login, created_at FROM admin_users ORDER BY role DESC, created_at DESC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->jsonResponse([
                'success' => true,
                'users' => $users,
                'total' => count($users)
            ]);
        } catch (Exception $e) {
            error_log("Admin users list error: " . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Unable to load admin users.'], 500);
        }
    }

    /** POST /admin/api/users - Add new admin user */
    public function adminCreateUser(): void
    {
        Security::sendSecurityHeaders(true);

        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the admin panel.'], 403);
        }

        try {
            $data = $this->getRequestData();

            // Validate required fields
            if (empty($data['username'] ?? '') || empty($data['email'] ?? '')) {
                $this->jsonResponse(['success' => false, 'message' => 'Username and email are required.'], 422);
            }

            // Check if username or email already exists
            $pdo = Database::getConnection();
            
            $stmt = $pdo->prepare("SELECT count(*) as cnt FROM admin_users WHERE username = ? OR email = ?");
            $stmt->execute([$data['username'], $data['email']]);
            $existing = $stmt->fetch();

            if ($existing['cnt'] > 0) {
                $this->jsonResponse(['success' => false, 'message' => 'Username or email already exists.'], 422);
            }

            // Hash the password - default to 'admin123' for new users, or use provided password
            $password = $data['password'] ?? 'admin123';
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Set default role if not provided
            $role = $data['role'] ?? 'admin';

            // Insert the new admin user
            $stmt = $pdo->prepare("
                INSERT INTO admin_users (username, email, password_hash, role)
                VALUES (:username, :email, :password_hash, :role)
            ");
            $stmt->execute([
                ':username' => $data['username'],
                ':email' => $data['email'],
                ':password_hash' => $passwordHash,
                ':role' => $role
            ]);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Admin user added successfully.',
                'user' => [
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'role' => $role
                ]
            ]);
        } catch (Exception $e) {
            error_log("Admin create user error: " . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Unable to create admin user.'], 500);
        }
    }
}
