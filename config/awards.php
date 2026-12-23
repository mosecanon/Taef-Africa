<?php
/**
 * African Excellence Awards 2027 — Configuration
 * The African Executive Feature Summit 2027
 *
 * Timeline is enforced server-side. Operators may override the active
 * phase with the AWARDS_FORCE_PHASE environment variable
 * (nominations | voting | verification | results | upcoming) for
 * rehearsals or schedule changes without editing code.
 */

$countries = [
    'Algeria', 'Angola', 'Benin', 'Botswana', 'Burkina Faso', 'Burundi',
    'Cabo Verde', 'Cameroon', 'Central African Republic', 'Chad', 'Comoros',
    'Congo (DRC)', 'Congo (Republic)', "Côte d’Ivoire", 'Djibouti', 'Egypt',
    'Equatorial Guinea', 'Eritrea', 'Eswatini', 'Ethiopia', 'Gabon', 'Gambia',
    'Ghana', 'Guinea', 'Guinea-Bissau', 'Kenya', 'Lesotho', 'Liberia', 'Libya',
    'Madagascar', 'Malawi', 'Mali', 'Mauritania', 'Mauritius', 'Morocco',
    'Mozambique', 'Namibia', 'Niger', 'Nigeria', 'Rwanda',
    'Sao Tome and Principe', 'Senegal', 'Seychelles', 'Sierra Leone',
    'Somalia', 'South Africa', 'South Sudan', 'Sudan', 'Tanzania', 'Togo',
    'Tunisia', 'Uganda', 'Zambia', 'Zimbabwe',
];

