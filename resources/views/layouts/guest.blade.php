<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-96x96.png') }}">
    <title>CAS R.L.</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
    @livewireStyles
</head>

<body>

    @isset($slot)
        <div class="container py-4">
            <x-validation-errors />
            {{ $slot }}
        </div>
    @else
        @yield('content')
    @endisset

    @include('layouts.confirmacion')
    @livewireScriptConfig
</body>

</html>
