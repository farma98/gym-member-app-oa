<!DOCTYPE html>

<html lang="en" class="light-style customizer-hide" dir="ltr" data-theme="theme-default"
    data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template-no-customizer">

<head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>{{ $title }}</title>

    <meta name="description" content="" />
    <!-- Favicon -->
    @if (!empty($appSetting?->st_favicon))
        <link rel="icon" href="{{ asset('storage/' . $appSetting->st_favicon) }}" />
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon/favicon.svg') }}" />
        <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
    @endif

    @include('layouts.auth.css')
</head>

<body>
    <!-- Content -->

    <div class="authentication-wrapper authentication-cover">
        @yield('content')
    </div>

    <!-- / Content -->

    @include('layouts.auth.js')
</body>

</html>
