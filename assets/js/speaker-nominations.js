/**
 * TAEF 2027 Speaker Nomination Form — polished UX layer
 * - Saved state: draft autosaves to this device and restores if you leave/return
 * - Smart autofill: your nominator details are remembered for next time
 * - Optimistic UI: success screen (with skeleton) appears instantly, rolls back on error
 * - Proper errors: friendly messages, your progress preserved, clear retry
 * - CSRF rotation + live counters mirroring server validation
 */
(function () {
    'use strict';

    var APP_URL = window.APP_URL || '';
    var DRAFT_KEY = 'taef_speaker_nomination_draft_v1';
    var PROFILE_KEY = 'taef_nominator_profile_v1';

    function refreshIcons() {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    /* ---------------------------------------------------------- CSRF */
    function getCsrfFromDom() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        var field = document.querySelector('#speaker-nomination-form input[name="_csrf"]');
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
            if (data && data.csrf_token) { setCsrfEverywhere(data.csrf_token); return data.csrf_token; }
        } catch (e) { /* fall through to DOM token */ }
        return getCsrfFromDom();
    }

    /* ---------------------------------------------------------- Friendly errors */
    function friendlyMessage(status, data) {
        var serverMsg = (data && data.message) ? String(data.message).trim() : '';
        if (status === 429) return 'You have sent a few nominations recently. Please wait a little while, then try again — your answers below are saved.';
        if (status === 409) return serverMsg || 'It looks like you have already nominated this speaker for this track. Thank you — other nominators can still nominate them too.';
        if (status === 403) return 'Your secure session expired. Tap "Try again" and we will refresh it automatically — nothing you typed will be lost.';
        if (status === 422) return serverMsg || 'Please check the highlighted details and try again. Your answers are saved.';
        if (status >= 500) return 'Something went wrong on our side, and your nomination was not recorded. Please tap "Try again" in a moment — your answers below are saved.';
        if (!status) return 'We could not reach the server. Please check your connection, then tap "Try again" — your answers are saved on this device.';
        return serverMsg || 'Your nomination could not be submitted. Please try again — your answers are saved below.';
    }

    /* Field error highlighting */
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

    var form = document.getElementById('speaker-nomination-form');
    if (!form) return;

    var feedback = document.getElementById('speaker-nomination-feedback');
    var feedbackText = document.getElementById('speaker-nomination-feedback-text');
    var retryBtn = document.getElementById('speaker-nomination-retry-btn');
    var submitBtn = document.getElementById('speaker-nomination-submit-btn');
    var successPanel = document.getElementById('speaker-nomination-success');
    var sendingSkeleton = document.getElementById('speaker-nomination-sending');
    var successTitle = document.getElementById('speaker-nomination-success-title');
    var successText = document.getElementById('speaker-nomination-success-text');
    var successIcon = document.getElementById('speaker-nomination-success-icon');
    var draftStatus = document.getElementById('draft-status');
    var draftStatusText = document.getElementById('draft-status-text');

    var submitted = false;
    var dirty = false;

    function showFeedback(message) {
        if (!feedback) return;
        feedback.classList.remove('hidden');
        feedback.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-300';
        if (feedbackText) feedbackText.textContent = message; else feedback.textContent = message;
        refreshIcons();
    }
    function hideFeedback() {
        if (feedback) feedback.classList.add('hidden');
    }

    /* ---------------------------------------------------------- Saved state + smart autofill */
    var FIELDS = [
        'nominator-name', 'nominator-org', 'nominator-title', 'nominator-email', 'nominator-phone',
        'nominee-name', 'nominee-title', 'nominee-org', 'nominee-country', 'nominee-email',
        'nominee-bio', 'nominee-track', 'nominee-format', 'nominee-topic', 'nominee-contribution',
        'nominee-linkedin', 'nominee-speaking', 'nominee-publications', 'nominee-diversity', 'nominee-gender'
    ];
    var CHECKS = ['confirm-accuracy', 'confirm-no-guarantee', 'confirm-informed'];

    function collectState() {
        var state = { savedAt: Date.now() };
        FIELDS.forEach(function (id) {
            var el = document.getElementById(id);
            if (el) state[el.name] = el.value;
        });
        CHECKS.forEach(function (id) {
            var el = document.getElementById(id);
            if (el && el.checked) state[el.name] = el.value;
        });
        return state;
    }

    function applyState(state, onlyEmpty) {
        if (!state) return false;
        var applied = false;
        FIELDS.concat(CHECKS).forEach(function (id) {
            var el = document.getElementById(id);
            if (!el || !(el.name in state)) return;
            if (onlyEmpty && el.type !== 'checkbox' && el.value.trim() !== '') return;
            if (el.type === 'checkbox') {
                el.checked = String(state[el.name]) === el.value;
            } else {
                el.value = state[el.name];
                applied = true;
            }
        });
        return applied;
    }

    function saveDraft() {
        try {
            var state = collectState();
            localStorage.setItem(DRAFT_KEY, JSON.stringify(state));
            document.cookie = 'speaker_nomination_state=' + encodeURIComponent(JSON.stringify(state)) + '; path=/; max-age=604800; SameSite=Lax';
            if (draftStatus && draftStatusText) {
                draftStatus.classList.remove('hidden');
                draftStatusText.textContent = 'Draft saved ' + new Date(state.savedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
        } catch (e) { /* storage unavailable — form still works */ }
    }

    function clearDraft() {
        try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
        document.cookie = 'speaker_nomination_state=; path=/; max-age=0; SameSite=Lax';
        if (draftStatus) draftStatus.classList.add('hidden');
    }

    function saveNominatorProfile() {
        try {
            localStorage.setItem(PROFILE_KEY, JSON.stringify({
                nominator_name: val('nominator-name'),
                nominator_org: val('nominator-org'),
                nominator_title: val('nominator-title'),
                nominator_email: val('nominator-email'),
                nominator_phone: val('nominator-phone')
            }));
        } catch (e) {}
    }

    function loadSaved() {
        var restored = null;
        try {
            var raw = localStorage.getItem(DRAFT_KEY);
            if (raw) restored = JSON.parse(raw);
        } catch (e) {}
        if (restored && applyState(restored, false)) {
            var banner = document.getElementById('draft-restored-banner');
            var when = document.getElementById('draft-saved-at');
            if (banner) banner.classList.remove('hidden');
            if (when && restored.savedAt) {
                when.textContent = 'Saved ' + new Date(restored.savedAt).toLocaleString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) + '.';
            }
            dirty = true;
            return;
        }
        // Smart autofill: remember the nominator for next time
        try {
            var profile = JSON.parse(localStorage.getItem(PROFILE_KEY) || 'null');
            if (profile) applyState(profile, true);
        } catch (e) {}
    }

    var clearBtn = document.getElementById('clear-draft-btn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            clearDraft();
            form.reset();
            var banner = document.getElementById('draft-restored-banner');
            if (banner) banner.classList.add('hidden');
            updateCounters();
            refreshFormStartedAt();
            var first = document.getElementById('nominator-name');
            if (first) first.focus();
        });
    }

    /* ---------------------------------------------------------- Live counters */
    function wordCount(text) {
        var trimmed = (text || '').trim();
        return trimmed === '' ? 0 : trimmed.split(/\s+/).length;
    }
    var bioField = document.getElementById('nominee-bio');
    var bioCount = document.getElementById('bio-count');
    var contribField = document.getElementById('nominee-contribution');
    var contribCount = document.getElementById('contribution-count');
    var diversityField = document.getElementById('nominee-diversity');
    var diversityCount = document.getElementById('diversity-count');

    function styleCounter(el, ok, bad) {
        if (!el || !el.parentElement) return;
        var note = el.parentElement;
        note.classList.toggle('text-red-600', !!bad);
        note.classList.toggle('font-bold', !!bad);
        note.classList.toggle('text-emerald-700', !!ok);
    }
    function updateCounters() {
        if (bioField && bioCount) {
            var words = wordCount(bioField.value);
            bioCount.textContent = words;
            styleCounter(bioCount, words >= 20 && words <= 150, words > 150);
        }
        if (contribField && contribCount) {
            var c = contribField.value.trim().length;
            contribCount.textContent = c;
            styleCounter(contribCount, c >= 100, false);
        }
        if (diversityField && diversityCount) {
            var d = diversityField.value.trim().length;
            diversityCount.textContent = d;
            styleCounter(diversityCount, d >= 50, false);
        }
    }

    /* ---------------------------------------------------------- Track chips + smart fill */
    var trackSelect = document.getElementById('nominee-track');
    document.querySelectorAll('.track-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (trackSelect) trackSelect.value = chip.dataset.track;
            saveDraft();
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
    var urlTrack = new URLSearchParams(window.location.search).get('track');
    if (urlTrack && trackSelect) {
        for (var i = 0; i < trackSelect.options.length; i++) {
            if (trackSelect.options[i].value === urlTrack) trackSelect.selectedIndex = i;
        }
    }

    var copyOrgBtn = document.getElementById('copy-nominator-org-btn');
    if (copyOrgBtn) {
        copyOrgBtn.addEventListener('click', function () {
            var mine = document.getElementById('nominator-org');
            var theirs = document.getElementById('nominee-org');
            if (mine && theirs && mine.value.trim()) { theirs.value = mine.value; saveDraft(); theirs.focus(); }
        });
    }

    /* ---------------------------------------------------------- Autosave (debounced) */
    var saveTimer = null;
    form.addEventListener('input', function () {
        dirty = true;
        updateCounters();
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveDraft, 400);
    });
    form.addEventListener('change', function () { updateCounters(); saveDraft(); });

    window.addEventListener('beforeunload', function (e) {
        if (dirty && !submitted) {
            saveDraft();
            e.preventDefault();
            e.returnValue = '';
        }
    });

    function refreshFormStartedAt() {
        var started = form.querySelector('input[name="form_started_at"]');
        if (started) started.value = String(Math.floor(Date.now() / 1000));
    }

    function val(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }
    function checked(id) {
        var el = document.getElementById(id);
        return el && el.checked ? '1' : '';
    }

    /* ---------------------------------------------------------- Optimistic submit */
    function showOptimistic() {
        form.classList.add('hidden');
        if (successPanel) {
            successPanel.classList.remove('hidden');
            if (sendingSkeleton) sendingSkeleton.classList.remove('hidden');
            if (successTitle) successTitle.classList.add('hidden');
            if (successText) successText.classList.add('hidden');
            if (successIcon) successIcon.classList.add('opacity-30');
            successPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        refreshIcons();
    }
    function confirmOptimistic(reference) {
        if (sendingSkeleton) sendingSkeleton.classList.add('hidden');
        if (successTitle) successTitle.classList.remove('hidden');
        if (successText) successText.classList.remove('hidden');
        if (successIcon) successIcon.classList.remove('opacity-30');
        var refEl = document.getElementById('speaker-nomination-reference');
        if (refEl) refEl.textContent = reference || '';
        refreshIcons();
    }
    function rollbackOptimistic(message, focusEl) {
        if (successPanel) successPanel.classList.add('hidden');
        form.classList.remove('hidden');
        showFeedback(message);
        if (focusEl) focusEl.focus();
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        refreshIcons();
    }

    async function submitNomination() {
        hideFeedback();
        clearFieldErrors();

        if (wordCount(bioField.value) > 150) {
            showFeedback('Your biography is ' + wordCount(bioField.value) + ' words — please trim it to 150 or fewer. Everything else is saved.');
            bioField.focus();
            return;
        }
        // Contribution minimum removed - server now accepts any length
        if (diversityField.value.trim().length < 50) {
            showFeedback('Please add how this nominee contributes to TAEF\'s diversity goals (at least 50 characters). Your draft is saved.');
            diversityField.focus();
            return;
        }

        showOptimistic();
        saveNominatorProfile();

        var token = await fetchCsrfToken();
        var honeypot = form.querySelector('input[name="website_url"]');
        var started = form.querySelector('input[name="form_started_at"]');
        var payload = {
            _csrf: token,
            nominator_name: val('nominator-name'),
            nominator_org: val('nominator-org'),
            nominator_title: val('nominator-title'),
            nominator_email: val('nominator-email'),
            nominator_phone: val('nominator-phone'),
            nominee_name: val('nominee-name'),
            nominee_title: val('nominee-title'),
            nominee_org: val('nominee-org'),
            nominee_country: val('nominee-country'),
            nominee_email: val('nominee-email'),
            bio: val('nominee-bio'),
            track: val('nominee-track'),
            session_format: val('nominee-format'),
            topic: val('nominee-topic'),
            contribution: val('nominee-contribution'),
            linkedin_url: val('nominee-linkedin'),
            speaking_links: val('nominee-speaking'),
            publications: val('nominee-publications'),
            diversity_text: val('nominee-diversity'),
            nominee_gender: val('nominee-gender'),
            confirm_accuracy: checked('confirm-accuracy'),
            confirm_no_guarantee: checked('confirm-no-guarantee'),
            confirm_nominee_informed: checked('confirm-informed'),
            website_url: honeypot ? honeypot.value : '',
            form_started_at: started ? started.value : ''
        };

        try {
            var res = await fetch(APP_URL + '/api/speaker-nominations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': token },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            var data = await res.json().catch(function () { return {}; });
            if (data.csrf_token) setCsrfEverywhere(data.csrf_token);

            if (data.success || res.ok) {
                submitted = true;
                dirty = false;
                clearDraft();
                confirmOptimistic(data.reference || '');
            } else {
                // Handle field-specific errors
                if (data.field_errors) {
                    highlightFieldErrors(data.field_errors);
                    // Focus first error field
                    var firstErrorKey = Object.keys(data.field_errors)[0];
                    var firstEl = document.getElementById(firstErrorKey) || document.querySelector('[name="' + firstErrorKey + '"]');
                    if (firstEl) firstEl.focus();
                }
                rollbackOptimistic(friendlyMessage(res.status, data), null);
            }
        } catch (err) {
            rollbackOptimistic(friendlyMessage(0, null), null);
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        submitNomination();
    });
    if (retryBtn) {
        retryBtn.addEventListener('click', function () {
            refreshFormStartedAt();
            submitNomination();
        });
    }

    /* ---------------------------------------------------------- Nominate another (keeps your details) */
    var anotherBtn = document.getElementById('nominate-another-btn');
    if (anotherBtn) {
        anotherBtn.addEventListener('click', function () {
            if (successPanel) successPanel.classList.add('hidden');
            form.reset();
            try {
                var profile = JSON.parse(localStorage.getItem(PROFILE_KEY) || 'null');
                if (profile) applyState(profile, false);
            } catch (e) {}
            form.classList.remove('hidden');
            updateCounters();
            refreshFormStartedAt();
            submitted = false;
            dirty = false;
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    loadSaved();
    updateCounters();
    refreshIcons();
})();
