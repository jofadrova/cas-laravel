<x-app-layout>
<x-slot name="header">Nueva Solicitud de Préstamo</x-slot>
<form data-process-busy="Guardando préstamo…" data-process-confirmation="custom" id="frmPrestamo" method="POST" action="{{ route('prestamos.store') }}" novalidate>
    @csrf
    @include('prestamos.partials.form')
</form>
</x-app-layout>
