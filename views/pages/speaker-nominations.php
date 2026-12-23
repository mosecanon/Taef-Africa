<?php
/**
 * TAEF 2027 Speaker Nomination Page
 * Variables from PageController::speakerNominations():
 * $countries, $tracks, $formats, $genders, $csrfToken, $formStartedAt.
 */
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

// Restore saved form state from localStorage (server-side fallback)
$savedState = [];
$savedJson = $_COOKIE['speaker_nomination_state'] ?? null;
if ($savedJson !== null) {
    $decoded = json_decode($savedJson, true);
    if (is_array($decoded)) {
        $savedState = $decoded;
    }
}
?>

<!-- =========================================================================
     HERO
     ========================================================================= -->
<section class="relative w-full overflow-hidden bg-obsidian text-white pt-[72px]">
    <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 hero-gradient-mesh opacity-50"></div>
        <div class="absolute -top-40 right-0 w-[420px] h-[280px] bg-gold-accent/0.08 blur-[120px] rounded-full"></div>
    </div>

    <div class="relative max-w-5xl mx-auto px-6 sm:px-8 lg:px-12 pt-20 lg:pt-28 pb-16 lg:pb-20 text-center">
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-obsidian/60 border border-gold-accent/30 backdrop-blur text-gold-accent font-mono text-[10px] uppercase tracking-[0.18em] font-semibold">
            <i data-lucide="mic" class="w-3.5 h-3.5"></i>
            TAEF 2027 Speaker Nominations
        </span>

        <h1 class="mt-6 font-display font-black tracking-[-0.03em] leading-[1.02] text-4xl sm:text-5xl lg:text-6xl uppercase">
            Nominate a <span class="text-gold-accent">speaker.</span>
        </h1>

        <p class="mt-5 text-slate-300 text-base sm:text-lg leading-relaxed font-light max-w-2xl mx-auto">
            Shaping conversations. Inspiring leadership. Creating impact.<br class="hidden sm:block">
            Invite a thought leader whose voice belongs on the TAEF 2027 stage.
        </p>

        <div class="mt-8">
            <a href="#nominate" class="px-7 py-3.5 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center shadow-lg shadow-gold-accent/20 transition-all duration-300 inline-flex items-center justify-center gap-2">
                <span>Start Nomination</span><i data-lucide="arrow-down-right" class="w-4 h-4"></i>
            </a>
        </div>

        <p class="mt-6 font-mono text-[11px] uppercase tracking-widest text-slate-400 flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
            <span>6 Thematic Tracks</span><span class="text-gold-accent">·</span>
            <span>4 Session Formats</span><span class="text-gold-accent">·</span>
            <span>27 April 2027 · Nairobi</span>
        </p>
    </div>
</section>

<!-- =========================================================================
     THEMATIC TRACKS
     ========================================================================= -->
<section class="relative py-14 sm:py-16 bg-white border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">
        <div class="text-center max-w-2xl mx-auto mb-8">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold mb-2">Thematic Tracks</span>
            <h2 class="font-display font-black text-obsidian text-2xl sm:text-3xl uppercase leading-tight">Where will your nominee contribute?</h2>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 max-w-4xl mx-auto">
            <?php $i = 1; foreach ($tracks as $label => $title): ?>
                <button type="button" class="track-chip text-left p-4 rounded-2xl bg-slate-50 border border-slate-200 hover:border-gold-accent/60 hover:bg-white transition-all" data-track="<?= $esc($label) ?>">
                    <span class="font-mono text-[10px] font-bold text-emerald-700 block mb-1"><?= sprintf('%02d', $i++) ?> // <?= $esc($label) ?></span>
                    <span class="text-xs sm:text-sm font-display font-semibold text-obsidian leading-snug block"><?= $esc($title) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =========================================================================
     NOMINATION FORM
     ========================================================================= -->
