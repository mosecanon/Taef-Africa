/**
 * African Excellence Awards 2027 — Public Interactions
 * Countdown, category pre-selection, candidate filtering/search,
 * nomination + vote submission with rotating CSRF tokens.
 */
(function () {
    'use strict';

    var APP_URL = window.APP_URL || '';

    function refreshIcons() {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function getCsrfFromDom() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        var field = document.querySelector('#nomination-form input[name="_csrf"], #vote-form input[name="_csrf"]');
        return field ? field.value : '';
    }

    function setCsrfEverywhere(token) {
        if (!token) return;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_csrf"]').forEach(function (field) { field.value = token; });
    }

    async function fetchCsrfToken() {
        try {
            var res = await fetch(APP_URL + '/api/csrf-token', {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            var data = await res.json().catch(function () { return {}; });
            if (data && data.csrf_token) {
                setCsrfEverywhere(data.csrf_token);
                return data.csrf_token;
            }
        } catch (e) { /* fall through to DOM token */ }
        return getCsrfFromDom();
    }

    function showFeedback(el, message, isSuccess) {
        if (!el) return;
        el.classList.remove('hidden');
        el.className = isSuccess
            ? 'p-4 rounded-xl text-sm font-mono bg-emerald-950/80 text-lime-kinetic border border-lime-accent/40'
            : 'p-4 rounded-xl text-sm font-mono bg-red-950/80 text-red-200 border border-red-500/40';
        el.textContent = message;
    }

    /* Friendly errors: never surface raw codes; progress is preserved locally */
    function friendlyMessage(status, data) {
        var serverMsg = (data && data.message) ? String(data.message).trim() : '';
        if (status === 429) return 'You have sent a few submissions recently. Please wait a little while, then try again — your answers below are saved.';
        if (status === 409) return serverMsg || 'This looks like a duplicate — thank you, corroborating nominations from other people still strengthen the case.';
        if (status === 403) return 'Your secure session expired. Please submit again and we will refresh it automatically — nothing you typed will be lost.';
        if (status === 422) return serverMsg || 'Please check the details and try again. Your answers are saved.';
        if (status >= 500) return 'Something went wrong on our side and nothing was recorded. Please try again in a moment — your answers below are saved.';
        if (!status) return 'We could not reach the server. Please check your connection and try again — your answers are saved on this device.';
        return serverMsg || 'Could not be submitted. Please try again — your answers are saved below.';
    }

    /* Smart autofill profile (nominator / voter details remembered on this device) */
    function saveAwardProfile(nameId, emailId, countryId) {
        try {
            var nameEl = document.getElementById(nameId);
            var emailEl = document.getElementById(emailId);
            var countryEl = document.getElementById(countryId);
            if (!nameEl || !emailEl) return;
            localStorage.setItem('taef_award_profile_v1', JSON.stringify({
                name: nameEl.value.trim(), email: emailEl.value.trim(),
                country: countryEl ? countryEl.value : ''
            }));
        } catch (e) {}
    }
    function autofillAwardProfile(nameId, emailId, countryId) {
        try {
            var profile = JSON.parse(localStorage.getItem('taef_award_profile_v1') || 'null');
            if (!profile) return;
            var nameEl = document.getElementById(nameId);
            var emailEl = document.getElementById(emailId);
            var countryEl = document.getElementById(countryId);
            if (nameEl && !nameEl.value.trim()) nameEl.value = profile.name || '';
            if (emailEl && !emailEl.value.trim()) emailEl.value = profile.email || '';
            if (countryEl && !countryEl.value && profile.country) countryEl.value = profile.country;
        } catch (e) {}
    }

    /* ---------------------------------------------------------- Countdown */
    var countdown = document.getElementById('awards-countdown');
    if (countdown) {
        var deadline = parseInt(countdown.dataset.deadline || '0', 10) * 1000;
        function tick() {
            var remaining = deadline - Date.now();
            if (remaining <= 0) {
                countdown.textContent = 'now';
                if (!tick.reloaded) { tick.reloaded = true; setTimeout(function () { window.location.reload(); }, 1500); }
                return;
            }
            var days = Math.floor(remaining / 86400000);
            var hours = Math.floor((remaining % 86400000) / 3600000);
            var minutes = Math.floor((remaining % 3600000) / 60000);
            var seconds = Math.floor((remaining % 60000) / 1000);
            countdown.textContent = days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's';
        }
        tick();
        setInterval(tick, 1000);
    }

    /* ---------------------------------------------- Category pre-selection */
    var nominationSelect = document.getElementById('nom-category');
    function preselectCategory(slug) {
        if (nominationSelect && slug) {
            for (var i = 0; i < nominationSelect.options.length; i++) {
                if (nominationSelect.options[i].value === slug) {
                    nominationSelect.selectedIndex = i;
                    break;
                }
            }
        }
    }
    document.querySelectorAll('[data-nominate-category]').forEach(function (link) {
        link.addEventListener('click', function () { preselectCategory(link.dataset.nominateCategory); });
    });
    var urlCategory = new URLSearchParams(window.location.search).get('category');
    if (urlCategory) preselectCategory(urlCategory);

    /* ------------------------------------------------ Candidate filtering */
    var filterBtns = Array.prototype.slice.call(document.querySelectorAll('.award-filter-btn'));
    var cards = Array.prototype.slice.call(document.querySelectorAll('.candidate-card'));
    var searchInput = document.getElementById('candidate-search');
    var emptyMsg = document.getElementById('candidate-empty');
    var visibleCount = document.getElementById('candidate-visible-count');
    var activeFilter = 'all';

    function applyFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var shown = 0;
        cards.forEach(function (card) {
            var matchesCategory = activeFilter === 'all' || card.dataset.category === activeFilter;
            var matchesSearch = !q || (card.dataset.search || '').indexOf(q) !== -1;
            var visible = matchesCategory && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) shown++;
        });
        if (visibleCount) visibleCount.textContent = shown;
        if (emptyMsg) emptyMsg.classList.toggle('hidden', shown > 0);
    }

    function selectFilter(slug, scroll) {
        activeFilter = slug;
        filterBtns.forEach(function (btn) {
            var isActive = btn.dataset.filter === slug;
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            btn.classList.toggle('bg-obsidian', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-slate-100', !isActive);
            btn.classList.toggle('text-slate-600', !isActive);
        });
        applyFilters();
        if (scroll) {
            var voteSection = document.getElementById('vote');
            if (voteSection) voteSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () { selectFilter(btn.dataset.filter, false); });
    });
    if (searchInput) searchInput.addEventListener('input', applyFilters);

    document.querySelectorAll('[data-vote-category]').forEach(function (link) {
        link.addEventListener('click', function () { selectFilter(link.dataset.voteCategory, false); });
    });
    var voteCategoryParam = new URLSearchParams(window.location.search).get('vote');
    if (voteCategoryParam && filterBtns.some(function (b) { return b.dataset.filter === voteCategoryParam; })) {
        selectFilter(voteCategoryParam, false);
    }

    /* --------------------------------------------------------- Vote dialog */
    var dialog = document.getElementById('vote-dialog');
    var voteForm = document.getElementById('vote-form');
    var voteFeedback = document.getElementById('vote-feedback');
    var voteSubmitBtn = document.getElementById('vote-submit-btn');
    var lastVoteButton = null;

    function votedKey(slug) { return 'aefs_voted_' + slug; }

    function markVotedLocally(slug, candidateId) {
        try { localStorage.setItem(votedKey(slug), String(candidateId)); } catch (e) {}
    }

    function refreshVotedButtons() {
        document.querySelectorAll('.vote-btn').forEach(function (btn) {
            var slug = btn.dataset.categorySlug;
            var stored = null;
            try { stored = localStorage.getItem(votedKey(slug)); } catch (e) {}
            if (stored) {
                var label = btn.querySelector('span');
                if (label) label.textContent = parseInt(stored, 10) === parseInt(btn.dataset.candidateId, 10)
                    ? 'Your vote recorded — thank you'
                    : 'You have voted in this category';
                btn.disabled = true;
                btn.classList.add('opacity-60', 'cursor-not-allowed');
            }
        });
    }
    refreshVotedButtons();

    function openDialog(btn) {
        if (!dialog || !voteForm) return;
        lastVoteButton = btn;
        document.getElementById('vote-candidate-id').value = btn.dataset.candidateId;
        document.getElementById('vote-dialog-category').textContent = btn.dataset.categoryTitle || 'African Excellence Awards';
        document.getElementById('vote-dialog-title').textContent = 'Vote for ' + (btn.dataset.candidateName || 'this leader');
        var started = document.getElementById('vote-form-started');
        if (started) started.value = String(Math.floor(Date.now() / 1000));
        autofillAwardProfile('voter-name', 'voter-email', 'voter-country');
        voteFeedback.classList.add('hidden');
        voteFeedback.textContent = '';
        dialog.classList.remove('hidden');
        dialog.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        setTimeout(function () {
            var nameField = document.getElementById('voter-name');
            if (nameField) nameField.focus();
        }, 80);
        refreshIcons();
    }

    function closeDialog() {
        if (!dialog) return;
        dialog.classList.add('hidden');
        dialog.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        if (lastVoteButton) lastVoteButton.focus();
    }

    document.querySelectorAll('.vote-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { openDialog(btn); });
    });
    var closeVoteBtn = document.getElementById('close-vote-dialog');
    if (closeVoteBtn) closeVoteBtn.addEventListener('click', closeDialog);
    if (dialog) {
        dialog.addEventListener('click', function (e) { if (e.target === dialog) closeDialog(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !dialog.classList.contains('hidden')) closeDialog();
        });
    }

    function updateCandidateCounts(candidate) {
        if (!candidate) return;
        var countEl = document.getElementById('vote-count-' + candidate.id);
        if (countEl) countEl.textContent = Number(candidate.votes_count).toLocaleString();
        // Refetch official tallies so every bar in the category stays accurate.
        fetch(APP_URL + '/api/awards/candidates', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.candidates) return;
                data.candidates.forEach(function (c) {
                    var el2 = document.getElementById('vote-count-' + c.id);
                    if (el2) el2.textContent = Number(c.votes_count).toLocaleString();
                    var bar = document.getElementById('vote-bar-' + c.id);
                    if (bar) bar.style.width = c.vote_percent + '%';
                });
            })
            .catch(function () { /* server-rendered count update above still stands */ });
    }

    if (voteForm) {
        voteForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            voteFeedback.classList.add('hidden');
            var token = await fetchCsrfToken();
            var origHtml = voteSubmitBtn.innerHTML;
            voteSubmitBtn.disabled = true;
            voteSubmitBtn.innerHTML = '<span>Recording your vote…</span>';

            saveAwardProfile('voter-name', 'voter-email', 'voter-country');
            var payload = {
                _csrf: token,
                candidate_id: document.getElementById('vote-candidate-id').value,
                voter_name: document.getElementById('voter-name').value.trim(),
                voter_email: document.getElementById('voter-email').value.trim(),
                voter_country: document.getElementById('voter-country').value,
                consent: document.getElementById('vote-consent').checked ? '1' : '',
                marketing_optin: document.getElementById('vote-optin').checked ? '1' : '',
                website_url: voteForm.querySelector('input[name="website_url"]').value || '',
                form_started_at: document.getElementById('vote-form-started').value
            };

            try {
                var res = await fetch(APP_URL + '/api/awards/vote', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': token },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                var data = await res.json().catch(function () { return {}; });
                if (data.csrf_token) setCsrfEverywhere(data.csrf_token);

                if (data.success || res.ok) {
                    showFeedback(voteFeedback, data.message || 'Your vote has been recorded.', true);
                    updateCandidateCounts(data.candidate);
                    if (data.candidate) {
                        var btn = document.querySelector('.vote-btn[data-candidate-id="' + data.candidate.id + '"]');
                        if (btn) markVotedLocally(btn.dataset.categorySlug, btn.dataset.candidateId);
                    }
                    refreshVotedButtons();
                    voteForm.reset();
                    setTimeout(closeDialog, 1400);
                } else {
                    showFeedback(voteFeedback, friendlyMessage(res.status, data), false);
                }
            } catch (err) {
                showFeedback(voteFeedback, 'We could not reach the server. Please check your connection and try again — your answers are saved on this device.', false);
            } finally {
                voteSubmitBtn.disabled = false;
                voteSubmitBtn.innerHTML = origHtml;
                refreshIcons();
            }
        });
    }

    /* ----------------------------------------------------- Nomination form */
    var nominationForm = document.getElementById('nomination-form');
    var reasonField = document.getElementById('nominee-reason');
    var reasonCount = document.getElementById('reason-count');
    if (reasonField && reasonCount) {
        reasonField.addEventListener('input', function () { reasonCount.textContent = reasonField.value.length; });
    }

    /* Helper: highlight specific field errors */
