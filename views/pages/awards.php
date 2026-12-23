<?php
/**
 * The African Executive Feature Awards 2027 — Public Page (Minimalist Redesign)
 * Clean, scannable, light-form aesthetic.
 */
$phaseKey = $phase['key'] ?? 'upcoming';
$phaseLabel = $phase['label'] ?? 'The African Executive Feature Awards';
$awardInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') { $initials .= mb_strtoupper(mb_substr($part, 0, 1)); }
        if (mb_strlen($initials) >= 2) break;
    }
    return $initials !== '' ? $initials : '★';
};
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>

<!-- =========================================================================
     HERO — Dark, atmospheric, single message
     ========================================================================= -->
<section class="relative w-full overflow-hidden bg-obsidian text-white pt-[72px]">
    <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 hero-gradient-mesh opacity-50"></div>
        <div class="absolute -top-40 right-0 w-[420px] h-[280px] bg-gold-accent/0.08 blur-[120px] rounded-full"></div>
    </div>

    <div class="relative max-w-5xl mx-auto px-6 sm:px-8 lg:px-12 pt-20 lg:pt-28 pb-16 lg:pb-20 text-center">
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-obsidian/60 border border-gold-accent/30 backdrop-blur text-gold-accent font-mono text-[10px] uppercase tracking-[0.18em] font-semibold">
            <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
            The African Executive Feature Awards 2027
        </span>

        <h1 class="mt-6 font-display font-black tracking-[-0.03em] leading-[1.02] text-4xl sm:text-5xl lg:text-6xl uppercase">
            Africa&rsquo;s excellence,<br><span class="text-gold-accent">recognised.</span>
        </h1>

        <p class="mt-5 text-slate-300 text-base sm:text-lg leading-relaxed font-light max-w-2xl mx-auto">
            Nominate the leaders shaping the continent. Vote on the verified shortlist. Winners revealed at the Gala in Nairobi.
        </p>

        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
            <?php if (!empty($phase['nominations_open'])): ?>
                <a href="#nominate" class="px-7 py-3.5 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center shadow-lg shadow-gold-accent/20 transition-all duration-300 inline-flex items-center justify-center gap-2">
                    <span>Nominate a Leader</span><i data-lucide="arrow-down-right" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
            <?php if (!empty($phase['voting_open'])): ?>
                <a href="#vote" class="px-7 py-3.5 rounded-full bg-lime-accent hover:bg-lime-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center transition-all duration-300 inline-flex items-center justify-center gap-2">
                    <span>Vote Now</span><i data-lucide="check" class="w-4 h-4"></i>
                </a>
            <?php else: ?>
                <a href="#categories" class="px-7 py-3.5 rounded-full bg-white/0.06 hover:bg-white/10 border border-white/20 text-white text-xs font-bold uppercase tracking-widest text-center backdrop-blur transition-all duration-300 inline-flex items-center justify-center gap-2">
                    <span>Explore Categories</span><i data-lucide="arrow-down" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>

        <?php if (!empty($phase['next_deadline_ts'])): ?>
            <p class="mt-6 font-mono text-[11px] uppercase tracking-widest text-slate-400 flex items-center justify-center gap-2">
                <i data-lucide="timer" class="w-3.5 h-3.5 text-gold-accent"></i>
                <span><?= $esc($phase['next_deadline_label']) ?> in</span>
                <span id="awards-countdown" data-deadline="<?= (int) $phase['next_deadline_ts'] ?>" class="text-white font-semibold normal-case tracking-normal">—</span>
            </p>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================================
     CATEGORIES — Clean grid, one line each
     ========================================================================= -->
