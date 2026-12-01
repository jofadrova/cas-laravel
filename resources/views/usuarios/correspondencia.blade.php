<x-app-layout>
    <x-slot name="header">Usuarios · {{ $usuario->name }}</x-slot>
    <x-validation-errors />
    <div class="card"><div class="card-header"><h5 class="mb-0">Correspondencia</h5></div><div class="card-body">
        <p>Cuenta: <strong>{{ $usuario->username }}</strong>. El nombre, contraseña, estado general y roles se administran en Usuarios y Roles de SCAS.</p>
        <form novalidate method="POST" action="{{ route('usuarios.correspondencia.update', $usuario) }}" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="active">Acceso a correspondencia</label><select class="form-select" id="active" name="active"><option value="0" @selected(!old('active', $perfil?->active))>Deshabilitado</option><option value="1" @selected(old('active', $perfil?->active))>Habilitado</option></select></div>
                <div class="col-md-6"><label class="form-label" for="office_id">Oficina</label><select class="form-select" id="office_id" name="office_id"><option value="">Seleccione una oficina</option>@foreach($oficinas as $oficina)<option value="{{ $oficina->id }}" @selected(old('office_id', $perfil?->office_id) == $oficina->id)>{{ $oficina->institution->name }} · {{ $oficina->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="rubric">Rúbrica</label><input class="form-control" id="rubric" name="rubric" value="{{ old('rubric', $perfil?->rubric) }}"><div class="form-text">Iniciales en mayúsculas y números para el CITE.</div></div>
                <div class="col-md-6"><label class="form-label" for="job_title">Cargo</label><input class="form-control" id="job_title" name="job_title" value="{{ old('job_title', $perfil?->job_title) }}"></div>
                <fieldset class="col-12"><legend class="fs-6">Tipos documentales permitidos</legend>@forelse($tipos as $tipo)<div class="form-check"><input class="form-check-input" type="checkbox" id="tipo-{{ $tipo->id }}" name="document_types[]" value="{{ $tipo->id }}" @checked(in_array($tipo->id, old('document_types', $perfil?->permittedDocumentTypes->pluck('id')->all() ?? [])))><label class="form-check-label" for="tipo-{{ $tipo->id }}">{{ $tipo->name }}</label></div>@empty<p class="text-muted">Configure primero los tipos documentales.</p>@endforelse</fieldset>
                <div class="col-12"><button class="btn btn-success" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i>Guardar</button> <a class="btn btn-secondary" href="{{ route('usuarios.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver a usuarios</a></div>
            </div>
        </form>
    </div></div>
</x-app-layout>