return [
    'edition' => 'Inaugural Edition · 2027',
    'gala_display' => '27 April 2027 · African Excellence Gala, JW Marriott Nairobi',
    'contact_email' => 'partner@taef.africa',

    // ISO-8601 with Africa/Nairobi offset (UTC+03:00). Closing instants are inclusive.
    'timeline' => [
        'nominations_open'  => '2026-12-01T00:00:00+03:00',
        'nominations_close' => '2027-01-31T23:59:59+03:00',
        'voting_open'       => '2027-02-05T00:00:00+03:00',
        'voting_close'      => '2027-02-28T23:59:59+03:00',
        'gala'              => '2027-04-27T19:00:00+03:00',
    ],
    'display' => [
        'nominations' => '1 Dec 2026 – 31 Jan 2027',
        'shortlist'   => 'Shortlist announced 5 Feb 2027',
        'voting'      => '5 – 28 Feb 2027',
        'gala'        => '27 April 2027',
    ],

    // Public vote contributes 40%; independent jury assessment 60%.
    'vote_weight' => 40,
    'jury_weight' => 60,

    'criteria' => [
        ['title' => 'Leadership & Impact', 'weight' => 30, 'desc' => 'Measurable enterprise, institutional or community outcomes attributable to the nominee’s leadership.'],
        ['title' => 'Innovation & Excellence', 'weight' => 25, 'desc' => 'Originality, execution quality and demonstrable operational or market excellence.'],
        ['title' => 'Integrity & Governance', 'weight' => 20, 'desc' => 'Ethical stewardship, transparency, regulatory standing and governance practice.'],
        ['title' => 'Continental Reach', 'weight' => 15, 'desc' => 'Contribution beyond one market — AfCFTA alignment, cross-border scale or regional influence.'],
        ['title' => 'Sustainability & Legacy', 'weight' => 10, 'desc' => 'Enduring value: people developed, institutions strengthened and future value created.'],
    ],

    'categories' => [
        [
            'slug' => 'ceo-of-the-year',
            'title' => 'African CEO of the Year',
            'icon' => 'crown',
            'candidate_type' => 'person',
            'description' => 'The continent’s defining chief executive — outstanding enterprise performance, governance and continental impact.',
            'eligibility' => 'Serving CEO, Group CEO or Managing Director of an African-headquartered or Africa-led organisation.',
        ],
        [
            'slug' => 'women-in-leadership',
            'title' => 'Women in Leadership Excellence',
            'icon' => 'award',
            'candidate_type' => 'person',
            'description' => 'Honouring women executives whose leadership has reshaped institutions, markets and opportunity across Africa.',
            'eligibility' => 'Women in senior executive, founder or public leadership roles with a track record of measurable impact.',
        ],
        [
            'slug' => 'emerging-leader',
            'title' => 'Emerging African Leader of the Year',
            'icon' => 'compass',
            'candidate_type' => 'person',
            'description' => 'A breakout leader under 40 redefining what African enterprise and innovation can become.',
            'eligibility' => 'Aged 40 or under on 31 December 2026, with at least two years of demonstrable leadership outcomes.',
        ],
        [
            'slug' => 'founder-entrepreneur',
            'title' => 'Founder & Entrepreneur of the Year',
            'icon' => 'trending-up',
            'candidate_type' => 'person',
            'description' => 'The builder behind a high-growth African company — creating jobs, markets and enduring brand value.',
            'eligibility' => 'Founder or co-founder of an operating African business with verifiable growth and employment impact.',
        ],
        [
            'slug' => 'innovation-technology',
            'title' => 'Innovation & Technology Excellence',
            'icon' => 'cpu',
            'candidate_type' => 'person',
            'description' => 'Technology leadership turning frontier capability — AI, fintech, infrastructure — into African enterprise advantage.',
            'eligibility' => 'CTO, CIO, product or engineering leader, or founder of a technology-led organisation.',
        ],
        [
            'slug' => 'climate-action',
            'title' => 'Climate Action & Environmental Impact Award',
            'icon' => 'leaf',
            'candidate_type' => 'person',
            'description' => 'Leadership driving climate resilience, environmental stewardship and green transition across African enterprise and communities.',
            'eligibility' => 'Executives, founders or institutional leaders with auditable climate action programmes, emissions reduction or environmental impact initiatives.',
        ],
        [
            'slug' => 'food-security',
            'title' => 'Food Security Champion Award',
            'icon' => 'wheat',
            'candidate_type' => 'person',
            'description' => 'Leadership securing Africa\'s food systems — from agricultural innovation and supply-chain resilience to nutrition access and sustainable farming.',
            'eligibility' => 'Leaders in agribusiness, agricultural policy, food systems innovation or nutrition programmes with measurable continental impact.',
        ],
        [
            'slug' => 'research-knowledge',
            'title' => 'Research & Knowledge Advancement Award',
            'icon' => 'book-open',
            'candidate_type' => 'person',
            'description' => 'Advancing Africa\'s knowledge economy through research excellence, academic leadership and evidence-based policy innovation.',
            'eligibility' => 'Researchers, academic leaders, think-tank directors or institutional heads with peer-recognised contributions to African development knowledge.',
        ],
        [
            'slug' => 'healthcare-social',
            'title' => 'Healthcare & Social Development Award',
            'icon' => 'heart-pulse',
            'candidate_type' => 'person',
            'description' => 'Leadership transforming healthcare access, quality and social wellbeing — driving sustainable health systems and human capital development.',
            'eligibility' => 'Healthcare executives, public health leaders, social development practitioners or innovators with measurable health/social impact in Africa.',
        ],
        [
            'slug' => 'diplomatic-leadership',
            'title' => 'African Diplomatic Leadership Award',
            'icon' => 'globe',
            'candidate_type' => 'person',
            'description' => 'Diplomatic leadership advancing Africa\'s interests, regional integration and global partnerships — bridging governments, institutions and multilateral cooperation.',
            'eligibility' => 'Diplomats, government ministers, multilateral officials or institutional leaders shaping Africa\'s international relations and continental unity.',
        ],
    ],

    'countries' => $countries,

    // Server-enforced limits (per IP unless stated).
    'limits' => [
        'nominate_ip_per_hour'   => 12,
        'nominate_email_per_day' => 5,
        'vote_ip_per_hour'       => 20,
        'csrf_per_hour'          => 120,
        'partner_ip_per_hour'    => 10,
        'register_ip_per_hour'   => 20,
        'speaker_ip_per_hour'    => 6,
        'contact_ip_per_hour'    => 15,
    ],
];
