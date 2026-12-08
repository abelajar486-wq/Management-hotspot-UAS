@props(['local' => false])

<div
    aria-hidden="true"
    {{ $attributes->class([
        'nb-animal-layer',
        'nb-animal-layer--local' => $local,
    ]) }}
>
    {{-- Latar grid & scanline street-art tipis --}}
    <div class="nb-grid-bg absolute inset-0 opacity-70 dark:opacity-50"></div>
    <div class="nb-scanlines absolute inset-0 opacity-40 dark:opacity-60"></div>

    {{-- MODE GELAP: Kelelawar mengintai & terbang melintas --}}
    <div class="hidden dark:block absolute inset-0">
        <img
            src="{{ asset('images/animals/kelelawar.png') }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="nb-animal nb-bat nb-bat--fly w-24 sm:w-28"
            style="top: 13%; left: -12vw; --nb-duration: 32s; --nb-delay: -6s;"
        >
        <img
            src="{{ asset('images/animals/kelelawar.png') }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="nb-animal nb-bat nb-bat--fly nb-bat--fly-slow w-16 sm:w-20"
            style="top: 48%; left: -14vw; --nb-duration: 34s; --nb-delay: -19s;"
        >

        {{-- Kelelawar penjaga bertengger di sudut kanan bawah dengan cincin denyut SVG ringan --}}
        <div class="absolute bottom-6 right-6 hidden sm:flex items-center justify-center">
            <svg class="h-36 w-36 text-nadi-acid/25 animate-pulse" viewBox="0 0 120 120" fill="none">
                <circle cx="60" cy="60" r="52" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6" />
                <circle cx="60" cy="60" r="36" stroke="currentColor" stroke-width="1" stroke-opacity="0.6" />
            </svg>
            <img
                src="{{ asset('images/animals/kelelawar.png') }}"
                alt=""
                loading="lazy"
                decoding="async"
                class="nb-animal nb-bat nb-bat--perch w-28"
            >
        </div>
    </div>

    {{-- MODE SIANG: Elang melayang & mengawasi --}}
    <div class="block dark:hidden absolute inset-0">
        <img
            src="{{ asset('images/animals/elang.png') }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="nb-animal nb-eagle nb-eagle--fly w-28 sm:w-36"
            style="top: 10%; left: -14vw; --nb-duration: 44s; --nb-delay: -10s;"
        >
        <img
            src="{{ asset('images/animals/elang.png') }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="nb-animal nb-eagle nb-eagle--fly nb-eagle--fly-slow w-20 sm:w-24"
            style="top: 56%; left: -16vw; --nb-duration: 48s; --nb-delay: -26s;"
        >

        {{-- Elang pengawas di sudut kanan bawah pada mode siang --}}
        <div class="absolute bottom-4 right-5 hidden sm:flex items-center justify-center">
            <svg class="h-40 w-40 text-amber-500/20" viewBox="0 0 120 120" fill="none">
                <circle cx="60" cy="60" r="54" stroke="currentColor" stroke-width="1" stroke-dasharray="5 5" />
                <circle cx="60" cy="60" r="38" stroke="currentColor" stroke-width="1" stroke-opacity="0.55" />
            </svg>
            <img
                src="{{ asset('images/animals/elang.png') }}"
                alt=""
                loading="lazy"
                decoding="async"
                class="nb-animal nb-eagle nb-eagle--perch w-32"
            >
        </div>
    </div>
</div>
