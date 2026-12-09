@props(['subtitle' => 'Smart Hotspot System'])

<div {{ $attributes->class(['inline-flex items-center gap-4']) }}>
    <div class="relative flex h-16 w-16 md:h-24 md:w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl p-1 nb-logo-container">
        <img
            src="{{ asset('images/Nadi bayang.png') }}"
            alt="Nadi Bayang"
            class="h-14 w-14 md:h-20 md:w-20 object-contain shrink-0 nb-logo-img"
        >
    </div>
    <div class="leading-tight">
        <div class="font-display text-xl sm:text-2xl uppercase tracking-[0.08em] text-slate-900 dark:text-nadi-bone">
            Nadi <span class="text-nadi-moss dark:text-nadi-acid">Bayang</span>
        </div>
        <div class="font-mono text-[10px] sm:text-xs uppercase tracking-[0.18em] text-slate-500 dark:text-nadi-fog">
            {{ $subtitle }}
        </div>
    </div>
</div>