<section id="categories" class="relative py-16 sm:py-20 bg-white border-t border-slate-100 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">
        <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-14">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold mb-2">01 // Categories</span>
            <h2 class="font-display font-black text-obsidian text-3xl sm:text-4xl lg:text-5xl uppercase leading-[1.05]">Eight ways to honour excellence.</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($categories as $i => $cat): ?>
                <article class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-gold-accent/50 hover:shadow-lg transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-10 h-10 rounded-xl bg-gold-accent/10 border border-gold-accent/30 text-gold-accent flex items-center justify-center"><i data-lucide="<?= $esc($cat['icon']) ?>" class="w-5 h-5"></i></span>
                        <span class="font-mono text-[10px] text-slate-500 font-semibold"><?= sprintf('%02d', $i + 1) ?> / 08</span>
                    </div>
                    <h3 class="font-display font-bold text-obsidian text-lg leading-snug group-hover:text-gold-accent transition-colors mb-2"><?= $esc($cat['title']) ?></h3>
                    <p class="text-xs text-slate-500 leading-relaxed mb-4"><?= $esc($cat['description']) ?></p>
                    <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                        <span class="font-mono text-[10px] uppercase tracking-wider text-slate-500"><?= (int) ($cat['candidate_count'] ?? 0) ?> shortlisted</span>
                        <?php if (!empty($phase['nominations_open'])): ?>
                            <a href="#nominate" data-nominate-category="<?= $esc($cat['slug']) ?>" class="nominate-for-category inline-flex items-center gap-1 text-[11px] font-mono font-bold uppercase tracking-wider text-emerald-700 hover:text-emerald-600 transition-colors">Nominate <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
                        <?php elseif (!empty($phase['voting_open']) && (int) ($cat['candidate_count'] ?? 0) > 0): ?>
                            <a href="#vote" data-vote-category="<?= $esc($cat['slug']) ?>" class="vote-for-category inline-flex items-center gap-1 text-[11px] font-mono font-bold uppercase tracking-wider text-emerald-700 hover:text-emerald-600 transition-colors">Vote <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =========================================================================
     SHORTLIST / VOTE — White cards, clear actions
     ========================================================================= -->
