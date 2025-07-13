<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- og type tags --}}
    <meta property="og:type" content="website">
    <meta property="twitter:type" content="website">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- og description --}}
    @if(isset($page['props']['meta']['description']))
        <meta name="description" content="{{ $page['props']['meta']['description'] }}">
        <meta name="og:description" content="{{ $page['props']['meta']['description'] }}">
        <meta name="twitter:description" content="{{ $page['props']['meta']['description'] }}">
    @else
        <meta name="description"
              content="Build scalable dApps on a UTXO-based, EVM-compatible platform. Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community today.">
        <meta name="og:description"
              content="Build scalable dApps on a UTXO-based, EVM-compatible platform. Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community today.">
        <meta name="twitter:description"
              content="Build scalable dApps on a UTXO-based, EVM-compatible platform. Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community today.">
    @endif

    {{-- og image --}}
    @if(isset($page['props']['meta']['og:image']))
        <meta property="og:image" content="{{ $page['props']['meta']['og:image'] }}">
        <meta property="twitter:image" content="{{ $page['props']['meta']['og:image'] }}">
    @endif

    {{-- og host and domain --}}
    @if(isset($page['props']['meta']['og:url']))
        <meta property="og:url" content="{{ $page['props']['meta']['og:url'] }}">
        <meta property="twitter:url" content="{{ $page['props']['meta']['og:url'] }}">
        <meta property="twitter:domain"
              content="{{ parse_url($page['props']['meta']['og:url'], PHP_URL_HOST) ?? $page['props']['meta']['og:url'] }}">
    @endif

    {{-- preload title on server if 'title' passed as inertia prop. Otherwise, continue previous behavior --}}
    @if(isset($page['props']['title']) )
        <title>{{ $page['props']['title'] }}</title>
        <meta property="og:title" content="{{ $page['props']['title'] }}">
        <meta property="twitter:title" content="{{ $page['props']['title'] }}">
    @else
        <title inertia>{{config('app.name', 'Laravel') }}</title>
        <meta property="og:title" content="{{config('app.name', 'Laravel') }}">
        <meta property="twitter:title" content="{{config('app.name', 'Laravel') }}">
    @endif

    <link rel="icon" href="/logo-icon-red.svg" type="image/svg">
    <link href="{{ asset('storage/css/category-colors.css') }}" rel="stylesheet">
    {{--    <link href="{{ asset('storage/css/videojs.min.css') }}" rel="stylesheet" type="text/css" />--}}

    <!-- OAuth + WalletConnect Coexistence Script - MUST run before any other JS -->
    <script>
        // 1. Check for server-side captured OAuth URL and store in localStorage
        (function() {
            @if(session('url.intended'))
                const serverIntendedUrl = @json(session('url.intended'));
                if (!localStorage.getItem('intendedRedirect') && serverIntendedUrl.includes('/oauth/authorize')) {
                    localStorage.setItem('intendedRedirect', serverIntendedUrl);
                    console.log('🔒 OAuth URL remembered from Laravel intended:', serverIntendedUrl);
                }
            @endif
            
            // Also check current URL for OAuth paths
            console.log('🔍 Early OAuth check:', {
                pathname: location.pathname,
                href: location.href,
                isOAuth: location.pathname.startsWith('/oauth'),
                hasExisting: !!localStorage.getItem('intendedRedirect')
            });
            
            if (!localStorage.getItem('intendedRedirect') && location.pathname.startsWith('/oauth')) {
                localStorage.setItem('intendedRedirect', location.href);
                console.log('🔒 OAuth URL remembered early:', location.href);
            }
        })();
        
        // 2. Handle WalletConnect /?connect=true override
        (function() {
            const url = new URL(location.href);
            const intended = localStorage.getItem('intendedRedirect');
            if (url.searchParams.get('connect') === 'true' && intended) {
                console.log('🔄 WalletConnect override detected, restoring OAuth URL:', intended);
                localStorage.removeItem('intendedRedirect');
                url.searchParams.delete('connect');
                location.replace(intended);
            }
        })();
    </script>

    <!-- Scripts -->
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
    {{--      <script src="{{ asset('js/video.min.js') }}"></script>--}}
    {{--    <script src="{{ asset('js/nuevo.min.js') }}"></script>--}}
</head>
<body
    class="font-sans antialiased text-white {{ request()->routeIs('rep.badge') ? 'bg-transparent' : 'bg-[#1B1B1B]' }}">
@inertia
</body>
{{-- @inertia --}}
@if(env('APP_ENV') === 'production')
    <script>
        var _paq = window._paq = window._paq || [];
        /* tracker methods like "setCustomDimension" should be called before "trackPageView" */
        _paq.push(["setDocumentTitle", document.domain + "/" + document.title]);
        _paq.push(['setUserId', {{ auth()->user()->id ?? 0 }}]);
        _paq.push(["setCookieDomain", "*.apexfusion.org"]);
        _paq.push(["setDomains", ["*.reputation.apexfusion.org", "*.developers.apexfusion.org"]]);
        _paq.push(["enableCrossDomainLinking"]);
        _paq.push(['trackPageView']);
        _paq.push(['enableLinkTracking']);
        (function () {
            var u = "https://apexfusion.matomo.cloud/";
            _paq.push(['setTrackerUrl', u + 'matomo.php']);
            _paq.push(['setSiteId', '1']);
            var d = document, g = d.createElement('script'), s = d.getElementsByTagName('script')[0];
            g.async = true;
            g.src = 'https://cdn.matomo.cloud/apexfusion.matomo.cloud/matomo.js';
            s.parentNode.insertBefore(g, s);
        })();
    </script>
@endif

<script src="{{ asset('vendor/kustomer/js/kustomer.js') }}" defer></script>
@if (Str::startsWith(request()->getHost(), ['reputation.', 'rep.']) && !Str::endsWith(request()->getPathInfo(), '/fetch-svg') && !Str::contains(request()->getPathInfo(), '/badge/render'))
    @include('kustomer::kustomer')
@endif
</body>
</html>
