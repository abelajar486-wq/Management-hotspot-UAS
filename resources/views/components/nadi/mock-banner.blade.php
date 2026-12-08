@props(['summary' => null])

@php
    $driver = $summary['driver'] ?? config('hotspot.driver', 'mock');
    $isMock = $summary['is_mock'] ?? ($driver === 'mock');
    $showBanner = config('hotspot.show_mock_banner', true);
@endphp

@if($isMock && $showBanner)
    <div class="nb-alert nb-alert--warning">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-nadi-amber" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
        </svg>
        <div class="flex-1 text-xs sm:text-sm">
            <span class="font-mono font-semibold uppercase tracking-wider text-amber-900 dark:text-nadi-amber">Mode Pratinjau UI (Mock State)</span>
            <span class="mx-1 text-slate-400">·</span>
            <span>Data sesi aktif pada tampilan ini adalah simulasi pengembangan UI, <strong>bukan data langsung router MikroTik</strong>. Siap dihubungkan melalui <code class="rounded bg-black/10 px-1.5 py-0.5 font-mono text-[11px] dark:bg-white/10">MikrotikHotspotGateway</code>.</span>
        </div>
    </div>
@elseif(! $isMock && ! ($summary['is_configured'] ?? false))
    <div class="nb-alert nb-alert--info">
        <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/>
        </svg>
        <div class="flex-1 text-xs sm:text-sm">
            <span class="font-mono font-semibold uppercase tracking-wider">Driver MikroTik Aktif (Menunggu Integrasi API)</span>
            <span class="mx-1">—</span>
            <span>{{ $summary['gateway_message'] ?? 'Lengkapi konfigurasi environment server dan implementasi API MikroTik.' }}</span>
        </div>
    </div>
@endif
