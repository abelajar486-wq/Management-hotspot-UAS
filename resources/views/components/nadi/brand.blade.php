@props(['subtitle' => 'Smart Hotspot System'])

<div {{ $attributes->class(['inline-flex items-center gap-3']) }}>
    <div class="relative flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border p-1 nb-logo-container">
        <img
            src="{{ asset('images/Nadi bayang.png') }}"
            alt="Nadi Bayang"
            class="h-9 w-9 sm:h-10 sm:w-10 object-contain nb-logo-img"
        >
        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-nadi-ink bg-nadi-acid dark:border-nadi-acid dark:bg-nadi-acid"></span>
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
