<?php
/**
 * The African Executive Feature Summit 2027
 * Master Landing Page View
 * Minimalist, Concept-Driven Art Direction (Inspired by Veen Africa Studio Aesthetic)
 */
?>

<!-- =========================================================================
     01. SECTION 1: HERO — AEFS 2027 GRAND PLENARY
     Full-bleed clean plenary stage background with centered executive
     composition in the open upper sky, clear of the top-right Summit logo,
     airplane, and all five plenary armchairs.
     ========================================================================= -->
<section id="hero" class="relative w-full min-h-[100svh] overflow-hidden bg-obsidian text-white flex flex-col justify-start">

    <!-- Full-Bleed Plenary Stage Background Image -->
    <div class="absolute inset-0 z-0 pt-[72px]" aria-hidden="true">
        <img src="<?= url('/assets/images/summit-plenary-hero.jpg') ?>"
             alt="The African Executive Feature Summit 2027 — Nairobi Plenary Stage"
             class="w-full h-full object-cover object-center select-none"
             fetchpriority="high"
             loading="eager">
        <!-- Soft Centered Radial Scrim: keeps centered text crisp while leaving logo, airplane & armchairs vivid -->
        <div class="absolute inset-0 pointer-events-none" style="background: radial-gradient(ellipse 60% 52% at 50% 42%, rgba(5, 8, 6, 0.80) 0%, rgba(5, 8, 6, 0.45) 60%, rgba(5, 8, 6, 0.10) 100%);"></div>
        <!-- Subtle Bottom Grounding Scrim -->
        <div class="absolute inset-x-0 bottom-0 h-24 pointer-events-none" style="background: linear-gradient(180deg, rgba(5, 8, 6, 0) 0%, rgba(5, 8, 6, 0.75) 100%);"></div>
    </div>

    <!-- Hero Content (Centered in open sky above armchairs) -->
    <div class="relative z-10 w-full max-w-5xl mx-auto px-6 sm:px-8 lg:px-12 pt-32 sm:pt-36 lg:pt-40 pb-10">
        <div class="max-w-2xl mx-auto text-center flex flex-col items-center space-y-3.5 sm:space-y-4">

            <!-- Event Identification Pill -->
            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-obsidian/75 border border-gold-accent/40 backdrop-blur-md shadow-lg">
                <span class="w-1.5 h-1.5 rounded-full bg-lime-accent animate-pulse"></span>
                <span class="font-mono text-[10px] sm:text-[11px] uppercase tracking-[0.18em] text-gold-accent font-semibold leading-none">
                    The African Executive Feature Summit 2027 · Nairobi
                </span>
            </div>

            <!-- Creative Executive H1 -->
            <h1 class="font-display font-black tracking-[-0.03em] text-white leading-[1.0] text-3xl sm:text-4xl lg:text-[2.85rem] uppercase drop-shadow-[0_4px_24px_rgba(0,0,0,0.75)]">
                WHERE AFRICA&rsquo;S<br>
                DECISION-MAKERS <span class="text-lime-kinetic">CONVERGE.</span>
            </h1>

            <!-- Narrative Paragraph -->
            <p class="text-slate-200 text-sm sm:text-base leading-relaxed font-normal max-w-xl drop-shadow-[0_2px_10px_rgba(0,0,0,0.85)]">
                <strong class="text-white font-semibold">The African Executive Feature Summit 2027</strong> brings together continental CEOs, sovereign capital allocators, founders, and policymakers at the JW Marriott Nairobi—turning AfCFTA ambition into cross-border enterprise.
            </p>

            <!-- Dual CTAs -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 pt-1">
                <a href="#about" class="px-6 py-3.5 rounded-full bg-lime-accent hover:bg-lime-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center shadow-[0_0_24px_rgba(163,230,53,0.35)] hover:shadow-lime-accent/50 transition-all duration-300 flex items-center justify-center gap-2 group">
                    <span>Explore Plenary Agenda</span>
                    <i data-lucide="arrow-down" class="w-4 h-4 group-hover:translate-y-0.5 transition-transform"></i>
                </a>
                <a href="#partnerships" class="open-partner-modal-btn px-6 py-3.5 rounded-full bg-obsidian/75 hover:bg-obsidian text-white border border-white/25 hover:border-lime-accent/60 text-xs font-bold uppercase tracking-widest text-center backdrop-blur-md transition-all duration-300 flex items-center justify-center gap-2 group">
                    <span>Request VIP Delegation</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4 group-hover:translate-x-0.5 transition-transform"></i>
                </a>
            </div>

            <!-- Compact Event Coordinates -->
            <div class="pt-1 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[10px] font-mono uppercase tracking-widest text-slate-300">
                <span class="flex items-center gap-1.5"><span class="w-1 h-1 rounded-full bg-lime-accent"></span>54 Nations</span>
                <span class="flex items-center gap-1.5"><span class="w-1 h-1 rounded-full bg-gold-accent"></span>500+ Executives</span>
                <span class="flex items-center gap-1.5"><span class="w-1 h-1 rounded-full bg-lime-accent"></span>JW Marriott Nairobi</span>
            </div>

        </div>
    </div>