<section id="vote" class="relative py-16 sm:py-20 bg-slate-50 border-t border-slate-100 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">

        <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-14">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold mb-2">02 // Public Vote</span>
            <h2 class="font-display font-black text-obsidian text-3xl sm:text-4xl uppercase leading-[1.05]">The shortlist.<br><span class="text-emerald-700">Your voice counts.</span></h2>
            <p class="mt-3 text-slate-600 text-sm sm:text-base leading-relaxed">One vote per category, per email. Public vote contributes <?= (int) $config['vote_weight'] ?>%; independent jury <?= (int) $config['jury_weight'] ?>%.</p>
        </div>

        <?php if ($phaseKey === 'nominations' || $phaseKey === 'upcoming'): ?>
            <div class="p-10 sm:p-14 rounded-3xl bg-white border border-slate-200 text-center space-y-5 max-w-xl mx-auto">
                <span class="mx-auto w-12 h-12 rounded-full bg-emerald-800 text-lime-kinetic flex items-center justify-center"><i data-lucide="hourglass" class="w-5 h-5"></i></span>
                <h3 class="font-display font-bold text-obsidian text-2xl">Voting opens with the shortlist</h3>
                <p class="text-slate-600 text-sm leading-relaxed">Nominations are <?= $phaseKey === 'upcoming' ? 'opening soon' : 'open now' ?> until <?= $esc($config['display']['nominations']) ?>. Shortlist published <?= $esc($config['display']['shortlist']) ?>.</p>
                <?php if (!empty($phase['nominations_open'])): ?>
                    <a href="#nominate" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian text-xs font-bold uppercase tracking-widest transition-all"><span>Make a Nomination</span><i data-lucide="arrow-down-right" class="w-4 h-4"></i></a>
                <?php endif; ?>
            </div>

        <?php elseif (empty($candidates)): ?>
            <div class="p-10 sm:p-14 rounded-3xl bg-white border border-slate-200 text-center space-y-5 max-w-xl mx-auto">
                <span class="mx-auto w-12 h-12 rounded-full bg-emerald-800 text-lime-kinetic flex items-center justify-center"><i data-lucide="clipboard-check" class="w-5 h-5"></i></span>
                <h3 class="font-display font-bold text-obsidian text-2xl">Shortlist in verification</h3>
                <p class="text-slate-600 text-sm leading-relaxed">The secretariat is verifying nominations. Shortlist appears here on <?= $esc($config['display']['shortlist']) ?>.</p>
            </div>

        <?php else: ?>
            <!-- Filter + search bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter candidates by category">
                    <button type="button" class="award-filter-btn px-4 py-2 rounded-full text-[11px] font-mono font-bold uppercase tracking-wider bg-obsidian text-white transition-all" data-filter="all" role="tab" aria-selected="true">All Categories</button>
                    <?php foreach ($categories as $cat): if (!empty($grouped[$cat['slug']])): ?>
                        <button type="button" class="award-filter-btn px-4 py-2 rounded-full text-[11px] font-mono font-bold uppercase tracking-wider bg-white border border-slate-200 text-slate-600 hover:border-emerald-600/50 transition-all" data-filter="<?= $esc($cat['slug']) ?>" role="tab" aria-selected="false"><?= $esc($cat['title']) ?></button>
                    <?php endif; endforeach; ?>
                </div>
                <label class="relative block w-full sm:w-72">
                    <span class="sr-only">Search candidates</span>
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" id="candidate-search" placeholder="Search name, organisation, country…" class="w-full pl-11 pr-4 py-3 rounded-full bg-white border border-slate-200 text-sm text-obsidian placeholder-slate-400 focus:outline-none focus:border-emerald-600 transition-colors" autocomplete="off">
                </label>
            </div>

            <p class="font-mono text-[11px] uppercase tracking-widest text-slate-400 mb-6"><span id="candidate-visible-count"><?= count($candidates) ?></span> of <?= count($candidates) ?> shortlisted · <?= number_format((int) ($stats['votes'] ?? 0)) ?> votes cast</p>

            <div id="candidate-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($candidates as $cand): ?>
                    <article class="candidate-card p-5 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600/50 hover:shadow-xl transition-all duration-300 flex flex-col space-y-3"
                             data-category="<?= $esc($cand['category_slug']) ?>"
                             data-search="<?= $esc(mb_strtolower($cand['full_name'] . ' ' . $cand['organisation'] . ' ' . $cand['country'] . ' ' . $cand['category_title'])) ?>">
                        <div class="flex items-start justify-between gap-3">
                            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-deep to-emerald-800 border border-gold-accent/40 text-gold-accent font-display font-black text-lg flex items-center justify-center shrink-0" aria-hidden="true"><?= $esc($awardInitials((string) $cand['full_name'])) ?></span>
                            <?php if (!empty($cand['is_winner'])): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gold-accent/15 border border-gold-accent/50 text-[10px] font-mono font-bold uppercase tracking-wider text-yellow-700"><i data-lucide="trophy" class="w-3 h-3"></i> Winner</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-200 text-[10px] font-mono uppercase tracking-wider text-slate-500"><?= $esc($cand['category_title']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-1 flex-1">
                            <h3 class="font-display font-bold text-obsidian text-lg leading-tight"><?= $esc($cand['full_name']) ?></h3>
                            <p class="text-xs font-mono text-emerald-700 font-semibold"><?= $esc(trim(($cand['designation'] ?? '') . ((($cand['designation'] ?? '') !== '' && ($cand['organisation'] ?? '') !== '') ? ' · ' : '') . ($cand['organisation'] ?? ''))) ?></p>
                            <p class="text-xs text-slate-400 flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i> <?= $esc($cand['country']) ?> <span class="mx-1 text-slate-300">·</span> <i data-lucide="file-check" class="w-3 h-3"></i> <?= (int) $cand['nominations_count'] ?> nomination<?= (int) $cand['nominations_count'] === 1 ? '' : 's' ?></p>
                            <?php if (!empty($cand['bio'])): ?>
                                <p class="text-sm text-slate-600 leading-relaxed pt-1 line-clamp-3"><?= $esc($cand['bio']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between text-[11px] font-mono">
                                <span class="text-slate-500 uppercase tracking-wider">Public votes</span>
                                <span class="font-bold text-obsidian"><span id="vote-count-<?= (int) $cand['id'] ?>"><?= number_format((int) $cand['votes_count']) ?></span> <span class="text-slate-400 font-normal">(<?= $esc((string) $cand['vote_percent']) ?>%)</span></span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden" role="img" aria-label="<?= $esc($cand['full_name']) ?> has <?= (int) $cand['votes_count'] ?> public votes">
                                <div id="vote-bar-<?= (int) $cand['id'] ?>" class="h-full rounded-full bg-gradient-to-r from-emerald-700 to-lime-accent transition-all duration-500" style="width: <?= (float) $cand['vote_percent'] ?>%"></div>
                            </div>

                            <?php if (!empty($phase['voting_open'])): ?>
                                <button type="button" class="vote-btn w-full px-4 py-3 rounded-full bg-obsidian hover:bg-emerald-900 text-white text-[11px] font-mono font-bold uppercase tracking-widest transition-all inline-flex items-center justify-center gap-2"
                                        data-candidate-id="<?= (int) $cand['id'] ?>"
                                        data-category-slug="<?= $esc($cand['category_slug']) ?>"
                                        data-category-title="<?= $esc($cand['category_title']) ?>"
                                        data-candidate-name="<?= $esc($cand['full_name']) ?>">
                                    <i data-lucide="heart" class="w-3.5 h-3.5 text-lime-kinetic"></i><span>Vote</span>
                                </button>
                            <?php elseif ($phaseKey === 'verification'): ?>
                                <p class="text-center font-mono text-[10px] uppercase tracking-widest text-slate-400 pt-2">Voting opens <?= $esc($config['display']['shortlist']) ?></p>
                            <?php else: ?>
                                <p class="text-center font-mono text-[10px] uppercase tracking-widest text-slate-400 pt-2">Voting closed · winners at the Gala</p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p id="candidate-empty" class="hidden text-center py-10 font-mono text-xs uppercase tracking-widest text-slate-400">No shortlisted leaders match your search.</p>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================================
     NOMINATION FORM — Light background, clear sections
     ========================================================================= -->
<section id="nominate" class="relative py-16 sm:py-20 bg-white border-t border-slate-100 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">

        <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-14">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold mb-2">03 // Nominate</span>
            <h2 class="font-display font-black text-obsidian text-3xl sm:text-4xl lg:text-5xl uppercase leading-[1.05]">Put a leader<br><span class="text-emerald-700">forward.</span></h2>
            <p class="mt-3 text-slate-600 text-sm sm:text-base leading-relaxed">Tell us who they are, what they&rsquo;ve built, and why it matters. Specific outcomes strengthen every nomination.</p>
        </div>

        <?php if (empty($phase['nominations_open'])): ?>
            <div class="p-8 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-4 max-w-xl mx-auto">
                <span class="mx-auto w-12 h-12 rounded-full bg-white border border-slate-200 text-emerald-700 flex items-center justify-center"><i data-lucide="hourglass" class="w-5 h-5"></i></span>
                <h3 class="font-display font-bold text-obsidian text-2xl">Nominations <?= $phaseKey === 'upcoming' ? 'open soon' : 'are closed' ?></h3>
                <p class="text-slate-600 text-sm leading-relaxed">The window runs <?= $esc($config['display']['nominations']) ?>. <?= $phaseKey === 'voting' ? 'Visit the shortlist above to cast your vote.' : 'Prepare your nominee&rsquo;s key outcomes in advance.' ?></p>
                <a href="#vote" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian font-mono font-bold text-xs uppercase tracking-widest transition-all"><span>View the Shortlist</span><i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            </div>
        <?php else: ?>
            <form id="nomination-form" action="<?= url('/api/awards/nominate') ?>" method="POST" class="max-w-2xl mx-auto space-y-6" novalidate>
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <input type="hidden" name="form_started_at" value="<?= (int) $formStartedAt ?>">
                <div class="absolute -left-[9999px] top-auto w-px h-px overflow-hidden" aria-hidden="true">
                    <label>Company website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
                </div>

                <fieldset class="space-y-5">
                    <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-2 block">The Nominee</legend>

                    <div>
                        <label for="nom-category" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Award Category <span class="text-emerald-700">*</span></label>
                        <select id="nom-category" name="category" required class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                            <option value="">Select a category…</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $esc($cat['slug']) ?>"><?= $esc($cat['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nominee-name" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee Full Name <span class="text-emerald-700">*</span></label>
                            <input type="text" id="nominee-name" name="nominee_name" required maxlength="150" placeholder="e.g. Amina Wambui" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                        <div>
                            <label for="nominee-title" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Current Title</label>
                            <input type="text" id="nominee-title" name="nominee_title" maxlength="150" placeholder="Chief Executive Officer" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nominee-org" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Organisation / Brand <span class="text-emerald-700">*</span></label>
                            <input type="text" id="nominee-org" name="nominee_org" required maxlength="180" placeholder="Organisation name" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                        <div>
                            <label for="nominee-country" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee Country <span class="text-emerald-700">*</span></label>
                            <select id="nominee-country" name="nominee_country" required class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                                <option value="">Select country…</option>
                                <?php foreach ($config['countries'] as $country): ?>
                                    <option value="<?= $esc($country) ?>"><?= $esc($country) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nominee-email" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee Email <span class="text-slate-500 normal-case">(optional)</span></label>
                            <input type="email" id="nominee-email" name="nominee_email" maxlength="254" placeholder="leader@organisation.com" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                        <div>
                            <label for="nominee-link" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Profile / Company Link <span class="text-slate-500 normal-case">(optional)</span></label>
                            <input type="url" id="nominee-link" name="nominee_link" maxlength="255" placeholder="https://…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                    </div>

                    <div>
                        <label for="nominee-reason" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Why does this leader deserve recognition? <span class="text-emerald-700">*</span></label>
                        <textarea id="nominee-reason" name="reason" required minlength="100" maxlength="2000" rows="5" placeholder="Share specific outcomes: growth achieved, people employed or developed, markets opened, institutions strengthened…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"></textarea>
                        <p class="text-[11px] font-mono text-slate-500 mt-1.5 flex justify-between"><span id="reason-count">0</span> / 2000 characters · minimum 100</p>
                    </div>
                </fieldset>

                <fieldset class="space-y-5 border-t border-slate-200 pt-6">
                    <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-2 block">About You, the Nominator</legend>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nominator-name" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Full Name <span class="text-emerald-700">*</span></label>
                            <input type="text" id="nominator-name" name="nominator_name" required maxlength="150" autocomplete="name" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                        <div>
                            <label for="nominator-email" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Email <span class="text-emerald-700">*</span></label>
                            <input type="email" id="nominator-email" name="nominator_email" required maxlength="254" autocomplete="email" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nominator-org" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Organisation <span class="text-slate-500 normal-case">(optional)</span></label>
                            <input type="text" id="nominator-org" name="nominator_org" maxlength="180" autocomplete="organization" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        </div>
                        <div>
                            <label for="nominator-country" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Country</label>
                            <select id="nominator-country" name="nominator_country" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                                <option value="">Select country…</option>
                                <?php foreach ($config['countries'] as $country): ?>
                                    <option value="<?= $esc($country) ?>"><?= $esc($country) ?></option>
                                <?php endforeach; ?>
                                <option value="Diaspora / Other">Diaspora / Other</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="nominator-relationship" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your relationship to the nominee</label>
                        <select id="nominator-relationship" name="relationship" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                            <option>Member of the Public</option>
                            <option>Self</option>
                            <option>Colleague / Team Member</option>
                            <option>Client or Partner</option>
                            <option>Other</option>
                        </select>
                    </div>
                </fieldset>

                <div class="space-y-3 border-t border-slate-200 pt-6">
                    <label class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed cursor-pointer">
                        <input type="checkbox" id="nomination-consent" name="consent" value="1" required class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                        <span>I confirm this nomination is accurate to the best of my knowledge, and I agree to the Awards Secretariat contacting the nominee&rsquo;s organisation to verify it. <span class="text-emerald-700">*</span></span>
                    </label>
                    <label class="flex items-start gap-3 text-sm text-slate-500 leading-relaxed cursor-pointer">
                        <input type="checkbox" id="nomination-optin" name="marketing_optin" value="1" class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                        <span>Keep me updated on the awards shortlist and gala invitations. <span class="text-slate-400">(optional — unsubscribe anytime)</span></span>
                    </label>
                    <p class="text-[11px] text-slate-500 leading-relaxed">Your email is stored securely to administer your nomination, prevent duplicates and stop automated abuse. It is never published.</p>
                </div>

                <div id="nomination-feedback" class="hidden p-4 rounded-xl text-sm font-mono" role="status" aria-live="polite"></div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2">
                    <span class="text-[11px] font-mono text-slate-500 flex items-center gap-1.5"><i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-700"></i> Protected submission · no fee, ever</span>
                    <button type="submit" id="nomination-submit-btn" class="w-full sm:w-auto px-8 py-4 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian font-mono font-bold text-xs uppercase tracking-widest transition-all duration-200 inline-flex items-center justify-center gap-2">
                        <span>Submit Nomination</span><i data-lucide="send" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </form>

            <div id="nomination-success" class="hidden max-w-xl mx-auto text-center py-10 space-y-5">
                <span class="mx-auto w-14 h-14 rounded-full bg-emerald-800 text-lime-kinetic flex items-center justify-center"><i data-lucide="check" class="w-6 h-6"></i></span>
                <h3 class="font-display font-bold text-obsidian text-2xl">Nomination received</h3>
                <p class="text-slate-600 text-sm leading-relaxed">Thank you. Your nomination has been logged confidentially for verification. Please keep your reference:</p>
                <p id="nomination-reference" class="font-mono font-bold text-gold-accent text-lg tracking-widest"></p>
                <p class="text-xs text-slate-500">Shortlist announced <?= $esc($config['display']['shortlist']) ?>. Winners at the Gala, <?= $esc($config['display']['gala']) ?>.</p>
                <button type="button" id="nominate-another-btn" class="mt-2 px-6 py-3 rounded-full bg-slate-100 border border-slate-200 hover:bg-slate-200 text-obsidian font-mono text-xs uppercase tracking-wider transition-all">Nominate another leader</button>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================================
     FAQ + GALA — Clean accordions, sticky sidebar card
     ========================================================================= -->
<section id="faq" class="relative py-16 sm:py-20 bg-slate-50 border-t border-slate-100 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">

        <div class="lg:col-span-7 space-y-6">
            <div class="space-y-3 mb-6">
                <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold">04 // Questions</span>
                <h2 class="font-display font-black text-obsidian text-3xl sm:text-4xl uppercase leading-[1.08]">Before you<br>nominate.</h2>
            </div>
            <div class="space-y-3">
                <?php
                $faqs = [
                    ['Who can nominate?', 'Anyone, anywhere. You may nominate yourself or another leader; simply disclose your relationship in the form.'],
                    ['Does it cost anything?', 'No. Nominations and voting are always free. If anyone requests payment to influence the outcome, report it to the Secretariat immediately.'],
                    ['Can the same leader be nominated more than once?', 'Yes — and it helps. Corroborating nominations from different people are merged during verification and demonstrate independent recognition.'],
                    ['When will I know who was shortlisted?', 'The verified shortlist is published on this page on ' . $config['display']['shortlist'] . ', when public voting opens. Nominees are never published before verification.'],
                    ['How does voting work?', 'Vote once per category using your email address. Your vote is authenticated, deduplicated and contributes ' . $config['vote_weight'] . '% of the final category score, alongside the jury&rsquo;s ' . $config['jury_weight'] . '% assessment.'],
                    ['Who decides the winners?', 'An independent jury panel applies the published criteria. Public votes inform the decision but cannot, on their own, determine a winner.'],
                    ['What happens to my personal information?', 'Emails are used only to administer the awards, prevent duplication and abuse, and — only with your explicit opt-in — to send shortlist and gala updates. Voter emails are stored in hashed form for deduplication and are never published.'],
                ];
                foreach ($faqs as $faq):
                ?>
                    <details class="group rounded-xl bg-white border border-slate-200 open:border-emerald-600/40 transition-colors">
                        <summary class="flex items-center justify-between gap-4 p-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                            <span class="font-display font-semibold text-obsidian text-sm sm:text-base"><?= $esc($faq[0]) ?></span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-emerald-700 shrink-0 transition-transform duration-300 group-open:rotate-180"></i>
                        </summary>
                        <p class="px-4 pb-4 text-sm text-slate-600 leading-relaxed"><?= $esc($faq[1]) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="sticky top-24 p-6 rounded-2xl bg-obsidian border border-gold-accent/30 space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-accent/10 border border-gold-accent/40 text-gold-accent font-mono text-[10px] uppercase tracking-widest font-bold"><i data-lucide="trophy" class="w-3.5 h-3.5"></i> The Gala</span>
                <h3 class="font-display font-black text-white text-2xl sm:text-3xl leading-tight">Winners revealed live in Nairobi.</h3>
                <p class="text-sm text-slate-300 leading-relaxed">The African Executive Feature Awards conclude at the Summit&rsquo;s African Executive Feature Gala — an evening honouring the leaders defining the continent&rsquo;s next decade.</p>
                <ul class="space-y-2.5 text-sm text-slate-400 border-t border-white/10 pt-4">
                    <li class="flex gap-2.5"><i data-lucide="calendar" class="w-4 h-4 text-gold-accent shrink-0 mt-0.5"></i><?= $esc($config['gala_display']) ?></li>
                    <li class="flex gap-2.5"><i data-lucide="map-pin" class="w-4 h-4 text-gold-accent shrink-0 mt-0.5"></i>JW Marriott Hotel, Nairobi, Kenya</li>
                    <li class="flex gap-2.5"><i data-lucide="ticket" class="w-4 h-4 text-gold-accent shrink-0 mt-0.5"></i>Shortlisted leaders and nominators are invited by the Secretariat</li>
                </ul>
                <div class="border-t border-white/10 pt-4 flex flex-col gap-3">
                    <?php if (!empty($phase['nominations_open'])): ?>
                        <a href="#nominate" class="w-full px-6 py-3.5 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center transition-all inline-flex items-center justify-center gap-2"><span>Nominate Before <?= $esc(explode('–', $config['display']['nominations'])[1] ?? '') ?></span><i data-lucide="arrow-up-right" class="w-4 h-4"></i></a>
                    <?php elseif (!empty($phase['voting_open'])): ?>
                        <a href="#vote" class="w-full px-6 py-3.5 rounded-full bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold uppercase tracking-widest text-center transition-all inline-flex items-center justify-center gap-2"><span>Cast Your Vote</span><i data-lucide="check" class="w-4 h-4"></i></a>
                    <?php endif; ?>
                    <a href="<?= url('/#partnerships') ?>" class="open-partner-modal-btn w-full px-6 py-3.5 rounded-full bg-white/0.05 hover:bg-white/10 border border-white/20 text-white text-xs font-bold uppercase tracking-widest text-center transition-all">Partner With the Summit</a>
                </div>
                <p class="font-mono text-[10px] uppercase tracking-widest text-slate-500 text-center">Inaugural Edition · 2027</p>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================================
     VOTE DIALOG — Light modal
     ========================================================================= -->
<?php if (!empty($phase['voting_open'])): ?>
    <div id="vote-dialog" class="fixed inset-0 z-[70] hidden bg-black/60 backdrop-blur-sm items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="vote-dialog-title">
        <div class="relative w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl p-6 sm:p-8 space-y-6 max-h-[92vh] overflow-y-auto">
            <button type="button" id="close-vote-dialog" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-2 rounded-lg hover:bg-slate-100 transition-colors" aria-label="Close vote dialog">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <div class="space-y-2 pr-10">
                <span id="vote-dialog-category" class="inline-block px-3 py-1 rounded-full bg-gold-accent/10 border border-gold-accent/40 text-gold-accent font-mono text-[10px] uppercase tracking-widest font-bold"></span>
                <h3 id="vote-dialog-title" class="font-display font-bold text-obsidian text-2xl leading-tight"></h3>
                <p class="text-xs sm:text-sm text-slate-500 font-light leading-relaxed">One vote per category, per email address. Your email is hashed for deduplication and never published.</p>
            </div>

            <form id="vote-form" class="space-y-4" novalidate>
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <input type="hidden" name="candidate_id" id="vote-candidate-id" value="">
                <input type="hidden" name="form_started_at" id="vote-form-started" value="<?= (int) $formStartedAt ?>">
                <div class="absolute -left-[9999px] top-auto w-px h-px overflow-hidden" aria-hidden="true">
                    <label>Company website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
                </div>
                <div>
                    <label for="voter-name" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Full Name <span class="text-emerald-700">*</span></label>
                    <input type="text" id="voter-name" name="voter_name" required maxlength="150" autocomplete="name" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-600/20 transition-all">
                </div>
                <div>
                    <label for="voter-email" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Email <span class="text-emerald-700">*</span></label>
                    <input type="email" id="voter-email" name="voter_email" required maxlength="254" autocomplete="email" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-600/20 transition-all">
                </div>
                <div>
                    <label for="voter-country" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Your Country</label>
                    <select id="voter-country" name="voter_country" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-600/20 transition-all">
                        <option value="">Select country…</option>
                        <?php foreach ($config['countries'] as $country): ?>
                            <option value="<?= $esc($country) ?>"><?= $esc($country) ?></option>
                        <?php endforeach; ?>
                        <option value="Diaspora / Other">Diaspora / Other</option>
                    </select>
                </div>
                <label class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed cursor-pointer">
                    <input type="checkbox" id="vote-consent" name="consent" value="1" required class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                    <span>I confirm this is my vote in this category. <span class="text-emerald-700">*</span></span>
                </label>
                <label class="flex items-start gap-3 text-sm text-slate-500 leading-relaxed cursor-pointer">
                    <input type="checkbox" id="vote-optin" name="marketing_optin" value="1" class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                    <span>Keep me updated on the shortlist and gala. <span class="text-slate-400">(optional)</span></span>
                </label>
                <div id="vote-feedback" class="hidden p-3.5 rounded-xl text-xs font-mono" role="status" aria-live="polite"></div>
                <button type="submit" id="vote-submit-btn" class="w-full px-6 py-4 rounded-full bg-emerald-700 hover:bg-emerald-600 text-white font-mono font-bold text-xs uppercase tracking-widest transition-all inline-flex items-center justify-center gap-2">
                    <span>Record My Vote</span><i data-lucide="heart" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<script src="<?= url('/assets/js/awards.js') ?>"></script>
