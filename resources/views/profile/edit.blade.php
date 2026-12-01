<x-app-layout>
    <x-slot name="header">Mi perfil</x-slot>
    <div class="perfil-scas">
        <x-validation-errors />
        <div class="perfil-resumen mb-4">
            <div class="d-flex align-items-center gap-3"><i class="bi bi-person-circle fs-1 text-success" aria-hidden="true"></i><div><h1 class="h4 mb-1">{{ $user->name }}</h1><p class="text-muted mb-0">{{ $user->username }} · {{ $user->getRoleNames()->join(', ') ?: 'Sin rol asignado' }}</p></div></div>
            <p class="text-muted mb-0 mt-3">Administra tus datos y tu contraseña de acceso a SCAS.</p>
            <nav class="d-flex flex-wrap gap-2 mt-3" aria-label="Secciones de mi perfil"><a class="btn btn-outline-success btn-sm" href="#datos-personales"><i class="bi bi-person me-1" aria-hidden="true"></i>Datos personales</a><a class="btn btn-outline-success btn-sm" href="#seguridad-cuenta"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Contraseña</a>@if($perfilCorrespondencia ?? null)<a class="btn btn-outline-success btn-sm" href="#preferencias-correspondencia"><i class="bi bi-envelope me-1" aria-hidden="true"></i>Correspondencia</a>@endif</nav>
        </div>
        <div class="row g-4 align-items-start">
            <div class="col-12 col-xl-6">@include('profile.partials.update-profile-information-form')</div>
            <div class="col-12 col-xl-6">@include('profile.partials.update-password-form')</div>
        </div>
        @if($perfilCorrespondencia ?? null)<div id="preferencias-correspondencia">@include('profile.partials.correspondencia')</div>@endif
    </div>
    @push('styles')
    <style>
        .perfil-scas{max-width:1240px;margin:0 auto}.perfil-scas .perfil-resumen{padding:1.25rem 0;border-bottom:1px solid #dce3dc}.perfil-scas .card{box-shadow:none;border:1px solid #dce3dc;border-radius:12px;overflow:hidden}.perfil-scas .card-header{padding:1rem 1.25rem;background:#f0f7f0;color:var(--scas-primary-dark)}.perfil-scas .card-body{padding:1.25rem}.perfil-scas .form-label{font-weight:600}.perfil-scas .form-control:focus,.perfil-scas .form-select:focus{border-color:var(--scas-primary);box-shadow:0 0 0 .2rem #01720920}.perfil-scas :focus-visible{outline:2px solid var(--scas-primary);outline-offset:3px}.perfil-scas [id]{scroll-margin-top:1rem}.perfil-scas .perfil-resumen p{overflow-wrap:anywhere}.perfil-scas .perfil-eliminar{padding:1rem 0;border-top:1px solid #dee2e6}.perfil-scas .perfil-eliminar summary{cursor:pointer;font-weight:600;color:#a12632}.perfil-scas ::selection{background:#d5ead8;color:#014205}@media(max-width:575px){.perfil-scas .card-body{padding:1rem}.perfil-scas .perfil-resumen .h4{font-size:1.2rem}}
    </style>
    @endpush
</x-app-layout>