</section>

<!-- =========================================================================
     02. SECTION 2: ABOUT THE SUMMIT
     From Conversation to Continental Scale
     ========================================================================= -->
<section id="about" class="relative py-24 sm:py-32 bg-white overflow-hidden">
    
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10 space-y-16">
        
        <!-- Section Header with Signature Concept Dash -->
        <div class="space-y-4 max-w-3xl">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold">
                // 02 The Platform
            </span>
            <h2 class="text-3xl sm:text-5xl md:text-6xl font-display font-black text-obsidian tracking-tight uppercase leading-[1.05]">
                A CONTINENTAL PLATFORM.<br>
                <span class="text-emerald-700">A SHARED VISION.</span>
            </h2>
            <div class="w-12 h-1 bg-emerald-600 rounded-full"></div>
        </div>

        <!-- Concept Grid: Minimal Editorial + Striking Stage Visual -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            
            <!-- Left: Punchy Core Purpose (6 cols) -->
            <div class="lg:col-span-6 space-y-6 text-slate-700">
                <p class="text-xl sm:text-2xl font-display font-bold text-obsidian leading-snug">
                    The African Executive Feature Summit is a distinguished continental leadership and business platform designed to bring together influential voices from across Africa's corporate, entrepreneurial, institutional and innovation ecosystems.
                </p>

                <p class="text-sm sm:text-base font-normal text-slate-600 leading-relaxed">
                    Our ambition extends beyond an annual gathering. We envision an enduring continental platform that encourages continuous engagement, celebrates African enterprise, and creates structured opportunities for high-impact partnerships.
                </p>

                <!-- The 6 Pillars of Audience in Minimalist Pill Grid -->
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <span class="font-mono text-xs uppercase tracking-widest text-emerald-700 block font-semibold">
                        Who Gathers:
                    </span>
                    <div class="flex flex-wrap gap-2 text-xs font-mono">
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">CEOs & Executives</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">Founders & Entrepreneurs</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">Investors & DFIs</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">Policymakers</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">Innovators</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700">Influential Leaders</span>
                    </div>
                </div>
            </div>

            <!-- Right: Stage Visual with Architectural Clean Frame (6 cols) -->
            <div class="lg:col-span-6">
                <div class="relative rounded-2xl overflow-hidden border border-slate-200 shadow-2xl bg-black group">
                    <img src="<?= url('/assets/images/summit-main-stage.jpg') ?>"
                         alt="The African Executive Feature Summit Plenary Stage"
                         class="w-full h-[360px] sm:h-[440px] object-cover object-center transition-transform duration-700 ease-out group-hover:scale-105"
                         loading="lazy"
                         width="1200"
                         height="800">
                    
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                    
                    <!-- Clean Caption Overlay -->
                    <div class="absolute bottom-5 left-5 right-5 p-3.5 rounded-xl bg-obsidian/85 backdrop-blur-md border border-white/10 flex items-center justify-between text-xs font-mono">
                        <span class="text-white font-medium">Grand Plenary Chamber</span>
                        <span class="text-lime-kinetic font-semibold">Nairobi Plenary</span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- =========================================================================
     03. SECTION 3: THE CONVERSATIONS SHAPING AFRICA
     Clean, Immediate, Intellectual Layout
     ========================================================================= -->
