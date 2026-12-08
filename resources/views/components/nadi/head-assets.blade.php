@props(['title' => null])

@php
    $defaultTheme = env('NADI_DEFAULT_THEME', 'dark') === 'light' ? 'light' : 'dark';
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $title ? $title.' — Nadi Bayang' : config('app.name', 'Nadi Bayang') }}</title>

<link rel="icon" href="{{ asset('images/Nadi bayang.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('images/Nadi bayang.png') }}">

<script>
    (function () {
        var key = 'nadi-bayang-theme';
        var fallback = @js($defaultTheme);
        var theme = fallback;
        try {
            var stored = localStorage.getItem(key);
            if (stored === 'dark' || stored === 'light') {
                theme = stored;
            }
        } catch (e) {}
        document.documentElement.dataset.defaultTheme = fallback;
        document.documentElement.dataset.theme = theme;
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
