<section class="card mt-4">
    <div class="card-header"><h5 class="mb-0">Preferencias de correspondencia</h5></div>
    <div class="card-body">
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        <p>{{ $perfilCorrespondencia->job_title ?: 'Sin cargo' }} · {{ $perfilCorrespondencia->office?->name ?: 'Sin oficina' }}</p>
        <form novalidate method="POST" action="{{ route('correspondencia.profile.update') }}" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">
            @csrf @method('PUT')
            <div class="form-check mb-2"><input type="hidden" name="compact_trays" value="0"><input class="form-check-input" type="checkbox" id="compact_trays" name="compact_trays" value="1" @checked(old('compact_trays', data_get($perfilCorrespondencia->preferences, 'compact_trays', false)))><label class="form-check-label" for="compact_trays">Preferir bandejas compactas</label></div>
            <div class="form-check mb-3"><input type="hidden" name="email_alerts" value="0"><input class="form-check-input" type="checkbox" id="email_alerts" name="email_alerts" value="1" @checked(old('email_alerts', data_get($perfilCorrespondencia->preferences, 'email_alerts', false)))><label class="form-check-label" for="email_alerts">Preferir avisos por correo</label></div>
            <p class="form-text">Se guardan sus preferencias; los avisos dependen del correo configurado en el sistema.</p>
            <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i>Guardar preferencias</button>
        </form>
        <h6 class="mt-4">Destinatarios frecuentes</h6>
        <form novalidate method="POST" action="{{ route('correspondencia.profile.recipients.store') }}" class="d-flex gap-2 flex-wrap mb-3" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">
            @csrf
            <label class="visually-hidden" for="recipient_id">Destinatario</label>
            <select class="form-select w-auto" id="recipient_id" name="recipient_id"><option value="">Seleccione un trabajador</option>@foreach($destinatarios as $destinatario)<option value="{{ $destinatario->id }}">{{ $destinatario->name }} · {{ $destinatario->office?->name }}</option>@endforeach</select>
            <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Agregar</button>
        </form>
        <ul class="list-group">@forelse($perfilCorrespondencia->frequentRecipients as $destinatario)<li class="list-group-item d-flex align-items-center justify-content-between gap-2"><span>{{ $destinatario->name }} · {{ $destinatario->office?->name }}</span><form novalidate method="POST" action="{{ route('correspondencia.profile.recipients.destroy', $destinatario) }}" data-process-busy="Guardando…" data-confirm-message="¿Eliminar este registro?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Quitar a {{ $destinatario->name }}"><i class="bi bi-trash me-1" aria-hidden="true"></i>Quitar</button></form></li>@empty<li class="list-group-item text-muted">Todavía no agregó destinatarios frecuentes.</li>@endforelse</ul>
    </div>
</section>