<section id="conversations" class="relative py-24 sm:py-32 bg-obsidian border-t border-white/5 overflow-hidden">
    
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10 space-y-16">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 border-b border-white/10 pb-8">
            <div class="space-y-3 max-w-2xl">
                <span class="font-mono text-xs text-lime-kinetic uppercase tracking-widest block font-semibold">
                    // 03 The Agenda
                </span>
                <h2 class="text-3xl sm:text-5xl font-display font-black text-white tracking-tight uppercase">
                    THE CONVERSATIONS<br>
                    <span class="text-lime-kinetic">SHAPING AFRICA.</span>
                </h2>
                <div class="w-12 h-1 bg-lime-accent rounded-full"></div>
            </div>
            <p class="text-xs sm:text-sm font-mono text-slate-400 max-w-sm leading-relaxed">
                Six structured dialogue pillars addressing the economic, institutional, and frontier technology frontiers of continental commerce.
            </p>
        </div>

        <!-- 6 Agendas in Minimalist Horizontal Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
            <!-- 01 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">01 // Governance</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Leadership, Governance & Institutional Excellence
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Corporate governance, sovereign institutional strength, board accountability, and ethical stewardship.
                </p>
            </div>

            <!-- 02 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">02 // Enterprise</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Investment, Enterprise & Economic Transformation
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Cross-border capital deployment, private equity syndication, domestic value addition, and scaling pan-African champions.
                </p>
            </div>

            <!-- 03 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">03 // Frontier</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Technology, Artificial Intelligence & Innovation
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Frontier AI adoption, fintech infrastructure, sovereign cloud stacks, and digital transformation across African industries.
                </p>
            </div>

            <!-- 04 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">04 // Trade</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Infrastructure, Trade & Industrialisation
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Unlocking AfCFTA trade corridors, regional energy infrastructure, logistics connectivity, and localized manufacturing.
                </p>
            </div>

            <!-- 05 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">05 // Culture</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Africa's Creative Economy
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Monetising intellectual property, digital content, fashion, music, and media to build globally resonant African brands.
                </p>
            </div>

            <!-- 06 -->
            <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 hover:border-lime-accent/40 transition-all duration-300 space-y-3 group">
                <span class="font-mono text-xs text-lime-kinetic font-semibold">06 // Sustainability</span>
                <h3 class="text-lg sm:text-xl font-display font-bold text-white group-hover:text-lime-kinetic transition-colors">
                    Sustainable Development & Social Impact
                </h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">
                    Aligning commercial growth with climate resilience, human capital development, and intergenerational prosperity.
                </p>
            </div>

        </div>

    </div>
</section>

<!-- =========================================================================
     04. SECTION 4: THE PEOPLE IN THE ROOM
     Where Africa's Decision-Makers Meet
     ========================================================================= -->
