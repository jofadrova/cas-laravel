<x-app-layout>
    <x-validation-errors />
    <x-slot name="header">Editar Tipo de Préstamo</x-slot>
<form data-process-busy="Actualizar tipo de préstamo…" data-confirm-title="Actualizar tipo de préstamo" data-confirm-message="Se actualizarán las tasas, límites y cargos del tipo de préstamo." novalidate method="POST" action="{{ route('prestamos.tipos.update', $tasa->id_tasa) }}">
        @csrf
        @method('PUT')
        @include('prestamos.tipos.form')
    </form>
</x-app-layout>