function highlightFieldErrors(fieldErrors) {
    if (!fieldErrors) return;
    Object.keys(fieldErrors).forEach(function (key) {
        var el = document.getElementById(key) || document.querySelector('[name="' + key + '"]');
        if (el) {
            el.classList.add('border-red-400', 'focus:border-red-400', 'focus:ring-red-400/20');
            el.classList.remove('border-slate-200', 'focus:border-gold-accent', 'focus:ring-gold-accent/20');
        }
    });
}

function clearFieldErrors() {
    document.querySelectorAll('input, textarea, select').forEach(function (el) {
        el.classList.remove('border-red-400', 'focus:border-red-400', 'focus:ring-red-400/20');
    });
}

if (nominationForm) {
    var feedback = document.getElementById('nomination-feedback');
    var submitBtn = document.getElementById('nomination-submit-btn');

    nominationForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        feedback.classList.add('hidden');
        feedback.textContent = '';
        clearFieldErrors();

        // Client-side validation removed - server handles all validation
        // (no more 100-char minimum for reason field)

        var token = await fetchCsrfToken();
        var origHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Submitting securely…</span>';

        var payload = {
            _csrf: token,
            category: document.getElementById('nom-category').value,
            nominee_name: document.getElementById('nominee-name').value.trim(),
            nominee_title: document.getElementById('nominee-title').value.trim(),
            nominee_org: document.getElementById('nominee-org').value.trim(),
            nominee_country: document.getElementById('nominee-country').value,
            nominee_email: document.getElementById('nominee-email').value.trim(),
            nominee_link: document.getElementById('nominee-link').value.trim(),
            reason: reasonField.value.trim(),
            nominator_name: document.getElementById('nominator-name').value.trim(),
            nominator_email: document.getElementById('nominator-email').value.trim(),
            nominator_org: document.getElementById('nominator-org').value.trim(),
            nominator_country: document.getElementById('nominator-country').value,
            relationship: document.getElementById('nominator-relationship').value,
            consent: document.getElementById('nomination-consent').checked ? '1' : '',
            marketing_optin: document.getElementById('nomination-optin').checked ? '1' : '',
            website_url: nominationForm.querySelector('input[name="website_url"]').value || '',
            form_started_at: nominationForm.querySelector('input[name="form_started_at"]').value
        };

        try {
            var res = await fetch(APP_URL + '/api/awards/nominate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': token },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            var data = await res.json().catch(function () { return {}; });
            if (data.csrf_token) setCsrfEverywhere(data.csrf_token);

            if (data.success || res.ok) {
                var refEl = document.getElementById('nomination-reference');
                if (refEl) refEl.textContent = data.reference || '';
                nominationForm.classList.add('hidden');
                var success = document.getElementById('nomination-success');
                if (success) {
                    success.classList.remove('hidden');
                    success.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                refreshIcons();
            } else {
                // Handle field-specific errors
                if (data.field_errors) {
                    highlightFieldErrors(data.field_errors);
                    // Focus first error field
                    var firstErrorKey = Object.keys(data.field_errors)[0];
                    var firstEl = document.getElementById(firstErrorKey) || document.querySelector('[name="' + firstErrorKey + '"]');
                    if (firstEl) firstEl.focus();
                }
                showFeedback(feedback, friendlyMessage(res.status, data), false);
            }
        } catch (err) {
            showFeedback(feedback, 'We could not reach the server. Please check your connection and try again — your answers are saved on this device.', false);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
            refreshIcons();
        }
    });

        var anotherBtn = document.getElementById('nominate-another-btn');
        if (anotherBtn) {
            anotherBtn.addEventListener('click', function () {
                var success = document.getElementById('nomination-success');
                if (success) success.classList.add('hidden');
                nominationForm.reset();
                nominationForm.classList.remove('hidden');
                if (reasonCount) reasonCount.textContent = '0';
                var started = nominationForm.querySelector('input[name="form_started_at"]');
                if (started) started.value = String(Math.floor(Date.now() / 1000));
                nominationForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }
    }

    /* --------------------------------------- Saved state: award nomination draft */
    (function awardDraft() {
        if (!nominationForm) return;
        var DRAFT_KEY = 'taef_award_nomination_draft_v1';
        var FIELD_IDS = ['nom-category', 'nominee-name', 'nominee-title', 'nominee-org', 'nominee-country',
            'nominee-email', 'nominee-link', 'nominee-reason', 'nominator-name', 'nominator-email',
            'nominator-org', 'nominator-country', 'nominator-relationship'];
        var timer = null;
        var restoredNote = document.createElement('div');
        restoredNote.id = 'award-draft-note';
        restoredNote.className = 'hidden mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-sm';
        restoredNote.setAttribute('role', 'status');
        restoredNote.textContent = 'We restored your unfinished nomination from this device — just pick up where you left off.';
        nominationForm.parentNode.insertBefore(restoredNote, nominationForm);

        function collect() {
            var state = { savedAt: Date.now() };
            FIELD_IDS.forEach(function (id) {
                var el = document.getElementById(id);
                if (el) state[id] = el.value;
            });
            var consent = document.getElementById('nomination-consent');
            if (consent) state['nomination-consent'] = consent.checked ? '1' : '';
            return state;
        }
        function save() {
            try { localStorage.setItem(DRAFT_KEY, JSON.stringify(collect())); } catch (e) {}
            saveAwardProfile('nominator-name', 'nominator-email', 'nominator-country');
        }
        function restore() {
            var state = null;
            try { state = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) {}
            if (!state) { autofillAwardProfile('nominator-name', 'nominator-email', 'nominator-country'); return; }
            var applied = false;
            FIELD_IDS.forEach(function (id) {
                var el = document.getElementById(id);
                if (el && typeof state[id] === 'string' && state[id] !== '') { el.value = state[id]; applied = true; }
            });
            var consent = document.getElementById('nomination-consent');
            if (consent && state['nomination-consent'] === '1') consent.checked = true;
            if (applied) {
                restoredNote.classList.remove('hidden');
                if (reasonCount && reasonField) reasonCount.textContent = reasonField.value.length;
            }
        }
        nominationForm.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(save, 400);
        });
        nominationForm.addEventListener('change', save);
        window.addEventListener('beforeunload', save);

        var success = document.getElementById('nomination-success');
        if (success && window.MutationObserver) {
            new MutationObserver(function () {
                if (!success.classList.contains('hidden')) {
                    try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
                    restoredNote.classList.add('hidden');
                }
            }).observe(success, { attributes: true, attributeFilter: ['class'] });
        }
        restore();
    })();

    refreshIcons();
})();
