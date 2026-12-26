<!DOCTYPE html>
<html dir="ltr" lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=3" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    {{-- title, description, canonical, Open Graph и JSON-LD задаёт контроллер
         страницы через SEOTools (config/seotools.php). --}}
    {!! Artesaos\SEOTools\Facades\SEOTools::generate() !!}
    @stack('page-meta')
    <meta name="theme-color" content="{{ config('shop.theme_color') }}" />
    <meta name="format-detection" content="telephone=no" />
    <script>document.documentElement.classList.toggle('cookie-notice-accepted', document.cookie.split(';').some(cookie => cookie.trim().startsWith('notificationOffTime=')));</script>
    @if (config('shop.metrika_counter_id'))
        <meta name="metrika-counter" content="{{ config('shop.metrika_counter_id') }}" />
        @if (session('metrika_success'))
            <meta name="metrika-success" content="{{ session('metrika_success') }}" />
        @endif
    @endif
    @if (app()->environment('production') && is_string(config('services.google_tag_manager.container_id')) && preg_match('/\AGTM-[A-Z0-9]{4,20}\z/', config('services.google_tag_manager.container_id')) && ! request()->routeIs('account', 'account.*', 'login', 'register', 'password.*', 'verification.*') && ! request()->is('auth/*'))
        <script async src="https://www.googletagmanager.com/gtm.js?id={{ config('services.google_tag_manager.container_id') }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag() { dataLayer.push(arguments); }
            gtag('js', new Date());
        </script>
    @endif
    @if (app()->environment('production') && is_string(config('services.clarity.project_id')) && preg_match('/\A[a-zA-Z0-9]+\z/', config('services.clarity.project_id')) && ! request()->routeIs('account', 'account.*', 'checkout.*', 'login', 'register', 'password.*', 'verification.*') && ! request()->is('auth/*'))
        <script>
            (function (c, l, a, r, i, t, y) {
                c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments); };
                t = l.createElement(r); t.async = 1; t.src = 'https://www.clarity.ms/tag/' + i;
                y = l.getElementsByTagName(r)[0]; y.parentNode.insertBefore(t, y);
            })(window, document, 'clarity', 'script', @js(config('services.clarity.project_id')));
        </script>
    @endif

    {{-- Стили в порядке старого сайта: тема (base), стили блоков страницы
         (каждая страница добавляет свои в page-styles), общие стили и наши
         дополнения (app). Базовая тема — UniShop2. --}}
    @vite('resources/css/storefront/base.css')
    @stack('page-styles')
    @vite(['resources/css/storefront/app.css', 'resources/js/storefront/app.js'])
</head>
<body x-data class="@yield('body_class')">
    @include('partials.header')
    @include('partials.cookie-notice')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.modals')

    @if (session('notice'))
        <div x-init="$store.alerts.show('success', @js(session('notice')))"></div>
    @endif
    @if (config('shop.chat_crm_site_key'))
        <script defer src="https://chat.start-stop.su/widget.js" data-site="{{ config('shop.chat_crm_site_key') }}"></script>
    @endif
</body>
</html>
