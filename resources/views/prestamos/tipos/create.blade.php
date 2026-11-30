<x-app-layout>
    <x-validation-errors />
    <x-slot name="header">Nuevo Tipo de Préstamo</x-slot>
<form data-process-busy="Registrar tipo de préstamo…" data-confirm-title="Registrar tipo de préstamo" data-confirm-message="Se registrará el tipo de préstamo con sus tasas, límites y cargos." novalidate method="POST" action="{{ route('prestamos.tipos.store') }}">
        @csrf
        @include('prestamos.tipos.form')
    </form>
</x-app-layout>
