@props(['compact' => false])

<button
    type="button"
    x-data="{
        isDark: document.documentElement.classList.contains('dark'),
        init() {
            window.addEventListener('nadi-theme-changed', (e) => {
                this.isDark = e.detail.theme === 'dark';
            });
        },
        toggle() {
            this.isDark = window.nadiTheme.toggle() === 'dark';
        }
    }"
    @click="toggle()"
    :aria-label="isDark ? 'Peralihan ke Mode Siang (Elang)' : 'Peralihan ke Mode Gelap (Kelelawar)'"
    {{ $attributes->class([
        'inline-flex items-center gap-2 rounded-xl border border-slate-900/15 bg-white/75 px-3 py-2 text-xs font-semibold text-slate-800 shadow-sm backdrop-blur transition hover:border-slate-900/30 hover:bg-white dark:border-white/15 dark:bg-white/5 dark:text-nadi-bone dark:hover:border-nadi-acid/50 dark:hover:bg-white/10',
    ]) }}
>
    {{-- Ikon Mode Gelap (Kelelawar / Bulan) --}}
    <span x-show="isDark" class="inline-flex items-center gap-2">
        <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-nadi-acid/15 text-nadi-acid">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 3a9 9 0 1 0 9 9c0-.46-.04-.92-.1-1.36a5.389 5.389 0 0 1-4.4 2.26 5.403 5.403 0 0 1-3.14-9.8c-.44-.06-.9-.1-1.36-.1Z"/>
            </svg>
        </span>
        @unless($compact)
            <span class="font-mono uppercase tracking-[0.12em]">Gelap · Kelelawar</span>
        @endunless
    </span>

    {{-- Ikon Mode Siang (Elang / Matahari) --}}
    <span x-show="!isDark" x-cloak class="inline-flex items-center gap-2">
        <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-amber-500/15 text-amber-600">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/>
            </svg>
        </span>
        @unless($compact)
            <span class="font-mono uppercase tracking-[0.12em]">Siang · Elang</span>
        @endunless
    </span>
</button>
