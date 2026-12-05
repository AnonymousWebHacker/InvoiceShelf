@php($serviceLogo = get_app_setting('admin_portal_logo'))
@if ($serviceLogo)
    <link rel="icon" href="{{ asset('storage/'.$serviceLogo) }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicons/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicons/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicons/favicon-16x16.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicons/favicon.ico') }}">
@endif