<section id="people" class="relative py-24 sm:py-32 bg-white border-t border-slate-200 overflow-hidden">
    
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10 space-y-16">
        
        <div class="space-y-4 max-w-3xl">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold">
                // 04 The Assembly
            </span>
            <h2 class="text-3xl sm:text-5xl font-display font-black text-obsidian tracking-tight uppercase leading-[1.05]">
                WHERE AFRICA'S<br>
                <span class="text-emerald-700">DECISION-MAKERS MEET.</span>
            </h2>
            <div class="w-12 h-1 bg-emerald-600 rounded-full"></div>
            <p class="text-slate-600 text-sm sm:text-base font-normal leading-relaxed pt-1">
                The individuals and institutions with the balance sheets, capital mandate, and authority to shape continental direction.
            </p>
        </div>

        <!-- 6 Audience Categories in Concise Minimal Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-xs font-mono">
            
            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">01 // Corporate Leadership</span>
                <h3 class="text-base font-display font-bold text-obsidian">Corporate Executives & Board Members</h3>
                <p class="text-slate-600 font-normal leading-relaxed">CEOs, Managing Directors, and Board Chairs steering enterprise scale.</p>
            </div>

            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">02 // High-Growth Enterprise</span>
                <h3 class="text-base font-display font-bold text-obsidian">Founders & Scale-Up Leaders</h3>
                <p class="text-slate-600 font-normal leading-relaxed">Visionaries building high-growth enterprises and regional champions.</p>
            </div>

            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">03 // Capital Allocators</span>
                <h3 class="text-base font-display font-bold text-obsidian">Investors & DFIs</h3>
                <p class="text-slate-600 font-normal leading-relaxed">Private equity partners, sovereign wealth funds, and multilateral banks.</p>
            </div>

            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">04 // Policy Levers</span>
                <h3 class="text-base font-display font-bold text-obsidian">Government & Regional Representatives</h3>
                <p class="text-slate-600 font-normal leading-relaxed">Ministers, regulators, and AfCFTA institutional leadership.</p>
            </div>

            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">05 // Private Sector Advocacy</span>
                <h3 class="text-base font-display font-bold text-obsidian">Industry Associations & Chambers</h3>
                <p class="text-slate-600 font-normal leading-relaxed">Commercial federations and bilateral business councils.</p>
            </div>

            <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500/40 transition-colors space-y-2">
                <span class="text-emerald-700 font-semibold block">06 // Continental Voice</span>
                <h3 class="text-base font-display font-bold text-obsidian">Media & Thought Leaders</h3>
                <p class="text-slate-600 font-normal leading-relaxed">Editors, economic analysts, and influential narrative architects.</p>
            </div>

        </div>

        <p class="text-center font-mono text-xs text-slate-500">
            Know an exceptional voice for the plenary?
            <a href="<?= url('/speaker-nominations') ?>" class="inline-flex items-center gap-1 text-emerald-700 font-bold hover:text-emerald-600 transition-colors">Nominate a speaker <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
        </p>

    </div>
</section>

<!-- =========================================================================
     05. SECTION 5: THE SUMMIT EXPERIENCE
     High-Yield Curation
     ========================================================================= -->
<section id="experience" class="relative py-24 sm:py-32 bg-obsidian border-t border-white/5 overflow-hidden">
    
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10 space-y-16">
        
        <div class="space-y-4 max-w-3xl">
            <span class="font-mono text-xs text-lime-kinetic uppercase tracking-widest block font-semibold">
                // 05 The Experience
            </span>
            <h2 class="text-3xl sm:text-5xl font-display font-black text-white tracking-tight uppercase leading-[1.05]">
                THE SUMMIT<br>
                <span class="text-lime-kinetic">EXPERIENCE.</span>
            </h2>
            <div class="w-12 h-1 bg-lime-accent rounded-full"></div>
            <p class="text-slate-300 text-sm sm:text-base font-light leading-relaxed pt-1">
                An intentionally choreographed environment focused on high-yield dialogue, substantive deal flow, and enduring institutional relationships.
            </p>
        </div>

        <!-- 7 Experience Pillars in Minimal Linear Track -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs font-mono">
            
            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">01 // Plenary</span>
                <h3 class="text-sm font-display font-bold text-white">Opening Ceremony & Keynotes</h3>
                <p class="text-slate-400 font-light leading-relaxed">Framing high-stakes perspectives on continental direction.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">02 // Dialogue</span>
                <h3 class="text-sm font-display font-bold text-white">Executive Panel Discussions</h3>
                <p class="text-slate-400 font-light leading-relaxed">Confronting structural challenges and dissecting market opportunities.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">03 // Deep Dive</span>
                <h3 class="text-sm font-display font-bold text-white">Moderated Industry Forums</h3>
                <p class="text-slate-400 font-light leading-relaxed">Sectoral deep dives addressing bottlenecks and synergies.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">04 // Intimate</span>
                <h3 class="text-sm font-display font-bold text-white">Fireside Conversations</h3>
                <p class="text-slate-400 font-light leading-relaxed">Candid, unfiltered dialogues with trailblazing executives.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">05 // Deal Flow</span>
                <h3 class="text-sm font-display font-bold text-white">Executive Networking</h3>
                <p class="text-slate-400 font-light leading-relaxed">Bespoke bilateral introductions connecting capital with opportunity.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2">
                <span class="text-lime-kinetic font-bold">06 // Honour</span>
                <h3 class="text-sm font-display font-bold text-white">Recognition of Leadership</h3>
                <p class="text-slate-400 font-light leading-relaxed">Celebrating exemplary contributions to African enterprise.</p>
            </div>

            <div class="p-5 rounded-xl bg-white/[0.02] border border-white/10 space-y-2 sm:col-span-2 lg:col-span-2">
                <span class="text-lime-kinetic font-bold">07 // Fellowship</span>
                <h3 class="text-sm font-display font-bold text-white">Executive Networking Cocktail</h3>
                <p class="text-slate-400 font-light leading-relaxed">An exclusive evening reception for unstructured relationship building.</p>
            </div>

        </div>

    </div>
