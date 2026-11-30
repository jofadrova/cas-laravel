<x-app-layout>
    <x-slot name="header">Nueva cuenta contable</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <div class="card shadow-sm">
        <div class="card-header"><h5 class="mb-0">Datos de la cuenta</h5></div>
        <div class="card-body">
            <form data-conta-form data-conta-busy="Registrando cuenta…" data-conta-confirm="¿Registrar esta cuenta en el plan contable? Podrá utilizarse según la configuración de movimientos indicada." method="POST" action="{{ route('contabilidad.cuentas.store') }}" novalidate>
                @csrf
                @include('contabilidad.cuentas._form')
            </form>
        </div>
    </div>
</x-app-layout>
