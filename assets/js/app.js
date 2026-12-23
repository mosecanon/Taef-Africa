/**
 * The African Executive Feature Summit 2027
 * Master Interaction & Motion Engine
 * Executive World-Class Minimalist Experience
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Mobile Navigation Drawer
    initMobileNav();

    // 2. Initialize Partnership Modal & Dossier Request Form
    initPartnershipModal();

    // 3. Initialize GSAP Scroll Reveals
    initScrollAnimations();

    // 4. Smooth Scroll for Anchor Links
    initAnchorScrolling();

    // 5. Initialize Active Nav Link Highlighting
    initNavHighlighting();

    // 6. Initialize Hero Interactive Background
    initHeroInteractiveBackground();
});

/* ==========================================================================
   1. Native Smooth Scroll (Lenis removed to prevent RAF scroll freezes)
   ========================================================================== */
function initLenisScroll() {
    // Native CSS scroll-behavior: smooth + initAnchorScrolling() handle scrolling cleanly.
}

/* ==========================================================================
   2. Mobile Navigation Drawer
   ========================================================================== */
function initMobileNav() {
    const btn = document.getElementById('mobile-menu-btn');
    const drawer = document.getElementById('mobile-drawer');

    if (!btn || !drawer) return;

    btn.addEventListener('click', () => {
        const isExpanded = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', !isExpanded);
        drawer.classList.toggle('hidden');
    });

    // Close on navigation link click
    drawer.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
            drawer.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
        });
    });
}

/* ==========================================================================
   3. Partnership Inquiry & Dossier Modal
   ========================================================================== */
function initPartnershipModal() {
    const modal = document.getElementById('partnership-modal');
    if (!modal) return;

    const openBtns = document.querySelectorAll('.open-partner-modal-btn');
    const closeBtn = document.getElementById('close-partner-modal-btn');
    const form = document.getElementById('partnership-inquiry-form');
    const feedback = document.getElementById('partner-form-feedback');
    const submitBtn = document.getElementById('partner-submit-btn');

    function openModal(e) {
        if (e) e.preventDefault();
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        const firstInput = modal.querySelector('input');
        if (firstInput) setTimeout(() => firstInput.focus(), 100);
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    openBtns.forEach(btn => btn.addEventListener('click', openModal));
    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    // Close on click outside modal content
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Close on Escape key
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Handle AJAX submission
    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!feedback || !submitBtn) return;

            feedback.classList.add('hidden');
            feedback.textContent = '';
            const origHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Transmitting...</span>';

            const payload = {
                company: form.querySelector('#partner-company')?.value || '',
                contact_name: form.querySelector('#partner-name')?.value || '',
                email: form.querySelector('#partner-email')?.value || '',
                phone: form.querySelector('#partner-phone')?.value || '',
                tier_interest: form.querySelector('#partner-tier')?.value || 'Title Sponsor Partner',
                message: form.querySelector('#partner-message')?.value || ''
            };

            const endpoint = (window.APP_URL ? window.APP_URL + '/api/partner' : '/api/partner');

            try {
                // Fetch a fresh same-origin CSRF token before transmitting.
                let csrfToken = '';
                try {
                    const tokenRes = await fetch((window.APP_URL || '') + '/api/csrf-token', {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    const tokenData = await tokenRes.json().catch(() => ({}));
                    csrfToken = tokenData.csrf_token || '';
                    if (csrfToken) payload._csrf = csrfToken;
                } catch (tokenErr) { /* server will reject without a token */ }

                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {})
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                feedback.classList.remove('hidden');
                if (data.success || response.ok) {
                    feedback.className = 'p-3 rounded-lg text-xs font-mono bg-emerald-950/80 text-lime-kinetic border border-lime-accent/40';
                    feedback.textContent = data.message || 'Thank you. The Secretariat will transmit the confidential partnership dossier to your office shortly.';
                    form.reset();
                    setTimeout(() => {
                        closeModal();
                        feedback.classList.add('hidden');
                    }, 4000);
                } else {
                    feedback.className = 'p-3 rounded-lg text-xs font-mono bg-red-950/80 text-red-200 border border-red-500/40';
                    feedback.textContent = data.message || 'Please check your information and try again.';
                }
            } catch (err) {
                feedback.classList.remove('hidden');
                feedback.className = 'p-3 rounded-lg text-xs font-mono bg-red-950/80 text-red-200 border border-red-500/40';
                feedback.textContent = 'Direct transmission unavailable. Please contact the Secretariat at partner@taef.africa.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        });
    }
}

/* ==========================================================================
   4. GSAP Entrance Animations
   ========================================================================== */
function initScrollAnimations() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

    gsap.registerPlugin(ScrollTrigger);

    // Section reveal animations with safe fallbacks
    const sections = ['#about', '#conversations', '#people', '#experience', '#partnerships', '#contact'];
    sections.forEach(selector => {
        const section = document.querySelector(selector);
        if (!section) return;

        const targets = section.querySelectorAll('h2, .section-eyebrow');
        if (!targets.length) return;

        gsap.fromTo(targets, 
            { y: 20, opacity: 0 },
            {
                scrollTrigger: {
                    trigger: section,
                    start: 'top 90%',
                    toggleActions: 'play none none none'
                },
                y: 0,
                opacity: 1,
                duration: 0.6,
                ease: 'power2.out',
                stagger: 0.1,
                clearProps: 'all'
            }
        );
    });

    // Refresh ScrollTrigger once DOM layout stabilizes
    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    });
}

