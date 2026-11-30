<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SCAS') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/favicon-96x96.png') }}">
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
        @livewireStyles
</head>
    <body>
        <div class="container-fluid p-0">
            <div class="app-shell">
                <aside class="app-sidebar">
                    @include('layouts.sidebar')
                </aside>
                <div class="app-content">
                    @include('layouts.topbar')
                    <main class="p-4">
                        @if (isset($header))
                            <div class="scas-page-header mb-4">
                                <h3 class="mb-0">
                                    {{ $header }}
                                </h3>
                            </div>
                        @endif
                        {{ $slot }}
                    </main>
                    <div id="scas-notify" class="position-fixed top-0 end-0 p-3" style="z-index:2000;width:380px;"></div>
                </div>
            </div>
        </div>

        @include('layouts.confirmacion')
        @stack('scripts')
        @livewireScriptConfig
</body>
</html>
