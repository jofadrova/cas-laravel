@extends('correspondencia.layouts.app')
@section('title', 'Recepcionar correspondencia')
@section('content')
<section class="page-heading"><div><p class="eyebrow">Ventanilla</p><h1>Recepcionar correspondencia externa</h1><p>Registre el documento físico o digital y asigne su destinatario institucional.</p></div><span class="step-badge">Recepción externa</span></section>
<form novalidate method="POST" action="{{ route('correspondencia.external.store') }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @include('correspondencia.external._form')</form>
@endsection