</section>

<!-- =========================================================================
     AWARDS TEASER: AFRICAN EXCELLENCE AWARDS 2027
     ========================================================================= -->
<section id="awards-teaser" class="relative py-20 sm:py-24 bg-white border-t border-slate-200 overflow-hidden">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10">
        <div class="rounded-3xl bg-obsidian border border-gold-accent/25 p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center gap-8 justify-between overflow-hidden relative">
            <div class="absolute -top-20 right-0 w-[380px] h-[260px] bg-gold-accent/10 blur-[100px] rounded-full pointer-events-none" aria-hidden="true"></div>
            <div class="relative space-y-4 max-w-2xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-accent/10 border border-gold-accent/40 text-gold-accent font-mono text-[10px] uppercase tracking-widest font-bold">
                    <i data-lucide="trophy" class="w-3.5 h-3.5"></i> African Excellence Awards 2027
                </span>
                <h2 class="text-3xl sm:text-4xl font-display font-black text-white tracking-tight uppercase leading-[1.05]">
                    CHAMPION AFRICA&rsquo;S<br><span class="text-gold-accent">FINEST LEADERS.</span>
                </h2>
                <p class="text-slate-300 text-sm sm:text-base leading-relaxed font-light">
                    Nominate the CEO, founder or institution setting the continental standard &mdash; and vote for this year&rsquo;s shortlist. Winners are revealed at the African Excellence Gala in Nairobi.
                </p>
            </div>
            <div class="relative flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0 w-full lg:w-auto">
                <a href="<?= url('/awards#nominate') ?>" class="px-7 py-4 rounded-full bg-gold-accent hover:bg-gold-hover text-obsidian text-xs font-bold uppercase tracking-widest text-center transition-all inline-flex items-center justify-center gap-2">
                    <span>Nominate a Leader</span><i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </a>
                <a href="<?= url('/awards#vote') ?>" class="px-7 py-4 rounded-full bg-white/[0.06] hover:bg-white/10 border border-white/20 text-white text-xs font-bold uppercase tracking-widest text-center transition-all inline-flex items-center justify-center gap-2">
                    <span>View the Vote</span><i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================================
     06. SECTION 6: PARTNER WITH THE SUMMIT
     Strategic Institutional Alignment
     ========================================================================= -->
