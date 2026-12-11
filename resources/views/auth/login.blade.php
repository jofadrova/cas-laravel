@extends('layouts.guest')
@section('content')
<div class="login-page">
<header class="login-brand"><img src="{{ asset('images/cas_sidebar.png') }}" alt="CAS"><strong>Cooperativa Apóstol Santiago R.L.</strong></header>
<main class="login-main">
<section class="login-access">
<h1>Bienvenido a su<br>cooperativa</h1>
<svg class="login-flourish" viewBox="0 0 400 45" aria-hidden="true"><path fill="#a7b675" d="M0 35 Q65 -15 150 18 T290 42 Q210 45 135 28 T0 35"/><path fill="#efd090" d="M190 22 Q290 40 400 10 Q335 58 190 22"/></svg>
<p class="login-system">Sistema Integrado de Gestión</p>
<h2>Iniciar sesión</h2>
<p class="login-instructions">Ingrese sus credenciales para continuar</p>
<x-validation-errors />
<form data-process-busy="Ingresando…" data-process-confirmation="access" novalidate method="POST" action="{{ route('login') }}">
@csrf
<div class="login-field"><i class="bi bi-person-fill" aria-hidden="true"></i><label class="visually-hidden" for="username">Usuario</label><input id="username" name="username" type="text" autocomplete="username" placeholder="Usuario" value="{{ old('username') }}" autofocus></div>
@error('username')<p class="text-danger">{{ $message }}</p>@enderror
<div class="login-field"><i class="bi bi-lock-fill" aria-hidden="true"></i><label class="visually-hidden" for="password">Contraseña</label><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Contraseña"></div>
@error('password')<p class="text-danger">{{ $message }}</p>@enderror
<button type="submit" class="btn-login">Ingresar</button>
</form>
</section>
<div class="login-people">
<svg class="login-ribbons" viewBox="0 0 850 850" preserveAspectRatio="none" aria-hidden="true"><path fill="#dfe3c4" d="M0 520 Q230 120 850 30 L850 165 Q360 200 0 560Z"/><path fill="#f9e6c3" d="M0 600 Q350 220 850 180 L850 265 Q330 340 0 620Z"/><ellipse cx="470" cy="804" rx="350" ry="33" fill="#efdfbf"/></svg>
<div class="login-people-art"><img src="{{ asset('images/cooperativa_login_transparente.png') }}" alt="Cuatro integrantes de la comunidad de la cooperativa unidos en un gesto de amistad"></div>
</div>
</main>
<svg class="login-footer-wave" viewBox="0 0 1536 100" preserveAspectRatio="none" aria-hidden="true"><path fill="#bbc68c" d="M0 0 Q230 20 450 100 H0Z"/><path fill="#56762e" d="M0 42 C240 10 380 90 700 100 H0Z"/></svg>
</div>
@endsection
