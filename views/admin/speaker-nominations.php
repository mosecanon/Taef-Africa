<?php
/**
 * Admin Console — Speaker Nominations Desk
 */
include __DIR__ . '/layout/header.php';
$esc = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = static function (string $s): string {
    return match ($s) {
        'Pending' => 'bg-yellow-950/60 text-yellow-200 border border-yellow-500/30',
        'Under Review' => 'bg-sky-950/60 text-sky-200 border border-sky-500/30',
        'Shortlisted' => 'bg-emerald-950 text-lime-300 border border-lime-accent/30',
        'Invited' => 'bg-lime-accent/20 text-lime-300 border border-lime-accent/50',
        default => 'bg-red-950/60 text-red-300 border border-red-500/30',
    };
};
$nextActions = [
    'Pending' => [['label' => 'Start Review', 'status' => 'Under Review'], ['label' => 'Shortlist', 'status' => 'Shortlisted']],
    'Under Review' => [['label' => 'Shortlist', 'status' => 'Shortlisted']],
    'Shortlisted' => [['label' => 'Mark Invited', 'status' => 'Invited']],
];
?>

<div class="space-y-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-emerald-950">
        <div>
            <h1 class="text-2xl md:text-3xl font-display font-black text-white">Speaker Nominations</h1>
            <p class="text-xs text-slate-400 mt-1">Nominations from partners, sponsors &amp; ambassadors for the TAEF 2027 stage.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= url('/admin/speaker-nominations/export.csv') ?>" class="px-4 py-2.5 rounded-full bg-emerald-950 border border-emerald-500/30 text-lime-300 hover:bg-emerald-900 text-xs font-mono font-semibold inline-flex items-center gap-2 transition-all">
                <i data-lucide="download" class="w-3.5 h-3.5"></i><span>Export CSV</span>
            </a>
            <a href="<?= url('/speaker-nominations') ?>" target="_blank" class="px-4 py-2.5 rounded-full bg-lime-accent text-black text-xs font-mono font-bold uppercase tracking-wider inline-flex items-center gap-2 hover:bg-lime-300 transition-all">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i><span>Public Form</span>
            </a>
        </div>
    </div>

    <?php if (!empty($flashMsg)): ?>
        <div class="p-4 rounded-xl bg-emerald-950/70 border border-lime-accent/40 text-lime-300 text-xs font-mono" role="status"><?= $esc($flashMsg) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-2">
            <div class="flex items-center justify-between text-xs font-mono text-slate-400"><span>Awaiting Review</span><i data-lucide="hourglass" class="w-4 h-4 text-yellow-300"></i></div>
            <div class="text-3xl font-display font-extrabold text-white"><?= $esc(number_format((int) ($pending ?? 0))) ?></div>
        </div>
        <div class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-2">
            <div class="flex items-center justify-between text-xs font-mono text-slate-400"><span>Showing</span><i data-lucide="mic" class="w-4 h-4 text-lime-400"></i></div>
            <div class="text-3xl font-display font-extrabold text-white"><?= $esc(number_format(count($nominations))) ?></div>
        </div>
        <div class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-2">
            <div class="flex items-center justify-between text-xs font-mono text-slate-400"><span>Thematic Tracks</span><i data-lucide="compass" class="w-4 h-4 text-sky-300"></i></div>
            <div class="text-3xl font-display font-extrabold text-white"><?= $esc(count($tracks)) ?></div>
        </div>
    </div>

    <form method="GET" action="<?= url('/admin/speaker-nominations') ?>" class="p-5 rounded-2xl bg-black/50 border border-emerald-950 grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs font-mono">
        <div class="md:col-span-5">
            <label for="spk-q" class="block text-slate-400 uppercase tracking-wider mb-1.5">Search</label>
            <input type="text" id="spk-q" name="q" value="<?= $esc($query ?? '') ?>" placeholder="Nominee, organisation, nominator, topic, reference…" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent">
        </div>
        <div class="md:col-span-3">
            <label for="spk-status" class="block text-slate-400 uppercase tracking-wider mb-1.5">Status</label>
            <select id="spk-status" name="status" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white focus:outline-none focus:border-lime-accent">
                <option value="All">All statuses</option>
                <?php foreach ($statuses as $option): ?>
                    <option value="<?= $esc($option) ?>" <?= (($status ?? 'Pending') === $option) ? 'selected' : '' ?>><?= $esc($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-3">
            <label for="spk-track" class="block text-slate-400 uppercase tracking-wider mb-1.5">Track</label>
            <select id="spk-track" name="track" class="w-full px-4 py-2.5 rounded-lg bg-black/60 border border-white/10 text-white focus:outline-none focus:border-lime-accent">
                <option value="">All tracks</option>
                <?php foreach ($tracks as $track): ?>
                    <option value="<?= $esc($track) ?>" <?= (($trackFilter ?? '') === $track) ? 'selected' : '' ?>><?= $esc($track) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-1">
            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-lime-accent text-black font-bold uppercase tracking-wider hover:bg-lime-300 transition-all">Filter</button>
        </div>
    </form>

    <section class="glass-panel p-6 rounded-2xl border border-emerald-500/20 space-y-4">
        <div class="flex items-center justify-between border-b border-emerald-950 pb-3">
            <h2 class="text-sm font-mono font-bold text-white uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="user-plus" class="w-4 h-4 text-lime-400"></i><span>Nomination Queue</span>
            </h2>
            <span class="text-[11px] font-mono text-slate-500"><?= count($nominations) ?> shown</span>
        </div>

        <?php if (empty($nominations)): ?>
            <p class="py-8 text-center text-slate-500 text-xs font-mono">No speaker nominations match this filter.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono min-w-[980px]">
                    <thead>
                        <tr class="text-slate-500 border-b border-emerald-950/80 text-[11px]">
                            <th class="pb-2.5 pr-3">Reference</th>
                            <th class="pb-2.5 pr-3">Nominee</th>
                            <th class="pb-2.5 pr-3">Proposed</th>
                            <th class="pb-2.5 pr-3 min-w-[240px]">Case</th>
                            <th class="pb-2.5 pr-3">Nominator</th>
                            <th class="pb-2.5 pr-3">Status</th>
                            <th class="pb-2.5">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-950/60 align-top">
                        <?php foreach ($nominations as $n): ?>
                            <tr class="hover:bg-emerald-950/30 transition-colors">
                                <td class="py-3 pr-3 font-bold text-lime-300 whitespace-nowrap"><?= $esc($n['public_ref']) ?><span class="block text-[10px] text-slate-500 font-normal"><?= $esc($n['created_at']) ?></span></td>
                                <td class="py-3 pr-3 text-white font-medium min-w-[190px]">
                                    <?= $esc($n['nominee_name']) ?>
                                    <span class="block text-[10px] text-slate-400"><?= $esc($n['nominee_title']) ?> &middot; <?= $esc($n['nominee_org']) ?></span>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominee_country']) ?> &middot; <?= $esc($n['nominee_email']) ?></span>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominee_gender'] ?? 'Not known') ?></span>
                                </td>
                                <td class="py-3 pr-3 min-w-[170px]">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-950 text-lime-300 border border-lime-accent/30 text-[10px] font-bold"><?= $esc($n['track']) ?></span>
                                    <span class="block text-[10px] text-slate-400 mt-1.5"><?= $esc($n['session_format']) ?></span>
                                    <span class="block text-[11px] text-white font-semibold mt-0.5"><?= $esc($n['topic']) ?></span>
                                </td>
                                <td class="py-3 pr-3">
                                    <details>
                                        <summary class="cursor-pointer text-lime-300 hover:underline list-none whitespace-nowrap">View full nomination</summary>
                                        <div class="mt-2 space-y-2 text-[11px] leading-relaxed normal-case font-sans text-slate-300 max-w-[340px]">
                                            <p><strong class="text-white">Biography:</strong> <?= $esc($n['bio']) ?></p>
                                            <p><strong class="text-white">Contribution:</strong> <?= $esc($n['contribution']) ?></p>
                                            <p><strong class="text-white">Diversity:</strong> <?= $esc($n['diversity_text']) ?></p>
                                            <?php if (!empty($n['linkedin_url'])): ?><p><strong class="text-white">LinkedIn:</strong> <a href="<?= $esc($n['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="text-lime-400 hover:underline break-all"><?= $esc($n['linkedin_url']) ?></a></p><?php endif; ?>
                                            <?php if (!empty($n['speaking_links'])): ?><p><strong class="text-white">Speaking / video:</strong> <?= $esc($n['speaking_links']) ?></p><?php endif; ?>
                                            <?php if (!empty($n['publications'])): ?><p><strong class="text-white">Publications:</strong> <?= $esc($n['publications']) ?></p><?php endif; ?>
                                        </div>
                                    </details>
                                </td>
                                <td class="py-3 pr-3 text-slate-300 min-w-[170px]">
                                    <?= $esc($n['nominator_name']) ?>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominator_title']) ?> &middot; <?= $esc($n['nominator_org']) ?></span>
                                    <span class="block text-[10px] text-slate-500"><?= $esc($n['nominator_email']) ?> &middot; <?= $esc($n['nominator_phone']) ?></span>
                                </td>
                                <td class="py-3 pr-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] <?= $statusBadge($n['status']) ?>"><?= $esc($n['status']) ?></span>
                                    <?php if (!empty($n['admin_note'])): ?><span class="block text-[10px] text-slate-500 mt-1"><?= $esc($n['admin_note']) ?></span><?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <?php if (!empty($nextActions[$n['status']])): ?>
                                        <div class="flex flex-col gap-2">
                                            <?php foreach ($nextActions[$n['status']] as $action): ?>
                                                <form method="POST" action="<?= url('/admin/speaker-nominations/status') ?>">
                                                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                                    <input type="hidden" name="nomination_id" value="<?= (int) $n['id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $esc($action['status']) ?>">
                                                    <button type="submit" class="px-3 py-1.5 rounded-full bg-lime-accent text-black font-bold text-[10px] uppercase tracking-wider hover:bg-lime-300 transition-all whitespace-nowrap"><?= $esc($action['label']) ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                            <form method="POST" action="<?= url('/admin/speaker-nominations/status') ?>" class="flex items-center gap-1.5" onsubmit="return confirm('Reject this nomination?');">
                                                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                                                <input type="hidden" name="nomination_id" value="<?= (int) $n['id'] ?>">
                                                <input type="hidden" name="status" value="Rejected">
                                                <input type="text" name="admin_note" maxlength="500" placeholder="Reason (optional)" class="w-28 px-2.5 py-1.5 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-red-400" aria-label="Rejection reason">
                                                <button type="submit" class="px-3 py-1.5 rounded-full bg-red-950 border border-red-500/40 text-red-200 font-bold text-[10px] uppercase tracking-wider hover:bg-red-900 transition-all">Reject</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-500">Closed</span>
                                    <?php endif; ?>
                                    <?php [$replySubject, $replyBody] = \App\NominatorMailer::speakerThankYou($n); ?>
                                    <div class="flex flex-col gap-1.5 mt-1">
                                        <button type="button" class="reply-open-btn px-3 py-1.5 rounded-full bg-white/[0.06] border border-lime-accent/40 text-lime-300 font-bold text-[10px] uppercase tracking-wider hover:bg-lime-accent/15 transition-all inline-flex items-center gap-1.5 whitespace-nowrap"
                                            data-action="<?= url('/admin/speaker-nominations/reply') ?>"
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
</div>

<dialog id="reply-dialog" class="reply-dialog" aria-labelledby="reply-dialog-title">
    <form id="reply-form" method="POST" action="<?= url('/admin/speaker-nominations/reply') ?>" class="p-6 sm:p-8 space-y-4">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <input type="hidden" name="nomination_id" id="reply-nomination-id" value="">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 id="reply-dialog-title" class="font-display font-bold text-white text-lg flex items-center gap-2"><i data-lucide="send" class="w-5 h-5 text-lime-300"></i>Reply to nominator</h3>
                <p id="reply-to-label" class="text-xs font-mono text-slate-400 mt-1"></p>
            </div>
            <button type="button" id="reply-close-btn" class="p-2 rounded-full hover:bg-white/10 text-slate-300" aria-label="Close"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <p class="text-[11px] font-mono text-slate-400 leading-relaxed">An automated thank-you was already sent when this nomination arrived. Use this to send a personal follow-up — every reply is logged below the nomination.</p>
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