<section id="partnerships" class="relative py-24 sm:py-32 bg-white border-t border-slate-200 overflow-hidden">
    
    <div class="max-w-7xl mx-auto px-6 sm:px-8 md:px-12 relative z-10 space-y-16">
        
        <!-- Section Header -->
        <div class="space-y-4 max-w-3xl">
            <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold">
                // 06 Institutional Partnership
            </span>
            <h2 class="text-3xl sm:text-5xl md:text-6xl font-display font-black text-obsidian tracking-tight uppercase leading-[1.05]">
                BE PART OF SHAPING<br>
                <span class="text-emerald-700">AFRICA'S FUTURE.</span>
            </h2>
            <div class="w-12 h-1 bg-emerald-600 rounded-full"></div>
            <p class="text-slate-600 text-sm sm:text-base font-normal leading-relaxed pt-1">
                We invite forward-thinking brands, corporations, and institutions to align with a continental platform committed to leadership, innovation, and economic transformation.
            </p>
        </div>

        <!-- 7 Value Dimensions (Concise Minimalist Tags) -->
        <div class="space-y-4">
            <span class="font-mono text-xs uppercase tracking-widest text-emerald-700 font-semibold block">
                Partnership Dimensions:
            </span>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 text-xs font-mono">
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">01.</span> Brand Positioning
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">02.</span> Executive Engagement
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">03.</span> Thought Leadership
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">04.</span> Business Networking
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">05.</span> Brand Visibility
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="text-emerald-700 font-semibold">06.</span> Content & Storytelling
                </div>
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 sm:col-span-2 lg:col-span-2">
                    <span class="text-emerald-700 font-semibold">07.</span> Long-Term Association
                </div>
            </div>
        </div>

        <!-- Partnership Categories & Clear Action -->
        <div class="p-8 sm:p-10 rounded-2xl bg-slate-50 border border-slate-200 space-y-6">
            <div class="space-y-1">
                <span class="font-mono text-xs text-emerald-700 uppercase tracking-widest block font-semibold">Categories</span>
                <h3 class="text-2xl font-display font-bold text-obsidian">Official Partnership Registry</h3>
            </div>

            <!-- Categories pills -->
            <div class="flex flex-wrap gap-2 text-xs font-mono text-slate-700">
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Title Sponsor Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Platinum Strategic Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Gold Corporate Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Silver Corporate Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Banking Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Technology Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Airline Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Media Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Knowledge Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Official Hospitality Partner</span>
                <span class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">Strategic Institutional Partner</span>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <p class="text-xs font-mono text-slate-600">
                    Arrangements are tailored to each organisation's strategic mandate.
                </p>
                <button type="button" class="open-partner-modal-btn px-8 py-4 rounded-full bg-lime-accent hover:bg-lime-hover text-obsidian font-mono font-bold text-xs uppercase tracking-widest transition-all duration-300 shadow-xl shadow-lime-accent/15 flex items-center gap-2">
                    <span>EXPLORE PARTNERSHIP OPPORTUNITIES</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

    </div>
</section>

<!-- =========================================================================
     07. SECTION 7: FINAL CALL TO ACTION
     Africa's Future is a Shared Responsibility
     ========================================================================= -->
<section id="contact" class="relative py-28 sm:py-36 bg-obsidian border-t border-white/5 overflow-hidden">
    
    <div class="max-w-4xl mx-auto px-6 sm:px-8 text-center relative z-10 space-y-8">
        
        <div class="space-y-4">
            <span class="font-mono text-xs text-lime-kinetic uppercase tracking-widest block font-semibold">
                // 07 The Mandate
            </span>
            <h2 class="text-3xl sm:text-5xl md:text-6xl font-display font-black text-white tracking-tight uppercase leading-[1.05]">
                AFRICA'S FUTURE IS A<br>
                <span class="text-lime-kinetic">
                    SHARED RESPONSIBILITY.
                </span>
            </h2>
            <div class="w-12 h-1 bg-lime-accent rounded-full mx-auto"></div>
        </div>

        <p class="text-lg sm:text-xl text-slate-300 font-normal leading-relaxed max-w-2xl mx-auto">
            "Let us bring Africa's influential minds into one room to shape the conversations, connections and opportunities that define its future."
        </p>

        <!-- Direct Contact Buttons -->
        <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4 font-mono text-xs">
            <a href="mailto:partner@taef.africa" class="w-full sm:w-auto px-8 py-4 rounded-full bg-lime-accent hover:bg-lime-kinetic text-black font-bold uppercase tracking-widest transition-all duration-300 flex items-center justify-center gap-2.5 shadow-xl shadow-lime-accent/20">
                <i data-lucide="mail" class="w-4 h-4"></i>
                <span>partner@taef.africa</span>
            </a>

            <button type="button" class="open-partner-modal-btn w-full sm:w-auto px-8 py-4 rounded-full bg-white/5 hover:bg-white/10 text-white border border-white/15 hover:border-lime-accent/50 transition-all duration-300 flex items-center justify-center gap-2.5 backdrop-blur-md uppercase tracking-widest">
                <span>Request Partnership Dossier</span>
                <i data-lucide="file-text" class="w-4 h-4 text-lime-accent"></i>
            </button>
        </div>

        <div class="pt-2 font-mono text-xs text-slate-500">
            <span>Direct Secretariat Line: </span>
            <a href="mailto:partner@taef.africa" class="text-slate-400 hover:text-lime-accent transition-colors">partner@taef.africa</a>
            <span class="mx-2 text-slate-700">|</span>
            <span>+254 704 245887</span>
        </div>

    </div>

</section>
