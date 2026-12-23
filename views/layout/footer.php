<?php
/**
 * Master Footer Layout
 * The African Executive Feature Summit 2027
 * Clean Minimalist Executive Design System
 */

$config = $config ?? (require __DIR__ . '/../../config/app.php');
?>
    <!-- Subtle African Geometric Accent Divider -->
    <div class="w-full h-1 bg-gradient-to-r from-transparent via-lime-accent/30 to-transparent"></div>

    <!-- Executive Footer -->
    <footer class="w-full bg-[#030604] border-t border-white/5 pt-16 pb-12 text-slate-muted relative overflow-hidden">
        <!-- Ambient Background Bloom -->
        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[700px] h-[260px] bg-emerald-950/20 blur-[130px] pointer-events-none -z-10"></div>

        <div class="max-w-7xl mx-auto px-6 sm:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/5 items-start">
                
                <!-- Brand & Narrative (6 cols) -->
                <div class="lg:col-span-6 space-y-4">
                    <a href="<?= url('/') ?>" class="inline-block group focus:outline-none" aria-label="Summit Home">
                        <img src="<?= url('/assets/images/summit-logo.png') ?>" alt="The African Executive Feature Summit 2027" class="h-10 md:h-12 w-auto object-contain transition-transform group-hover:scale-105">
                    </a>
                    <p class="text-xs sm:text-sm text-slate-muted leading-relaxed max-w-lg font-light">
                        A meeting point for Africa's most transformative leaders—creating a space for shared ideas, meaningful connections, and collective conversations towards shaping Africa's economic advancement.
                    </p>
                    <div class="pt-2 flex items-center gap-2 font-mono text-xs text-lime-kinetic">
                        <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                        <a href="mailto:partner@taef.africa" class="hover:underline">partner@taef.africa</a>
                    </div>
                </div>

                <!-- Navigation Anchors (3 cols) -->
                <div class="lg:col-span-3 space-y-3 font-mono text-xs">
                    <h3 class="text-white uppercase tracking-widest font-semibold">Summit Platform</h3>
                    <ul class="space-y-2 text-slate-400">
                        <li>
                            <a href="<?= url('/#about') ?>" class="hover:text-lime-kinetic transition-colors flex items-center gap-1.5">
                                <span class="text-lime-accent/60">/</span> About the Summit
                            </a>
                        </li>
                        <li>
                            <a href="<?= url('/#conversations') ?>" class="hover:text-lime-kinetic transition-colors flex items-center gap-1.5">
                                <span class="text-lime-accent/60">/</span> The Conversations
                            </a>
                        </li>
                        <li>
                            <a href="<?= url('/#people') ?>" class="hover:text-lime-kinetic transition-colors flex items-center gap-1.5">
                                <span class="text-lime-accent/60">/</span> The People in the Room
                            </a>
                        </li>
                        <li>
                            <a href="<?= url('/awards') ?>" class="hover:text-gold-accent transition-colors flex items-center gap-1.5">
                                <span class="text-gold-accent/70">/</span> African Excellence Awards
                            </a>
                        </li>
                        <li>
                            <a href="<?= url('/#experience') ?>" class="hover:text-lime-kinetic transition-colors flex items-center gap-1.5">
                                <span class="text-lime-accent/60">/</span> The Summit Experience
                            </a>
                        </li>
                        <li>
                            <a href="<?= url('/#partnerships') ?>" class="hover:text-lime-kinetic transition-colors flex items-center gap-1.5">
                                <span class="text-lime-accent/60">/</span> Strategic Partnerships
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Secretariat Concierge (3 cols) -->
                <div class="lg:col-span-3 space-y-3 font-mono text-xs">
                    <h3 class="text-white uppercase tracking-widest font-semibold">Secretariat Inquiries</h3>
                    <p class="text-slate-400 font-light leading-relaxed">
                        For institutional partnerships, bilateral delegations, and strategic inquiries:
                    </p>
                    <div class="space-y-2 pt-1 text-slate-300">
                        <div class="flex items-center gap-2">
                            <i data-lucide="mail" class="w-3.5 h-3.5 text-lime-kinetic"></i>
                            <a href="mailto:partner@taef.africa" class="hover:text-white transition-colors">partner@taef.africa</a>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i>
                            <span>+254 704 245887</span>
                        </div>
                    </div>
                    <div class="pt-3">
                        <button type="button" class="open-partner-modal-btn text-lime-kinetic hover:underline flex items-center gap-1 text-[11px] font-semibold">
                            <span>Open Partnership Dossier Request</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Bottom Sub-Footer -->
            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs font-mono text-slate-500">
                <div class="text-center sm:text-left">
                    &copy; 2027 The African Executive Feature Summit. All Rights Reserved.
                </div>
                <div class="text-center sm:text-right flex items-center gap-1">
                    <span>Powered by</span>
                    <a href="https://veenafrica.com" target="_blank" rel="noopener noreferrer" class="text-lime-kinetic hover:underline font-medium">
                        Veen Africa
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- =========================================================================
         PARTNERSHIP INQUIRY & DOSSIER MODAL
         High-prestige modal dialogue for institutional partner enquiries
         ========================================================================= -->
    <div id="partnership-modal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="relative w-full max-w-xl rounded-2xl bg-[#090e0b] border border-white/10 shadow-2xl p-6 sm:p-8 space-y-6 max-h-[90vh] overflow-y-auto">
            
            <!-- Close Button -->
            <button id="close-partner-modal-btn" type="button" class="absolute top-5 right-5 text-slate-400 hover:text-white p-2 rounded-lg hover:bg-white/5 transition-colors focus:outline-none" aria-label="Close dialog">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <!-- Header -->
            <div class="space-y-2">
                <span class="inline-block px-3 py-1 rounded-full bg-lime-subtle border border-lime-accent/30 text-lime-kinetic font-mono text-[11px] uppercase tracking-widest font-semibold">
                    Institutional Alignment
                </span>
                <h3 id="modal-title" class="text-2xl sm:text-3xl font-display text-white font-bold tracking-tight leading-tight">
                    Partner With The Summit
                </h3>
                <p class="text-xs sm:text-sm text-slate-400 leading-relaxed font-light">
                    Submit your enterprise credentials to receive the comprehensive Executive Partnership Dossier and schedule a confidential engagement with the Secretariat.
                </p>
            </div>

            <!-- Form -->
            <form id="partnership-inquiry-form" class="space-y-4 text-xs font-mono">
                <div class="space-y-1">
                    <label for="partner-company" class="block text-slate-300 uppercase tracking-wider">Enterprise / Organisation <span class="text-lime-kinetic">*</span></label>
                    <input type="text" id="partner-company" name="company" required placeholder="e.g. Pan-African Commercial Bank" class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent transition-colors">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="partner-name" class="block text-slate-300 uppercase tracking-wider">Executive Contact Name <span class="text-lime-kinetic">*</span></label>
                        <input type="text" id="partner-name" name="contact_name" required placeholder="Full Name & Title" class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent transition-colors">
                    </div>
                    <div class="space-y-1">
                        <label for="partner-email" class="block text-slate-300 uppercase tracking-wider">Corporate Email <span class="text-lime-kinetic">*</span></label>
                        <input type="email" id="partner-email" name="email" required placeholder="executive@enterprise.com" class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="partner-phone" class="block text-slate-300 uppercase tracking-wider">Direct Telephone</label>
                        <input type="tel" id="partner-phone" name="phone" placeholder="+254 700 000 000" class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent transition-colors">
                    </div>
                    <div class="space-y-1">
                        <label for="partner-tier" class="block text-slate-300 uppercase tracking-wider">Preferred Category</label>
                        <select id="partner-tier" name="tier_interest" class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white focus:outline-none focus:border-lime-accent transition-colors">
                            <option value="Title Sponsor Partner">Title Sponsor Partner</option>
                            <option value="Platinum Strategic Partner">Platinum Strategic Partner</option>
                            <option value="Gold Corporate Partner">Gold Corporate Partner</option>
                            <option value="Silver Corporate Partner">Silver Corporate Partner</option>
                            <option value="Official Banking Partner">Official Banking Partner</option>
                            <option value="Official Technology & Innovation Partner">Official Technology & Innovation Partner</option>
                            <option value="Official Airline Partner">Official Airline Partner</option>
                            <option value="Official Media Partner">Official Media Partner</option>
                            <option value="Official Knowledge & Advisory Partner">Official Knowledge & Advisory Partner</option>
                            <option value="Official Hospitality Partner">Official Hospitality Partner</option>
                            <option value="Strategic Institutional & Development Partner">Strategic Institutional & Development Partner</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="partner-message" class="block text-slate-300 uppercase tracking-wider">Institutional Objectives / Specific Areas of Focus</label>
                    <textarea id="partner-message" name="message" rows="3" placeholder="Briefly outline your organisation's strategic goals or thematic interests for the summit..." class="w-full px-4 py-3 rounded-lg bg-black/60 border border-white/10 text-white placeholder-slate-600 focus:outline-none focus:border-lime-accent transition-colors resize-none"></textarea>
                </div>

                <div id="partner-form-feedback" class="hidden p-3 rounded-lg text-xs font-mono"></div>

                <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <span class="text-[11px] text-slate-500">
                        Or write directly to <a href="mailto:partner@taef.africa" class="text-lime-kinetic hover:underline">partner@taef.africa</a>
                    </span>
                    <button type="submit" id="partner-submit-btn" class="w-full sm:w-auto px-6 py-3.5 rounded-full bg-lime-accent hover:bg-lime-kinetic text-black font-mono font-bold text-xs uppercase tracking-wider transition-all duration-200 flex items-center justify-center gap-2">
                        <span>Transmit Enquiry</span>
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- GSAP & ScrollTrigger CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    <!-- Master Application Script -->
    <script src="<?= url('/assets/js/app.js') ?>"></script>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>
</html>