<section id="nominate" class="relative py-16 sm:py-20 bg-white border-t border-slate-100 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">

        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold mb-2">Nomination Form</span>
            <p class="text-slate-600 text-sm sm:text-base leading-relaxed">Please complete this form with accurate information. All nominations will be reviewed by the TAEF organizing team.</p>
        </div>

        <div id="draft-restored-banner" class="hidden max-w-2xl mx-auto mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="status">
                <p class="text-sm text-emerald-900 flex items-center gap-2"><i data-lucide="history" class="w-4 h-4 text-emerald-700 shrink-0"></i><span><strong>We restored your unfinished nomination.</strong> <span id="draft-saved-at" class="text-emerald-700"></span></span></p>
                <button type="button" id="clear-draft-btn" class="shrink-0 px-3.5 py-2 rounded-full bg-white border border-emerald-300 text-emerald-800 text-[11px] font-bold uppercase tracking-wider hover:bg-emerald-100 transition-all">Start fresh</button>
            </div>

        <form id="speaker-nomination-form" action="<?= url('/api/speaker-nominations') ?>" method="POST" class="max-w-2xl mx-auto space-y-8" novalidate>
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <input type="hidden" name="form_started_at" value="<?= (int) $formStartedAt ?>">
            <div class="absolute -left-[9999px] top-auto w-px h-px overflow-hidden" aria-hidden="true">
                <label>Company website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
            </div>

            <!-- 1 Nominator -->
            <fieldset class="space-y-5">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">01 · Nominator Details</legend>
                <p class="text-xs text-slate-500 -mt-3">Information about the person submitting the nomination.</p>
                <div>
                    <label for="nominator-name" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Full Name <span class="text-emerald-700">*</span></label>
                    <input type="text" id="nominator-name" name="nominator_name" required maxlength="150" autocomplete="name" value="<?= $esc($savedState['nominator_name'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="Your full name">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nominator-org" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Organization <span class="text-emerald-700">*</span></label>
                        <input type="text" id="nominator-org" name="nominator_org" required maxlength="180" autocomplete="organization" value="<?= $esc($savedState['nominator_org'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="Company/Organization">
                    </div>
                    <div>
                        <label for="nominator-title" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Professional Title <span class="text-emerald-700">*</span></label>
                        <input type="text" id="nominator-title" name="nominator_title" required maxlength="150" placeholder="e.g. Partnerships Director" value="<?= $esc($savedState['nominator_title'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nominator-email" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Email Address <span class="text-emerald-700">*</span></label>
                        <input type="email" id="nominator-email" name="nominator_email" required maxlength="254" autocomplete="email" value="<?= $esc($savedState['nominator_email'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="you@company.com">
                    </div>
                    <div>
                        <label for="nominator-phone" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Phone Number <span class="text-slate-500 normal-case">(include country code)</span> <span class="text-emerald-700">*</span></label>
                        <input type="tel" id="nominator-phone" name="nominator_phone" required maxlength="50" autocomplete="tel" placeholder="+254 …" value="<?= $esc($savedState['nominator_phone'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                    </div>
                </div>
            </fieldset>

            <!-- 2 Nominee -->
            <fieldset class="space-y-5 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">02 · Nominee Details</legend>
                <p class="text-xs text-slate-500 -mt-3">Information about the proposed speaker. <button type="button" id="copy-nominator-org-btn" class="ml-1 inline-flex items-center gap-1 text-emerald-700 font-semibold hover:underline"><i data-lucide="copy" class="w-3 h-3"></i>Same organisation as mine</button></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nominee-name" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Full Name <span class="text-emerald-700">*</span></label>
                        <input type="text" id="nominee-name" name="nominee_name" required maxlength="150" value="<?= $esc($savedState['nominee_name'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="Speaker's name">
                    </div>
                    <div>
                        <label for="nominee-title" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Professional Title <span class="text-emerald-700">*</span></label>
                        <input type="text" id="nominee-title" name="nominee_title" required maxlength="150" placeholder="e.g. Chief Executive Officer" value="<?= $esc($savedState['nominee_title'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nominee-org" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Organization <span class="text-emerald-700">*</span></label>
                        <input type="text" id="nominee-org" name="nominee_org" required maxlength="180" value="<?= $esc($savedState['nominee_org'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="Company/Organization">
                    </div>
                    <div>
                        <label for="nominee-country" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Country <span class="text-emerald-700">*</span></label>
                        <select id="nominee-country" name="nominee_country" required class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                            <option value="">Select country…</option>
                            <?php foreach ($countries as $country): ?>
                                <option value="<?= $esc($country) ?>" <?= ($savedState['nominee_country'] ?? '') === $country ? 'selected' : '' ?>><?= $esc($country) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="nominee-email" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Email Address <span class="text-emerald-700">*</span></label>
                    <input type="email" id="nominee-email" name="nominee_email" required maxlength="254" value="<?= $esc($savedState['nominee_email'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all" placeholder="speaker@example.com">
                </div>
            </fieldset>

            <!-- 3 Biography -->
            <fieldset class="space-y-3 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">03 · Nominee Biography</legend>
                <div>
                    <label for="nominee-bio" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee Biography <span class="text-slate-500 normal-case">(maximum 150 words)</span> <span class="text-emerald-700">*</span></label>
                    <textarea id="nominee-bio" name="bio" required rows="5" placeholder="Academic, operational, entrepreneurial and professional background…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"><?= $esc($savedState['bio'] ?? '') ?></textarea>
                    <p class="text-[11px] font-mono text-slate-500 mt-1.5"><span id="bio-count">0</span> / 150 words</p>
                </div>
            </fieldset>

            <!-- 4 Track + 5 Format -->
            <fieldset class="space-y-5 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">04 · Track &amp; Session Format</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nominee-track" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Most Relevant Thematic Track <span class="text-emerald-700">*</span></label>
                        <select id="nominee-track" name="track" required class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                            <option value="">Select a track…</option>
                            <?php foreach ($tracks as $label => $title): ?>
                                <option value="<?= $esc($label) ?>" <?= ($savedState['track'] ?? '') === $label ? 'selected' : '' ?>><?= $esc($label) ?> — <?= $esc($title) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="nominee-format" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Preferred Speaking Format <span class="text-emerald-700">*</span></label>
                        <select id="nominee-format" name="session_format" required class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                            <option value="">Select a format…</option>
                            <?php foreach ($formats as $format): ?>
                                <option value="<?= $esc($format) ?>" <?= ($savedState['session_format'] ?? '') === $format ? 'selected' : '' ?>><?= $esc($format) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </fieldset>

            <!-- 6 Topic & Contribution -->
            <fieldset class="space-y-5 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">05 · Proposed Topic &amp; Contribution</legend>
                <div>
                    <label for="nominee-topic" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Proposed Topic <span class="text-emerald-700">*</span></label>
                    <input type="text" id="nominee-topic" name="topic" required maxlength="255" placeholder="e.g. Financing Africa's Energy Transition" value="<?= $esc($savedState['topic'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                </div>
                <div>
                    <label for="nominee-contribution" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Proposed Contribution <span class="text-emerald-700">*</span></label>
                    <textarea id="nominee-contribution" name="contribution" required rows="5" placeholder="The unique value, expertise, insights or perspectives the speaker would bring to TAEF 2027…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"><?= $esc($savedState['contribution'] ?? '') ?></textarea>
                    <p class="text-[11px] font-mono text-slate-500 mt-1.5"><span id="contribution-count">0</span> characters · minimum 100</p>
                </div>
            </fieldset>

            <!-- 7 Experience & Links -->
            <fieldset class="space-y-5 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">06 · Speaking Experience &amp; Professional Links</legend>
                <div>
                    <label for="nominee-linkedin" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">LinkedIn Profile URL <span class="text-slate-500 normal-case">(optional)</span></label>
                    <input type="url" id="nominee-linkedin" name="linkedin_url" maxlength="255" placeholder="https://www.linkedin.com/in/…" value="<?= $esc($savedState['linkedin_url'] ?? '') ?>" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                </div>
                <div>
                    <label for="nominee-speaking" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Speaking Engagements / Video Links <span class="text-slate-500 normal-case">(optional)</span></label>
                    <textarea id="nominee-speaking" name="speaking_links" rows="3" placeholder="Links to previous speaking engagements, interviews or presentations…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"><?= $esc($savedState['speaking_links'] ?? '') ?></textarea>
                </div>
                <div>
                    <label for="nominee-publications" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Recent Publications / Relevant Work <span class="text-slate-500 normal-case">(optional)</span></label>
                    <textarea id="nominee-publications" name="publications" rows="3" placeholder="Relevant publications, research, articles or other professional work…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"><?= $esc($savedState['publications'] ?? '') ?></textarea>
                </div>
            </fieldset>

            <!-- 8 Diversity -->
            <fieldset class="space-y-5 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">07 · Diversity &amp; Representation</legend>
                <div>
                    <label for="nominee-diversity" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">How does this nominee contribute to TAEF's diversity goals? <span class="text-emerald-700">*</span></label>
                    <textarea id="nominee-diversity" name="diversity_text" required rows="4" placeholder="Gender balance, regional representation, diversity of expertise or underrepresented perspectives…" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian placeholder-slate-400 text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all resize-y"><?= $esc($savedState['diversity_text'] ?? '') ?></textarea>
                    <p class="text-[11px] font-mono text-slate-500 mt-1.5"><span id="diversity-count">0</span> characters · minimum 50</p>
                </div>
                <div>
                    <label for="nominee-gender" class="block text-xs font-mono uppercase tracking-wider text-slate-600 mb-1.5">Nominee's Gender <span class="text-slate-500 normal-case">(if known and voluntarily disclosed)</span></label>
                    <select id="nominee-gender" name="nominee_gender" class="w-full px-4 py-3.5 rounded-xl bg-white border border-slate-200 text-obsidian text-sm focus:outline-none focus:border-gold-accent focus:ring-2 focus:ring-gold-accent/20 transition-all">
                        <?php foreach ($genders as $gender): ?>
                            <option value="<?= $esc($gender) ?>" <?= (($savedState['nominee_gender'] ?? 'Not known') === $gender) ? 'selected' : '' ?>><?= $esc($gender) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </fieldset>

            <!-- 9 Declaration -->
            <fieldset class="space-y-4 border-t border-slate-200 pt-8">
                <legend class="font-mono text-[11px] uppercase tracking-widest text-gold-accent font-bold pb-1 block">08 · Nomination Declaration</legend>
                <label class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed cursor-pointer">
                    <input type="checkbox" id="confirm-accuracy" name="confirm_accuracy" value="1" required class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                    <span>I confirm that the information provided is accurate to the best of my knowledge. <span class="text-emerald-700">*</span></span>
                </label>
                <label class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed cursor-pointer">
                    <input type="checkbox" id="confirm-no-guarantee" name="confirm_no_guarantee" value="1" required class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                    <span>I understand that this nomination does not guarantee selection as a TAEF 2027 speaker. <span class="text-emerald-700">*</span></span>
                </label>
                <label class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed cursor-pointer">
                    <input type="checkbox" id="confirm-informed" name="confirm_nominee_informed" value="1" required class="mt-0.5 w-4 h-4 accent-emerald-600 shrink-0">
                    <span>I confirm that the nominee has been informed of this nomination. <span class="text-emerald-700">*</span></span>
                </label>
                <p class="text-[11px] text-slate-500 leading-relaxed">Your contact details are used only to administer this nomination and respond to the organizing team&rsquo;s review. Nominee details are not published without consent.</p>
            </fieldset>

            <div id="speaker-nomination-feedback" class="hidden p-4 rounded-xl text-sm" role="alert" aria-live="polite">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="flex items-start gap-2"><i data-lucide="alert-circle" class="w-4 h-4 mt-0.5 shrink-0"></i><span id="speaker-nomination-feedback-text"></span></p>
                    <button type="button" id="speaker-nomination-retry-btn" class="shrink-0 px-4 py-2 rounded-full bg-white/80 border border-current text-[11px] font-bold uppercase tracking-wider hover:bg-white transition-all">Try again</button>
                </div>
                <p class="mt-2 text-[11px] opacity-75">Your answers are saved on this device — nothing was lost.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2">
                <span class="text-[11px] font-mono text-slate-500 flex flex-wrap items-center gap-1.5"><i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-700"></i> Protected submission · reviewed by the organizing team <span id="draft-status" class="hidden ml-2 inline-flex items-center gap-1 text-emerald-700"><i data-lucide="check" class="w-3 h-3"></i><span id="draft-status-text">Draft saved</span></span></span>
                <button type="submit" id="speaker-nomination-submit-btn" class="w-full sm:w-auto px-8 py-4 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian font-mono font-bold text-xs uppercase tracking-widest transition-all duration-200 inline-flex items-center justify-center gap-2">
                    <span>Submit Nomination</span><i data-lucide="send" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </form>

        <div id="speaker-nomination-success" class="hidden max-w-xl mx-auto text-center py-10 space-y-5">
            <span id="speaker-nomination-success-icon" class="mx-auto w-14 h-14 rounded-full bg-emerald-800 text-lime-kinetic flex items-center justify-center"><i data-lucide="check" class="w-6 h-6"></i></span>
            <div id="speaker-nomination-sending" class="space-y-3 max-w-sm mx-auto" aria-hidden="true">
                <div class="skeleton h-5 w-2/3 mx-auto rounded-full"></div>
                <div class="skeleton h-3.5 w-full rounded-full"></div>
                <div class="skeleton h-3.5 w-5/6 mx-auto rounded-full"></div>
                <div class="skeleton h-9 w-44 mx-auto rounded-full"></div>
            </div>
            <h3 id="speaker-nomination-success-title" class="font-display font-bold text-obsidian text-2xl hidden">Nomination received</h3>
            <p id="speaker-nomination-success-text" class="text-slate-600 text-sm leading-relaxed hidden">Thank you for submitting your nomination to TAEF 2027. We appreciate your contribution and will be in touch where necessary. Please keep your reference:</p>
            <p id="speaker-nomination-reference" class="font-mono font-bold text-gold-accent text-lg tracking-widest"></p>
            <button type="button" id="nominate-another-btn" class="mt-2 px-6 py-3 rounded-full bg-slate-100 border border-slate-200 hover:bg-slate-200 text-obsidian font-mono text-xs uppercase tracking-wider transition-all">Nominate another speaker</button>
        </div>
    </div>
</section>

<script src="<?= url('/assets/js/speaker-nominations.js') ?>"></script>
