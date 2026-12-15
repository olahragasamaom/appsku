{{-- Persistent Academy Promo Banner - Always visible, no close option --}}
@props(['fixed' => false])

<div class="{{ $fixed ? 'fixed top-0 left-0 right-0 z-[60]' : '' }} bg-gradient-to-r from-secondary-800 via-secondary-900 to-primary-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5">
        <div class="flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4">
            {{-- Message --}}
            <div class="text-center sm:text-left">
                <p class="text-sm font-medium">
                    <span class="text-amber-400 font-bold">Mau Full Source Code?</span>
                    <span class="text-white/90 ml-1">Dashboard Web + Mobile App Flutter — Join</span>
                   
                </p>
            </div>

            {{-- CTA Buttons --}}
            <div class="flex items-center gap-2">
                {{-- Join Academy --}}
                <a
                    href="https://lkppanrita.com"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-400 text-secondary-900 text-xs font-bold px-3 py-1.5 rounded-full transition-colors shadow-sm"
                >
                    Join Sekarang
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>

                {{-- Download App --}}
                
            </div>
        </div>
    </div>
</div>