/* ==========================================================================
   5. Smooth Anchor Scrolling
   ========================================================================== */
function initAnchorScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#' || targetId === '') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

/* ==========================================================================
   6. Active Navigation Link Highlighting
   ========================================================================== */
function initNavHighlighting() {
    const navLinks = document.querySelectorAll('header nav .nav-link');
    if (!navLinks.length || typeof IntersectionObserver === 'undefined') return;

    const sectionIds = ['about', 'conversations', 'people', 'experience', 'partnerships', 'contact'];
    const sections = sectionIds
        .map(id => document.getElementById(id))
        .filter(Boolean);

    if (!sections.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            const id = entry.target.getAttribute('id');

            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href === `#${id}`) {
                    link.classList.add('text-white', 'bg-white/[0.08]', 'font-semibold');
                    link.classList.remove('text-slate-300');
                } else {
                    link.classList.remove('text-white', 'bg-white/[0.08]', 'font-semibold');
                    link.classList.add('text-slate-300');
                }
            });
        });
    }, {
        rootMargin: '-30% 0px -55% 0px',
        threshold: 0.05
    });

    sections.forEach(section => observer.observe(section));
}

/* ==========================================================================
   7. Hero Interactive Background (Gradient Mesh + Mouse Glow)
   ========================================================================== */
function initHeroInteractiveBackground() {
    // Respect reduced motion preference
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const hero = document.getElementById('hero');
    const mouseGlow = document.getElementById('hero-mouse-glow');

    if (!hero || !mouseGlow) return;

    const glowCore = mouseGlow.querySelector('.mouse-glow-core');
    const glowAura = mouseGlow.querySelector('.mouse-glow-aura');

    if (!glowCore || !glowAura) return;

    let mouseX = 0;
    let mouseY = 0;
    let currentX = 0;
    let currentY = 0;
    let isMouseInside = false;
    let animationFrameId = null;

    // Smooth follow animation using requestAnimationFrame
    function animateGlow() {
        if (!isMouseInside) {
            // Fade out when mouse leaves
            currentX += (mouseX - currentX) * 0.05;
            currentY += (mouseY - currentY) * 0.05;

            // Check if we've essentially reached the target
            if (Math.abs(mouseX - currentX) < 1 && Math.abs(mouseY - currentY) < 1) {
                mouseGlow.classList.remove('active');
                animationFrameId = null;
                return;
            }
        } else {
            // Smooth follow when mouse is inside
            currentX += (mouseX - currentX) * 0.15;
            currentY += (mouseY - currentY) * 0.15;
        }

        // Apply transform to both glow elements with slight offset for depth
        glowCore.style.transform = `translate(${currentX - 150}px, ${currentY - 150}px)`;
        glowAura.style.transform = `translate(${currentX - 300}px, ${currentY - 300}px)`;

        animationFrameId = requestAnimationFrame(animateGlow);
    }

    hero.addEventListener('mousemove', (e) => {
        const rect = hero.getBoundingClientRect();
        mouseX = e.clientX - rect.left;
        mouseY = e.clientY - rect.top;

        if (!isMouseInside) {
            isMouseInside = true;
            mouseGlow.classList.add('active');
            if (!animationFrameId) {
                animateGlow();
            }
        }
    });

    hero.addEventListener('mouseleave', () => {
        isMouseInside = false;
        // Animation will fade out via animateGlow loop
    });

    // Touch support for mobile (tap to activate glow at touch point)
    hero.addEventListener('touchstart', (e) => {
        if (e.touches.length > 0) {
            const rect = hero.getBoundingClientRect();
            const touch = e.touches[0];
            mouseX = touch.clientX - rect.left;
            mouseY = touch.clientY - rect.top;

            isMouseInside = true;
            mouseGlow.classList.add('active');
            currentX = mouseX;
            currentY = mouseY;
            glowCore.style.transform = `translate(${currentX - 150}px, ${currentY - 150}px)`;
            glowAura.style.transform = `translate(${currentX - 300}px, ${currentY - 300}px)`;

            if (!animationFrameId) {
                animateGlow();
            }
        }
    }, { passive: true });

    // Clean up on page hide
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && animationFrameId) {
            cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
            mouseGlow.classList.remove('active');
            isMouseInside = false;
        }
    });
}
