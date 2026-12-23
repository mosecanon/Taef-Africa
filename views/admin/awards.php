<?php
/**
 * Admin Console — The African Executive Feature Awards 2027 Desk
 */
include __DIR__ . '/layout/header.php';
$esc = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="space-y-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-emerald-950">
        <div>
            <h1 class="text-2xl md:text-3xl font-display font-black text-white">The African Executive Feature Awards 2027</h1>
            <p class="text-xs text-slate-400 mt-1">Verify nominations, publish the shortlist, record winners and export the audit trail.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= url('/admin/awards/export/nominations.csv') ?>" class="px-4 py-2.5 rounded-full bg-emerald-950 border border-emerald-500/30 text-lime-300 hover:bg-emerald-900 text-xs font-mono font-semibold inline-flex items-center gap-2 transition-all">
                <i data-lucide="download" class="w-3.5 h-3.5"></i><span>Nominations CSV</span>
            </a>
            <a href="<?= url('/admin/awards/export/votes.csv') ?>" class="px-4 py-2.5 rounded-full bg-emerald-950 border border-emerald-500/30 text-lime-300 hover:bg-emerald-900 text-xs font-mono font-semibold inline-flex items-center gap-2 transition-all">
                <i data-lucide="download" class="w-3.5 h-3.5"></i><span>Votes CSV</span>
            </a>
            <a href="<?= url('/awards') ?>" target="_blank" class="px-4 py-2.5 rounded-full bg-lime-accent text-black text-xs font-mono font-bold uppercase tracking-wider inline-flex items-center gap-2 hover:bg-lime-300 transition-all">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i><span>View Public Page</span>
            </a>
        </div>
    </div>

    <?php if (!empty($flashMsg)): ?>
        <div class="p-4 rounded-xl bg-emerald-950/70 border border-lime-accent/40 text-lime-300 text-xs font-mono" role="status"><?= $esc($flashMsg) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <?php
        $kpis = [
            ['label' => 'Pending Verification', 'value' => $pendingCount ?? 0, 'icon' => 'hourglass'],
            ['label' => 'Total Nominations', 'value' => $stats['nominations'] ?? 0, 'icon' => 'send'],
            ['label' => 'Leaders Shortlisted', 'value' => $stats['candidates'] ?? 0, 'icon' => 'trophy'],
            ['label' => 'Public Votes Cast', 'value' => $stats['votes'] ?? 0, 'icon' => 'heart'],
        ];
        foreach ($kpis as $kpi):
        ?>
            <div class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-2">
                <div class="flex items-center justify-between text-xs font-mono text-slate-400">
                    <span><?= $esc($kpi['label']) ?></span><i data-lucide="<?= $esc($kpi['icon']) ?>" class="w-4 h-4 text-lime-400"></i>
                </div>
                <div class="text-3xl font-display font-extrabold text-white"><?= $esc(number_format((int) $kpi['value'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <form method="GET" action="<?= url('/admin/awards') ?>" class="p-5 rounded-2xl bg-black/50 border border-emerald-950 grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs font-mono">
        <div class="md:col-span-5">
            <label for="award-q" class="block text-slate-400 uppercase tracking-wider mb-1.5">Search</label>
            <input type="text" id="award-q" name="q" value="<?= $esc($query ?? '') ?>" placeholder="Nominee, organisation, nominator, reference…" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent">
        </div>
        <div class="md:col-span-3">
            <label for="award-status" class="block text-slate-400 uppercase tracking-wider mb-1.5">Status</label>
            <select id="award-status" name="status" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white focus:outline-none focus:border-lime-accent">
                <?php foreach (['Pending', 'Shortlisted', 'Rejected', 'All'] as $option): ?>
                    <option value="<?= $esc($option) ?>" <?= (($status ?? 'Pending') === $option) ? 'selected' : '' ?>><?= $esc($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-3">
            <label for="award-category" class="block text-slate-400 uppercase tracking-wider mb-1.5">Category</label>
            <select id="award-category" name="category" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white focus:outline-none focus:border-lime-accent">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $esc($cat['slug']) ?>" <?= (($categorySlug ?? '') === $cat['slug']) ? 'selected' : '' ?>><?= $esc($cat['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-1">
            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-lime-accent text-black font-bold uppercase tracking-wider hover:bg-lime-300 transition-all">Filter</button>
        </div>
    </form>

    <!-- Nominations queue -->
    <section class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-4">
        <div class="flex items-center justify-between border-b border-emerald-950 pb-3">
            <h2 class="text-sm font-mono font-bold text-white uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="inbox" class="w-4 h-4 text-lime-400"></i><span>Nominations Queue</span>
            </h2>
            <span class="text-[11px] font-mono text-slate-500"><?= count($nominations) ?> shown</span>
        </div>

        <?php if (empty($nominations)): ?>
            <p class="py-8 text-center text-slate-500 text-xs font-mono">No nominations match this filter.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono min-w-[900px]">
                    <thead>
                        <tr class="text-slate-500 border-b border-emerald-950/80 text-[11px]">
                            <th class="pb-2.5 pr-3">Reference</th>
                            <th class="pb-2.5 pr-3">Nominee</th>
                            <th class="pb-2.5 pr-3">Category</th>
                            <th class="pb-2.5 pr-3">Case</th>
                            <th class="pb-2.5 pr-3">Nominator</th>
                            <th class="pb-2.5 pr-3">Status</th>
                            <th class="pb-2.5">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-950/60 align-top">
                        <?php foreach ($nominations as $n): ?>
                            <tr class="hover:bg-emerald-950/30 transition-colors">
                                <td class="py-3 pr-3 font-bold text-lime-300 whitespace-nowrap"><?= $esc($n['public_ref']) ?><span class="block text-[10px] text-slate-500 font-normal"><?= $esc($n['created_at']) ?></span></td>
                                <td class="py-3 pr-3 text-white font-medium min-w-[180px]">
                                    <?= $esc($n['nominee_name']) ?>
                                    <span class="block text-[10px] text-slate-400"><?= $esc($n['nominee_title']) ?> &middot; <?= $esc($n['nominee_org']) ?></span>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominee_country']) ?><?= !empty($n['nominee_email']) ? ' &middot; ' . $esc($n['nominee_email']) : '' ?></span>
                                    <?php if (!empty($n['nominee_link'])): ?><a href="<?= $esc($n['nominee_link']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="block text-[10px] text-lime-400 hover:underline truncate max-w-[220px]"><?= $esc($n['nominee_link']) ?></a><?php endif; ?>
                                </td>
                                <td class="py-3 pr-3 text-slate-300 min-w-[140px]"><?= $esc($n['category_title']) ?></td>
                                <td class="py-3 pr-3 min-w-[220px] max-w-[320px]">
                                    <details>
                                        <summary class="cursor-pointer text-lime-300 hover:underline list-none">View nomination case</summary>
                                        <p class="mt-2 text-[11px] text-slate-300 leading-relaxed normal-case font-sans"><?= $esc($n['reason']) ?></p>
                                    </details>
                                </td>
                                <td class="py-3 pr-3 text-slate-300 min-w-[170px]">
                                    <?= $esc($n['nominator_name']) ?>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominator_email']) ?></span>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['relationship']) ?><?= !empty($n['nominator_org']) ? ' &middot; ' . $esc($n['nominator_org']) : '' ?></span>
                                </td>
                                <td class="py-3 pr-3 whitespace-nowrap">
                                    <?php
                                    $badge = $n['status'] === 'Shortlisted'
                                        ? 'bg-emerald-950 text-lime-300 border border-lime-accent/30'
                                        : ($n['status'] === 'Rejected' ? 'bg-red-950/60 text-red-300 border border-red-500/30' : 'bg-yellow-950/60 text-yellow-200 border border-yellow-500/30');
                                    ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] <?= $badge ?>"><?= $esc($n['status']) ?></span>
                                </td>
                                <td class="py-3">
                                    <?php if ($n['status'] === 'Pending'): ?>
                                        <div class="flex flex-col gap-2">
                                            <form method="POST" action="<?= url('/admin/awards/nominations/shortlist') ?>" onsubmit="return confirm('Shortlist this nominee? Corroborating nominations will be merged and the candidate published to voting.');">
                                                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                                <input type="hidden" name="nomination_id" value="<?= (int) $n['id'] ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-full bg-lime-accent text-black font-bold text-[10px] uppercase tracking-wider hover:bg-lime-300 transition-all">Shortlist</button>
                                            </form>
                                            <form method="POST" action="<?= url('/admin/awards/nominations/reject') ?>" class="flex items-center gap-1.5" onsubmit="return confirm('Reject this nomination? This cannot be undone from here.');">
                                                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                                <input type="hidden" name="nomination_id" value="<?= (int) $n['id'] ?>">
                                                <input type="text" name="admin_note" maxlength="500" placeholder="Reason (optional)" class="w-28 px-2.5 py-1.5 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-red-400" aria-label="Rejection reason">
                                                <button type="submit" class="px-3 py-1.5 rounded-full bg-red-950 border border-red-500/40 text-red-200 font-bold text-[10px] uppercase tracking-wider hover:bg-red-900 transition-all">Reject</button>
                                            </form>
                                        </div>
                                    <?php elseif ($n['status'] === 'Shortlisted'): ?>
                                        <span class="text-[10px] text-slate-500">On public shortlist</span>
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-500">Closed</span>
                                    <?php endif; ?>
                                    <?php [$replySubject, $replyBody] = \App\NominatorMailer::awardThankYou($n, (string) ($n['category_title'] ?? '')); ?>
                                    <div class="flex flex-col gap-1.5 mt-1">
                                        <button type="button" class="reply-open-btn px-3 py-1.5 rounded-full bg-white/[0.06] border border-lime-accent/40 text-lime-300 font-bold text-[10px] uppercase tracking-wider hover:bg-lime-accent/15 transition-all inline-flex items-center gap-1.5 whitespace-nowrap"
                                            data-action="<?= url('/admin/awards/nominations/reply') ?>"
                                            data-nomination-id="<?= (int) $n['id'] ?>"
                                            data-to-name="<?= $esc($n['nominator_name']) ?>"
                                            data-to-email="<?= $esc($n['nominator_email']) ?>"
                                            data-subject="<?= $esc($replySubject) ?>"
                                            data-body="<?= $esc($replyBody) ?>">
                                            <i data-lucide="mail" class="w-3 h-3"></i><span>Reply · Thank nominator</span>
                                        </button>
                                        <?php if (!empty($n['last_msg_status'])): ?>
                                            <span class="inline-flex items-center gap-1 text-[10px] <?= $n['last_msg_status'] === 'sent' ? 'text-lime-300' : 'text-amber-200' ?>"><i data-lucide="check-circle-2" class="w-3 h-3"></i><?= $n['last_msg_status'] === 'sent' ? 'Thank-you sent' : 'Thank-you logged' ?><?= !empty($n['last_msg_at']) ? ' · ' . $esc($n['last_msg_at']) : '' ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Shortlisted candidates -->
    <section class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-4">
        <div class="flex items-center justify-between border-b border-emerald-950 pb-3">
            <h2 class="text-sm font-mono font-bold text-white uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="trophy" class="w-4 h-4 text-yellow-400"></i><span>Shortlisted Candidates &amp; Live Vote</span>
            </h2>
            <span class="text-[11px] font-mono text-slate-500"><?= count($candidates) ?> candidates</span>
        </div>

        <?php if (empty($candidates)): ?>
            <p class="py-8 text-center text-slate-500 text-xs font-mono">No candidates shortlisted yet. Shortlist a verified nomination above.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono min-w-[820px]">
                    <thead>
                        <tr class="text-slate-500 border-b border-emerald-950/80 text-[11px]">
                            <th class="pb-2.5 pr-3">Candidate</th>
                            <th class="pb-2.5 pr-3">Category</th>
                            <th class="pb-2.5 pr-3">Nominations</th>
                            <th class="pb-2.5 pr-3">Public Votes</th>
                            <th class="pb-2.5">Results Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-950/60 align-top">
                        <?php foreach ($candidates as $cand): ?>
                            <tr class="hover:bg-emerald-950/30 transition-colors">
                                <td class="py-3 pr-3 text-white font-medium min-w-[200px]">
                                    <?= $esc($cand['full_name']) ?>
                                    <span class="block text-[10px] text-slate-400"><?= $esc($cand['designation']) ?> &middot; <?= $esc($cand['organisation']) ?> &middot; <?= $esc($cand['country']) ?></span>
                                    <?php if (!empty($cand['is_winner'])): ?><span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/40 text-yellow-300 text-[10px] font-bold uppercase">Winner</span><?php endif; ?>
                                </td>
                                <td class="py-3 pr-3 text-slate-300"><?= $esc($cand['category_title']) ?></td>
                                <td class="py-3 pr-3 text-slate-300"><?= (int) $cand['nominations_count'] ?></td>
                                <td class="py-3 pr-3">
                                    <span class="font-bold text-white"><?= number_format((int) $cand['votes_count']) ?></span>
                                    <span class="block w-28 h-1.5 rounded-full bg-white/[0.07] mt-1.5 overflow-hidden"><span class="block h-full bg-lime-accent" style="width: <?= (float) $cand['vote_percent'] ?>%"></span></span>
                                </td>
                                <td class="py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <?php if (empty($cand['is_winner'])): ?>
                                            <form method="POST" action="<?= url('/admin/awards/candidates/winner') ?>" onsubmit="return confirm('Record this candidate as the winner in their category?');">
                                                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                                <input type="hidden" name="candidate_id" value="<?= (int) $cand['id'] ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-full bg-yellow-400/15 border border-yellow-400/40 text-yellow-200 font-bold text-[10px] uppercase tracking-wider hover:bg-yellow-400/25 transition-all">Mark Winner</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="<?= url('/admin/awards/candidates/status') ?>" onsubmit="return confirm('Withdraw this candidate from the public shortlist? Votes remain in the audit record.');">
                                            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                            <input type="hidden" name="candidate_id" value="<?= (int) $cand['id'] ?>">
                                            <input type="hidden" name="status" value="Withdrawn">
                                            <button type="submit" class="px-3 py-1.5 rounded-full bg-red-950 border border-red-500/40 text-red-200 font-bold text-[10px] uppercase tracking-wider hover:bg-red-900 transition-all">Withdraw</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p class="text-[11px] font-mono text-slate-500 leading-relaxed">Withdrawn candidates are hidden from the public page immediately. All admin actions are written to the awards audit log.</p>
    </section>
</div>

<dialog id="reply-dialog" class="reply-dialog" aria-labelledby="reply-dialog-title">
    <form id="reply-form" method="POST" action="<?= url('/admin/awards/nominations/reply') ?>" class="p-6 sm:p-8 space-y-4">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <input type="hidden" name="nomination_id" id="reply-nomination-id" value="">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 id="reply-dialog-title" class="font-display font-bold text-white text-lg flex items-center gap-2"><i data-lucide="send" class="w-5 h-5 text-lime-300"></i>Reply to nominator</h3>
                <p id="reply-to-label" class="text-xs font-mono text-slate-400 mt-1"></p>
            </div>
            <button type="button" id="reply-close-btn" class="p-2 rounded-full hover:bg-white/10 text-slate-300" aria-label="Close"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <p class="text-[11px] font-mono text-slate-400 leading-relaxed">An automated thank-you was already sent when this nomination arrived. Use this to send a personal follow-up — every reply is logged against the nomination.</p>
        <div>
            <label for="reply-subject" class="block text-[11px] font-mono uppercase tracking-wider text-slate-400 mb-1.5">Subject</label>
            <input type="text" id="reply-subject" name="subject" maxlength="255" class="w-full px-4 py-2.5 rounded-xl border border-white/10 text-white text-sm focus:outline-none">
        </div>
        <div>
            <label for="reply-body" class="block text-[11px] font-mono uppercase tracking-wider text-slate-400 mb-1.5">Message</label>
            <textarea id="reply-body" name="body" rows="9" maxlength="3000" class="w-full px-4 py-3 rounded-xl border border-white/10 text-white text-sm leading-relaxed focus:outline-none"></textarea>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
            <a id="reply-mailto-link" href="#" class="text-[11px] font-mono text-lime-300 hover:underline inline-flex items-center gap-1.5"><i data-lucide="external-link" class="w-3 h-3"></i><span>Open in my mail app instead</span></a>
            <button type="submit" class="px-6 py-3 rounded-full bg-lime-accent text-black text-[11px] font-mono font-bold uppercase tracking-wider hover:bg-lime-300 transition-all inline-flex items-center justify-center gap-2"><i data-lucide="send" class="w-3.5 h-3.5"></i><span>Send reply</span></button>
        </div>
    </form>
</dialog>

<script>
document.querySelectorAll('.reply-open-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var dialog = document.getElementById('reply-dialog');
        if (!dialog) return;
        var form = document.getElementById('reply-form');
        var subject = document.getElementById('reply-subject');
        var body = document.getElementById('reply-body');
        var mailto = document.getElementById('reply-mailto-link');
        form.action = btn.dataset.action || form.action;
        document.getElementById('reply-nomination-id').value = btn.dataset.nominationId || '';
        document.getElementById('reply-to-label').textContent = 'To: ' + (btn.dataset.toName || '') + ' <' + (btn.dataset.toEmail || '') + '>';
        subject.value = btn.dataset.subject || '';
        body.value = btn.dataset.body || '';
        function syncMailto() {
            mailto.href = 'mailto:' + (btn.dataset.toEmail || '') + '?subject=' + encodeURIComponent(subject.value) + '&body=' + encodeURIComponent(body.value);
        }
        subject.oninput = syncMailto;
        body.oninput = syncMailto;
        syncMailto();
        if (typeof dialog.showModal === 'function') { dialog.showModal(); } else { dialog.setAttribute('open', ''); }
        refreshIconsSafe();
    });
});
var replyClose = document.getElementById('reply-close-btn');
if (replyClose) replyClose.addEventListener('click', function () { document.getElementById('reply-dialog').close(); });
var replyDialogEl = document.getElementById('reply-dialog');
if (replyDialogEl) replyDialogEl.addEventListener('click', function (e) { if (e.target === replyDialogEl) replyDialogEl.close(); });
function refreshIconsSafe() { if (typeof lucide !== 'undefined') lucide.createIcons(); }
refreshIconsSafe();
</script>

<?php include __DIR__ . '/layout/footer.php'; ?>
