@extends('correspondencia.layouts.app')
@section('title', $title)
@section('content')
    <section class="page-heading"><div><p class="eyebrow">Migración progresiva</p><h1>{{ $title }}</h1><p>Este módulo será reconstruido en la siguiente fase, conservando su función y mejorando su flujo.</p></div></section>
    <article class="panel coming-soon"><span>En preparación</span><h2>La estructura de navegación ya está lista</h2><p>La pantalla está protegida por autenticación y, cuando corresponde, por permisos de administración.</p><a href="{{ route('correspondencia.dashboard') }}">Volver al inicio</a></article>
@endsection
