<?php
namespace App\Controllers;

use App\Database;
use App\Cache;
use App\Awards;
use App\SpeakerNominations;
use App\NominatorMailer;
use App\Router;
use App\Security;
use PDO;
use Exception;

class AdminController
{
    private PDO $pdo;
    private Cache $cache;
    private array $config;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->pdo = Database::getConnection();
        $this->cache = Cache::getInstance();
        $this->config = require __DIR__ . '/../../config/app.php';
    }

    private function isAuthenticated(): bool
    {
        return !empty($_SESSION['admin_user']);
    }

    private function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            header('Location: ' . Router::url('/admin/login'));
            exit;
        }
    }

    private function jsonResponse(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function login(): void
    {
        if ($this->isAuthenticated()) {
            header('Location: ' . Router::url('/admin'));
            exit;
        }

        $config = $this->config;
        $pageTitle = "Executive Secretariat Sign In | AEFS 2027 Admin";
        include __DIR__ . '/../../views/admin/login.php';
    }

    public function authenticate(): void
    {
        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the Summit website.'], 403);
        }
        $loginRate = Security::rateLimit('admin-login', 10, 900);
        if (!$loginRate['allowed']) {
            header('Retry-After: ' . max(1, $loginRate['retry_after']));
            $this->jsonResponse(['success' => false, 'message' => 'Too many sign-in attempts. Please try again later.'], 429);
        }
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        if (!$username || !$password) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide username and password.'], 422);
        }

        $stmt = $this->pdo->prepare("SELECT * FROM admin_users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid executive credentials.'], 401);
        }

        // Prevent session fixation, then set session
        session_regenerate_id(true);
        $_SESSION['admin_user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        // Update last login
        $upd = $this->pdo->prepare("UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = :id");
        $upd->execute([':id' => $user['id']]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Authentication successful. Redirecting to console...',
            'redirect' => Router::url('/admin')
        ]);
    }

    public function logout(): void
    {
        unset($_SESSION['admin_user']);
        session_destroy();
        header('Location: ' . Router::url('/admin/login'));
        exit;
    }

    public function dashboard(): void
    {
        $this->requireAuth();

        // Aggregate statistics
        $regTotal = (int)$this->pdo->query("SELECT count(*) FROM registrations")->fetchColumn();
        $spkTotal = (int)$this->pdo->query("SELECT count(*) FROM speakers")->fetchColumn();
        $pitchesPending = (int)$this->pdo->query("SELECT count(*) FROM speaker_applications WHERE status = 'Pending'")->fetchColumn();
        $partnerCount = (int)$this->pdo->query("SELECT count(*) FROM partner_inquiries")->fetchColumn();
        $unreadMessages = (int)$this->pdo->query("SELECT count(*) FROM contact_messages WHERE status = 'Unread'")->fetchColumn();

        // Awards (provision tables on first run)
        $awards = new Awards();
        $awards->ensureSchema();
        $awardStats = $awards->stats();
        $awardsPending = (int)$this->pdo->query("SELECT count(*) FROM award_nominations WHERE status = 'Pending'")->fetchColumn();

        // Speaker nominations (provision on first run)
        $speakerService = new SpeakerNominations();
        $speakerService->ensureSchema();
        $speakerPending = $speakerService->pendingCount();

        // Recent registrations
        $recentRegs = $this->pdo->query("SELECT * FROM registrations ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        // Recent speaker pitches
        $recentPitches = $this->pdo->query("SELECT * FROM speaker_applications ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'dashboard';
        $cacheDriver = $this->cache->getDriverName();
        $isRedis = $this->cache->isRedisConnected();

        include __DIR__ . '/../../views/admin/dashboard.php';
    }

    public function speakers(): void
    {
        $this->requireAuth();

        $speakers = $this->pdo->query("SELECT * FROM speakers ORDER BY is_keynote DESC, sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
        $applications = $this->pdo->query("SELECT * FROM speaker_applications ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $sessions = $this->pdo->query("SELECT s.*, sp.full_name as speaker_name FROM sessions s LEFT JOIN speakers sp ON s.speaker_id = sp.id ORDER BY s.day_date ASC, s.start_time ASC")->fetchAll(PDO::FETCH_ASSOC);

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'speakers';

        include __DIR__ . '/../../views/admin/speakers.php';
    }

    public function approveSpeaker(): void
    {
        $this->requireAuth();
        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the Summit website.'], 403);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;
        $appId = (int)($data['application_id'] ?? 0);

        if (!$appId) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid application ID.'], 422);
        }

        $stmt = $this->pdo->prepare("SELECT * FROM speaker_applications WHERE id = :id");
        $stmt->execute([':id' => $appId]);
        $app = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$app) {
            $this->jsonResponse(['success' => false, 'message' => 'Application not found.'], 404);
        }

        // Insert into speakers table
        $ins = $this->pdo->prepare("
            INSERT INTO speakers (full_name, designation, organisation, country, country_code, category, topic, bio, photo_url, is_keynote, sort_order)
            VALUES (:full_name, :designation, :organisation, :country, 'AF', :category, :topic, :bio, :photo_url, 0, 10)
        ");

        $ins->execute([
            ':full_name'    => $app['full_name'],
            ':designation'  => $app['designation'],
            ':organisation' => $app['organisation'],
            ':country'      => 'Pan-African',
            ':category'     => $app['category'],
            ':topic'        => $app['proposed_topic'],
            ':bio'          => $app['bio'],
            ':photo_url'    => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=600&q=80'
        ]);

        $newSpeakerId = $this->pdo->lastInsertId();

        // Update application status
        $upd = $this->pdo->prepare("UPDATE speaker_applications SET status = 'Approved' WHERE id = :id");
        $upd->execute([':id' => $appId]);

        // Invalidate public page caches
        $this->cache->forget('page_speakers');
        $this->cache->forget('page_home');

        $this->jsonResponse([
            'success' => true,
            'message' => "Speaker {$app['full_name']} approved and synced to public plenary faculty.",
            'speaker_id' => $newSpeakerId
        ]);
    }

    public function registrations(): void
    {
        $this->requireAuth();

        $query = trim($_GET['q'] ?? '');
        $cat = trim($_GET['category'] ?? '');

        $sql = "SELECT * FROM registrations WHERE 1=1";
        $params = [];

        if ($query) {
            $sql .= " AND (full_name LIKE :q OR company LIKE :q OR email LIKE :q OR pass_code LIKE :q)";
            $params[':q'] = "%{$query}%";
        }
        if ($cat) {
            $sql .= " AND category = :cat";
            $params[':cat'] = $cat;
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'registrations';

        include __DIR__ . '/../../views/admin/registrations.php';
    }

    public function exportRegistrationsCsv(): void
    {
        $this->requireAuth();

        $stmt = $this->pdo->query("SELECT * FROM registrations ORDER BY id ASC");
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=AEFS_2027_Accredited_Delegates_' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Pass Code', 'Full Name', 'Email', 'Telephone', 'Organisation', 'Designation', 'Industry', 'Country', 'Category', 'Status', 'Registered At']);

        foreach ($records as $r) {
            fputcsv($output, [
                $r['id'],
                $r['pass_code'],
                $r['full_name'],
                $r['email'],
                $r['phone'],
                $r['company'],
                $r['job_title'],
                $r['industry'],
                $r['country'],
                $r['category'],
                $r['status'],
                $r['created_at']
            ]);
        }

        fclose($output);
        exit;
    }

    public function partners(): void
    {
        $this->requireAuth();

        $inquiries = $this->pdo->query("SELECT * FROM partner_inquiries ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'partners';

        include __DIR__ . '/../../views/admin/partners.php';
    }

    /* ------------------------------------------------------------- Awards */

    private function awardCsrf(): string
    {
        return Security::csrfToken();
    }

    private function guardAwardAction(): void
    {
        $this->requireAuth();
        $rate = Security::rateLimit('admin-award-action', 120, 3600);
        if (!$rate['allowed']) {
            header('Location: ' . Router::url('/admin/awards?msg=' . urlencode('Too many award actions. Please wait and try again.')));
            exit;
        }
        if (!Security::isSameOriginRequest(true) || !Security::validateCsrf(is_array($_POST) ? $_POST : [])) {
            http_response_code(403);
            header('Location: ' . Router::url('/admin/awards?msg=' . urlencode('Security verification failed. Please refresh and try again.')));
            exit;
        }
    }

    private function redirectAward(string $message): void
    {
        header('Location: ' . Router::url('/admin/awards?msg=' . urlencode($message)));
        exit;
    }

    public function awards(): void
    {
        $this->requireAuth();
        $awards = new Awards();
        $awards->ensureSchema();
        (new NominatorMailer())->ensureSchema();

        $status = Security::cleanText($_GET['status'] ?? 'Pending', 20);
        $categorySlug = Security::cleanText($_GET['category'] ?? '', 80);
        $query = Security::cleanText($_GET['q'] ?? '', 100);
        if (!in_array($status, ['Pending', 'Shortlisted', 'Rejected', 'All'], true)) {
            $status = 'Pending';
        }

        $sql = "SELECT n.*, c.title AS category_title, c.slug AS category_slug,
                       (SELECT status FROM nominator_messages WHERE kind = 'award_nomination' AND nomination_id = n.id ORDER BY id DESC LIMIT 1) AS last_msg_status,
                       (SELECT created_at FROM nominator_messages WHERE kind = 'award_nomination' AND nomination_id = n.id ORDER BY id DESC LIMIT 1) AS last_msg_at
                FROM award_nominations n
                JOIN award_categories c ON c.id = n.category_id
                WHERE 1=1";
        $params = [];
        if ($status !== 'All') {
            $sql .= ' AND n.status = :status';
            $params[':status'] = $status;
        }
        if ($categorySlug !== '') {
            $sql .= ' AND c.slug = :slug';
            $params[':slug'] = $categorySlug;
        }
        if ($query !== '') {
            $sql .= ' AND (n.nominee_name LIKE :q OR n.nominee_org LIKE :q OR n.nominator_name LIKE :q OR n.nominator_email LIKE :q OR n.public_ref LIKE :q)';
            $params[':q'] = '%' . $query . '%';
        }
        $sql .= ' ORDER BY n.id DESC LIMIT 200';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $nominations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $candidates = $awards->candidates();
        $categories = $awards->categoriesWithCounts();
        $stats = $awards->stats();
        $pendingCount = (int) $this->pdo->query("SELECT count(*) FROM award_nominations WHERE status = 'Pending'")->fetchColumn();
        $awardsPending = $pendingCount;
        $flashMsg = Security::cleanText($_GET['msg'] ?? '', 300);
        $csrfToken = $this->awardCsrf();

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'awards';
        $pageTitle = 'African Excellence Awards | AEFS 2027 Admin';

        include __DIR__ . '/../../views/admin/awards.php';
    }

    public function shortlistNominationAction(): void
    {
        $this->guardAwardAction();
        $id = (int) ($_POST['nomination_id'] ?? 0);
        $awards = new Awards();
        $awards->ensureSchema();
        $admin = $_SESSION['admin_user'];
        $result = $awards->shortlistNomination($id, (int) $admin['id'], (string) $admin['username']);
        $this->redirectAward($result['message']);
    }

    public function rejectNominationAction(): void
    {
        $this->guardAwardAction();
        $id = (int) ($_POST['nomination_id'] ?? 0);
        $stmt = $this->pdo->prepare("UPDATE award_nominations SET status = 'Rejected', admin_note = :note WHERE id = :id AND status = 'Pending'");
        $stmt->execute([':note' => Security::cleanText($_POST['admin_note'] ?? '', 500) ?: null, ':id' => $id]);
        $admin = $_SESSION['admin_user'];
        (new Awards())->audit((int) $admin['id'], (string) $admin['username'], 'nomination.rejected', 'nomination', $id);
        $this->redirectAward('Nomination rejected.');
    }

    public function setWinnerAction(): void
    {
        $this->guardAwardAction();
        $id = (int) ($_POST['candidate_id'] ?? 0);
        $admin = $_SESSION['admin_user'];
        $result = (new Awards())->setWinner($id, (int) $admin['id'], (string) $admin['username']);
        $this->redirectAward($result['message']);
    }

    public function candidateStatusAction(): void
    {
        $this->guardAwardAction();
        $id = (int) ($_POST['candidate_id'] ?? 0);
        $status = Security::cleanText($_POST['status'] ?? '', 20);
        $admin = $_SESSION['admin_user'];
        $result = (new Awards())->setCandidateStatus($id, $status, (int) $admin['id'], (string) $admin['username']);
        $this->redirectAward($result['message']);
    }

    public function exportNominationsCsv(): void
    {
        $this->requireAuth();
        (new Awards())->ensureSchema();
        $stmt = $this->pdo->query(
            'SELECT n.*, c.title AS category_title FROM award_nominations n
             JOIN award_categories c ON c.id = n.category_id ORDER BY n.id DESC'
        );
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=AEFS_2027_Award_Nominations_' . date('Y-m-d') . '.csv');
        header('Cache-Control: no-store');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Reference', 'Category', 'Nominee', 'Title', 'Organisation', 'Country', 'Nominee Email', 'Link', 'Reason', 'Nominator', 'Nominator Email', 'Nominator Org', 'Country', 'Relationship', 'Status', 'Received At']);
        foreach ($records as $r) {
            fputcsv($output, array_map([Security::class, 'csvCell'], [
                $r['public_ref'], $r['category_title'], $r['nominee_name'], $r['nominee_title'], $r['nominee_org'],
                $r['nominee_country'], $r['nominee_email'], $r['nominee_link'], $r['reason'], $r['nominator_name'],
                $r['nominator_email'], $r['nominator_org'], $r['nominator_country'], $r['relationship'], $r['status'], $r['created_at'],
            ]));
        }
        fclose($output);
        exit;
    }

    public function exportVotesCsv(): void
    {
        $this->requireAuth();
        (new Awards())->ensureSchema();
        $stmt = $this->pdo->query(
            'SELECT v.*, cand.full_name, c.title AS category_title
             FROM award_votes v
             JOIN award_candidates cand ON cand.id = v.candidate_id
             JOIN award_categories c ON c.id = v.category_id
             ORDER BY v.id DESC'
        );
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=AEFS_2027_Award_Votes_' . date('Y-m-d') . '.csv');
        header('Cache-Control: no-store');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Category', 'Candidate', 'Voter Name', 'Voter Country', 'Recorded At']);
        foreach ($records as $r) {
            fputcsv($output, array_map([Security::class, 'csvCell'], [
                $r['category_title'], $r['full_name'], $r['voter_name'], $r['voter_country'], $r['created_at'],
            ]));
        }
        fclose($output);
        exit;
    }

    /* ---------------------------------------------- Speaker Nominations */

    public function speakerNominations(): void
    {
        $this->requireAuth();
        $service = new SpeakerNominations();
        $service->ensureSchema();
        (new NominatorMailer())->ensureSchema();

        $status = Security::cleanText($_GET['status'] ?? 'Pending', 20);
        $track = Security::cleanText($_GET['track'] ?? '', 50);
        $query = Security::cleanText($_GET['q'] ?? '', 100);
        if (!in_array($status, array_merge(['All'], SpeakerNominations::statuses()), true)) {
            $status = 'Pending';
        }

        $sql = "SELECT speaker_nominations.*,
                       (SELECT status FROM nominator_messages WHERE kind = 'speaker_nomination' AND nomination_id = speaker_nominations.id ORDER BY id DESC LIMIT 1) AS last_msg_status,
                       (SELECT created_at FROM nominator_messages WHERE kind = 'speaker_nomination' AND nomination_id = speaker_nominations.id ORDER BY id DESC LIMIT 1) AS last_msg_at
                FROM speaker_nominations WHERE 1=1";
        $params = [];
        if ($status !== 'All') {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }
        if ($track !== '' && in_array($track, SpeakerNominations::tracks(), true)) {
            $sql .= ' AND track = :track';
            $params[':track'] = $track;
        }
        if ($query !== '') {
            $sql .= ' AND (nominee_name LIKE :q OR nominee_org LIKE :q OR nominator_name LIKE :q OR nominator_email LIKE :q OR public_ref LIKE :q OR topic LIKE :q)';
            $params[':q'] = '%' . $query . '%';
        }
        $sql .= ' ORDER BY id DESC LIMIT 200';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $nominations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pending = $service->pendingCount();
        $speakerPending = $pending;
        $trackFilter = $track;
        $flashMsg = Security::cleanText($_GET['msg'] ?? '', 300);
        $csrfToken = $this->awardCsrf();
        $tracks = SpeakerNominations::tracks();
        $statuses = SpeakerNominations::statuses();

        $currentUser = $_SESSION['admin_user'];
        $config = $this->config;
        $activeTab = 'speaker-nominations';
        $pageTitle = 'Speaker Nominations | AEFS 2027 Admin';

        include __DIR__ . '/../../views/admin/speaker-nominations.php';
    }

    public function setSpeakerNominationStatusAction(): void
    {
        $this->guardAwardAction();
        $id = (int) ($_POST['nomination_id'] ?? 0);
        $status = Security::cleanText($_POST['status'] ?? '', 30);
        $note = Security::cleanText($_POST['admin_note'] ?? '', 500) ?: null;
        $admin = $_SESSION['admin_user'];
        $result = (new SpeakerNominations())->setStatus($id, $status, $note, (int) $admin['id'], (string) $admin['username']);
        header('Location: ' . Router::url('/admin/speaker-nominations?msg=' . urlencode($result['message'])));
        exit;
    }

    public function exportSpeakerNominationsCsv(): void
    {
        $this->requireAuth();
        (new SpeakerNominations())->ensureSchema();
        $stmt = $this->pdo->query('SELECT * FROM speaker_nominations ORDER BY id DESC');
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=AEFS_2027_Speaker_Nominations_' . date('Y-m-d') . '.csv');
        header('Cache-Control: no-store');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Reference', 'Status', 'Track', 'Format', 'Proposed Topic', 'Nominee', 'Nominee Title', 'Nominee Organisation', 'Nominee Country', 'Nominee Email', 'Gender', 'Biography', 'Contribution', 'LinkedIn', 'Speaking Links', 'Publications', 'Diversity', 'Nominator', 'Nominator Organisation', 'Nominator Title', 'Nominator Email', 'Nominator Phone', 'Received At'], ',', '"', '\\');
        foreach ($records as $r) {
            fputcsv($output, array_map([Security::class, 'csvCell'], [
                $r['public_ref'], $r['status'], $r['track'], $r['session_format'], $r['topic'],
                $r['nominee_name'], $r['nominee_title'], $r['nominee_org'], $r['nominee_country'], $r['nominee_email'], $r['nominee_gender'],
                $r['bio'], $r['contribution'], $r['linkedin_url'], $r['speaking_links'], $r['publications'], $r['diversity_text'],
                $r['nominator_name'], $r['nominator_org'], $r['nominator_title'], $r['nominator_email'], $r['nominator_phone'], $r['created_at'],
            ]), ',', '"', '\\');
        }
        fclose($output);
        exit;
    }

    /* -------------------------------------- Reply / thank-you to nominators */

    private function guardReplyAction(string $backPath): void
    {
        $this->requireAuth();
        $rate = Security::rateLimit('admin-reply-action', 120, 3600);
        if (!$rate['allowed'] || !Security::isSameOriginRequest(true) || !Security::validateCsrf(is_array($_POST) ? $_POST : [])) {
            header('Location: ' . Router::url($backPath . '?msg=' . urlencode('Security verification failed. Please refresh this desk and try again.')));
            exit;
        }
    }

    public function replyToSpeakerNominationAction(): void
    {
        $this->guardReplyAction('/admin/speaker-nominations');
        $id = (int) ($_POST['nomination_id'] ?? 0);
        $stmt = $this->pdo->prepare('SELECT * FROM speaker_nominations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            header('Location: ' . Router::url('/admin/speaker-nominations?msg=' . urlencode('Nomination not found.')));
            exit;
        }
        [$defaultSubject, $defaultBody] = NominatorMailer::speakerThankYou($row);
        $subject = Security::cleanText($_POST['subject'] ?? '', 255) ?: $defaultSubject;
        $body = trim((string) ($_POST['body'] ?? '')) ?: $defaultBody;
        $body = mb_substr($body, 0, 3000);
        $admin = $_SESSION['admin_user'];
        $result = (new NominatorMailer())->sendMessage(
            NominatorMailer::KIND_SPEAKER,
            $id,
            (string) $row['public_ref'],
            (string) $row['nominator_email'],
            (string) $row['nominator_name'],
            $subject,
            $body,
            'admin_reply',
            (string) $admin['username']
        );
        header('Location: ' . Router::url('/admin/speaker-nominations?msg=' . urlencode($result['message'])));
        exit;
    }

    public function replyToAwardNominationAction(): void
    {
        $this->guardReplyAction('/admin/awards');
        $id = (int) ($_POST['nomination_id'] ?? 0);
        $stmt = $this->pdo->prepare(
            'SELECT n.*, c.title AS category_title FROM award_nominations n
             JOIN award_categories c ON c.id = n.category_id WHERE n.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            header('Location: ' . Router::url('/admin/awards?msg=' . urlencode('Nomination not found.')));
            exit;
        }
        [$defaultSubject, $defaultBody] = NominatorMailer::awardThankYou($row, (string) ($row['category_title'] ?? ''));
        $subject = Security::cleanText($_POST['subject'] ?? '', 255) ?: $defaultSubject;
        $body = trim((string) ($_POST['body'] ?? '')) ?: $defaultBody;
        $body = mb_substr($body, 0, 3000);
        $admin = $_SESSION['admin_user'];
        $result = (new NominatorMailer())->sendMessage(
            NominatorMailer::KIND_AWARD,
            $id,
            (string) $row['public_ref'],
            (string) $row['nominator_email'],
            (string) $row['nominator_name'],
            $subject,
            $body,
            'admin_reply',
            (string) $admin['username']
        );
        header('Location: ' . Router::url('/admin/awards?msg=' . urlencode($result['message'])));
        exit;
    }

    public function purgeCache(): void
    {
        $this->requireAuth();
        if (!Security::isSameOriginRequest(false)) {
            $this->jsonResponse(['success' => false, 'message' => 'Requests must originate from the Summit website.'], 403);
        }
        $this->cache->flush();

        $this->jsonResponse([
            'success' => true,
            'message' => 'Cache purged successfully. All page views will re-render fresh.'
        ]);
    }
}
