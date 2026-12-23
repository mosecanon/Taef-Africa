<?php
namespace App\Controllers;

use App\Awards;
use App\SpeakerNominations;
use App\Cache;
use App\Database;
use App\Router;
use App\Security;
use PDO;

class PageController
{
    private Cache $cache;
    private array $config;

    public function __construct()
    {
        $this->cache = Cache::getInstance();
        $this->config = require __DIR__ . '/../../config/app.php';
    }

    private function renderWithCache(string $cacheKey, string $viewFile, array $data = []): void
    {
        $cache = $this->cache;
        $driver = $cache->getDriverName();
        $cachedHtml = $cache->get($cacheKey);

        if ($cachedHtml !== null) {
            header("X-Cache: HIT");
            header("X-Cache-Driver: " . $driver);
            echo $cachedHtml;
            return;
        }

        // Cache Miss: Render view and capture buffer
        header("X-Cache: MISS");
        header("X-Cache-Driver: " . $driver);

        // Extract variables for views
        $config = $this->config;
        extract($data);

        ob_start();
        include __DIR__ . '/../../views/layout/header.php';
        include __DIR__ . '/../../views/pages/' . $viewFile . '.php';
        include __DIR__ . '/../../views/layout/footer.php';
        $output = ob_get_clean();

        // Store in Predis cache for 5 minutes
        $cache->set($cacheKey, $output, 300);

        echo $output;
    }

    public function home(): void
    {
        $this->renderWithCache('page_home', 'home', [
            'pageTitle' => "The African Executive Feature Summit 2027 | Shaping Africa's Future",
            'metaDesc' => "The premier continental leadership platform convening corporate executives, founders, investors, policymakers, and innovators to shape Africa's economic trajectory.",
            'activeNav' => 'Home',
            'tracks' => $this->config['conversation_tracks'] ?? [],
            'pillars' => $this->config['pillars'] ?? []
        ]);
    }

    public function about(): void
    {
        header("Location: " . Router::url('/#about'), true, 302);
        exit;
    }

    public function speakers(): void
    {
        header("Location: " . Router::url('/speaker-nominations'), true, 302);
        exit;
    }

    public function partnerships(): void
    {
        header("Location: " . Router::url('/#partnerships'), true, 302);
        exit;
    }

    public function register(): void
    {
        header("Location: " . Router::url('/#partnerships'), true, 302);
        exit;
    }

    public function contact(): void
    {
        header("Location: " . Router::url('/#contact'), true, 302);
        exit;
    }

    public function awards(): void
    {
        // Awards is dynamic (phase, live counts, per-session CSRF token,
        // voter state) and must never be served from the page cache.
        Security::startSession();
        Security::sendSecurityHeaders(false);
        header('Cache-Control: private, no-store');

        $config = require __DIR__ . '/../../config/awards.php';
        $this->config = $this->config; // keep summit config available to layout

        $awards = new Awards();
        $awards->ensureSchema();
        $phase = $awards->phase();
        $categories = $awards->categoriesWithCounts();
        $stats = $awards->stats();
        $candidates = in_array($phase['key'], ['voting', 'verification', 'results'], true)
            ? $awards->candidates()
            : [];
        $grouped = [];
        foreach ($candidates as $candidate) {
            $grouped[$candidate['category_slug']][] = $candidate;
        }

        $pageTitle = "The African Executive Feature Awards 2027 | AEFS";
        $metaDesc = "Nominate Africa's finest CEOs, founders and leaders — and vote for the 2027 African Excellence Awards, revealed at the African Executive Feature Summit gala in Nairobi.";
        $activeNav = 'Awards';
        $csrfToken = Security::csrfToken();
        $formStartedAt = time();

        include __DIR__ . '/../../views/layout/header.php';
        include __DIR__ . '/../../views/pages/awards.php';
        include __DIR__ . '/../../views/layout/footer.php';
    }

    public function speakerNominations(): void
    {
        // Dynamic per-session CSRF token — never serve from page cache.
        Security::startSession();
        Security::sendSecurityHeaders(false);
        header('Cache-Control: private, no-store');

        $awardsConfig = require __DIR__ . '/../../config/awards.php';
        $countries = array_merge($awardsConfig['countries'], ['Diaspora / Other']);
        $tracks = SpeakerNominations::trackTitles();
        $formats = SpeakerNominations::formats();
        $genders = SpeakerNominations::genders();

        $pageTitle = "Nominate a Speaker | The African Executive Feature Summit 2027";
        $metaDesc = "Nominate a distinguished speaker for TAEF 2027 — thought leaders, industry experts, entrepreneurs, policymakers and changemakers aligning with our thematic tracks.";
        $activeNav = 'Speakers';
        $csrfToken = Security::csrfToken();
        $formStartedAt = time();

        include __DIR__ . '/../../views/layout/header.php';
        include __DIR__ . '/../../views/pages/speaker-nominations.php';
        include __DIR__ . '/../../views/layout/footer.php';
    }
}
