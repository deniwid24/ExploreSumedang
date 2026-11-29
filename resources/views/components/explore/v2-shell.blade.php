@props(['title', 'theme', 'home' => false, 'localFonts' => false])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#246B4A">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @unless($home || $localFonts)
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Poppins:wght@500;600;700&amp;display=swap" rel="stylesheet">
    @endunless
    @vite(['resources/css/explore.css', 'resources/css/explore-v2.css', 'resources/js/explore-v2.js'])
    @stack('page-styles')
</head>
<body @class(['es-v2', 'es-v2--'.$theme, 'es-v2--home' => $home])>
    <a class="es-skip" href="#konten">Lewati ke konten</a>
    {{ $slot }}
    @stack('page-scripts')
</body>
</html>
