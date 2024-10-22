<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description" content="Build scalable dApps on a UTXO-based, EVM-compatible platform. Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community today.">
    <title inertia>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Major+Mono+Display&family=Montserrat:wght@200..800&display=swap"
        rel="stylesheet">


     <link rel="icon" href="/logo-icon-red.svg" type="image/svg">
    <!-- Scripts -->
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased text-white {{ request()->routeIs('rep.badge') ? 'bg-transparent' : 'bg-[#1B1B1B]' }}">
    @inertia
</body>
@inertia
</body>
</html>
