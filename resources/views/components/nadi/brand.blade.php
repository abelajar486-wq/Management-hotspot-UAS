@props(['subtitle' => 'Smart Hotspot System'])

<div {{ $attributes->class(['inline-flex items-center gap-3']) }}>
    <div class="relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-900/15 bg-nadi-ink text-nadi-acid shadow-lg dark:border-nadi-acid/40 dark:bg-nadi-panel">
        <img
            src="{{ asset('images/animals/kelelawar.png') }}"
            alt="Nadi Bayang"
            class="hidden h-7 w-7 object-contain dark:block"
        >
        <img
            src="{{ asset('images/animals/elang.png') }}"
            alt="Nadi Bayang"
            class="block h-8 w-8 object-contain dark:hidden"
        >
        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-nadi-ink bg-nadi-acid"></span>
    </div>
    <div class="leading-tight">
        <div class="font-display text-xl uppercase tracking-[0.08em] text-slate-900 dark:text-nadi-bone">
            Nadi <span class="text-nadi-moss dark:text-nadi-acid">Bayang</span>
        </div>
        <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500 dark:text-nadi-fog">
            {{ $subtitle }}
        </div>
    </div>
</div>
