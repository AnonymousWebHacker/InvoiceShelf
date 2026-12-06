<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(\Illuminate\Support\Str::before(str_replace('-', '_', app()->getLocale()), '_'), config('invoiceshelf.rtl_languages', []), true) ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <title>{{ get_page_title(!Request::header('company')) }}</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @php($installLogo = get_app_setting('admin_portal_logo'))
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $installLogo ? route('site.install-icon', ['size' => 180, 'v' => hash('sha256', $installLogo.'|'.get_app_setting('install_icon_background'))], false) : asset('favicons/apple-touch-icon.png') }}">
    @include('partials.site-favicon')
    <link rel="manifest" href="{{ route('site.manifest', [], false) }}">
    @unless ($installLogo)
        <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#1b3659">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
    @endunless
    @if ($admin_page_title)
        <meta name="apple-mobile-web-app-title" content="{{ $admin_page_title }}">
    @endif
    <meta name="msapplication-TileColor" content="#1b3659">
    <meta name="theme-color" content="#1b3659">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite('resources/scripts/main.ts')

    <!-- Module Styles (after the host bundle so Tailwind's layer order is established first) -->
    @foreach(\InvoiceShelf\Modules\Registry::allStyles() as $name => $path)
        @php($version = \App\Platform\Modules\Runtime\ModuleAssetVersion::forPath($path))
        <link rel="stylesheet" href="/modules/styles/{{ $name }}@if($version)?v={{ $version }}@endif">
    @endforeach

    <script>
        (function() {
            var theme = localStorage.getItem('theme') || 'system';
            if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>

<body
    class="h-full overflow-hidden bg-surface-tertiary bg-glass-gradient font-base
    @if(isset($current_theme)) theme-{{ $current_theme }} @else theme-{{get_app_setting('admin_portal_theme') ?? 'invoiceshelf'}} @endif ">

    <!-- Module Scripts -->
    @foreach (\InvoiceShelf\Modules\Registry::allScripts() as $name => $path)
        @if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://']))
            <script type="module" src="{!! $path !!}"></script>
        @else
            @php($version = \App\Platform\Modules\Runtime\ModuleAssetVersion::forPath($path))
            <script type="module" src="/modules/scripts/{{ $name }}@if($version)?v={{ $version }}@endif"></script>
        @endif
    @endforeach

    <script type="module">
        @if(isset($customer_logo))

        window.customer_logo = "/storage/{{$customer_logo}}"

        @endif
        @if(isset($customer_page_title))

        window.customer_page_title = "{{$customer_page_title}}"

        @endif
        window.service_logo_light = @json($service_logo_light ? asset('storage/'.$service_logo_light) : null);
        window.service_logo_dark = @json($service_logo_dark ? asset('storage/'.$service_logo_dark) : null);
        window.service_name = @json($admin_page_title ?? null);

        @if(isset($login_page_logo))

        window.login_page_logo = "/storage/{{$login_page_logo}}"

        @endif
        @if(isset($login_page_heading))

        window.login_page_heading = "{{$login_page_heading}}"

        @endif
        @if(isset($login_page_description))

        window.login_page_description = "{{$login_page_description}}"

        @endif
        @if(isset($copyright_text))

        window.copyright_text = "{{$copyright_text}}"

        @endif

        {{-- @json eats the line break after it, so these end in semicolons. --}}
        window.powered_by = @json(\App\Support\PoweredBy::clientState());
        window.source_url = @json(\App\Support\PoweredBy::sourceUrl());
        window.customer_portal_url = @json(\App\Support\Urls\CustomerUrl::portalUrl());

        @if(\App\Domains\Accounts\Application\SsoLogin::enabled())
            window.sso_login = @json(\App\Domains\Accounts\Application\SsoLogin::clientState());
        @endif

        @if(\App\Platform\Operations\Managed\ManagedMode::enabled())
            window.managed_mode = true
            window.managed = @json(\App\Platform\Operations\Managed\ManagedMode::clientState())
        @endif

        @if(\App\Platform\Operations\Demo\DemoMode::enabled())
            window.demo_mode = true
            window.demo = @json(\App\Platform\Operations\Demo\DemoMode::clientState())
        @endif

        window.InvoiceShelf.start()
    </script>
</body>

</html>
