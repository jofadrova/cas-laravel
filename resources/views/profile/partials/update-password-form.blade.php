<section class="card" id="seguridad-cuenta" aria-labelledby="titulo-seguridad" x-data="{ mostrar: false }">
    <div class="card-header"><h2 class="h5 mb-0" id="titulo-seguridad"><i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Contraseña</h2></div>
    <div class="card-body"><p class="text-muted">Confirma tu contraseña actual para establecer una nueva.</p>
        @if(session('status') === 'password-updated')<div class="alert alert-success" role="status">Tu contraseña se actualizó correctamente.</div>@endif
        <form novalidate method="POST" action="{{ route('password.update') }}" data-process-busy="Actualizando contraseña…" data-confirm-message="¿Actualizar la contraseña de su cuenta?">
            @csrf @method('PUT')
            <div class="mb-3"><label class="form-label" for="perfil_current_password">Contraseña actual</label><input class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" id="perfil_current_password" name="current_password" type="password" x-bind:type="mostrar ? 'text' : 'password'" autocomplete="current-password">@error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label" for="perfil_password">Nueva contraseña</label><input class="form-control @error('password', 'updatePassword') is-invalid @enderror" id="perfil_password" name="password" type="password" x-bind:type="mostrar ? 'text' : 'password'" autocomplete="new-password">@error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label" for="perfil_password_confirmation">Confirmar nueva contraseña</label><input class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror" id="perfil_password_confirmation" name="password_confirmation" type="password" x-bind:type="mostrar ? 'text' : 'password'" autocomplete="new-password">@error('password_confirmation', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="mostrar-claves" x-model="mostrar"><label class="form-check-label" for="mostrar-claves">Mostrar contraseñas</label></div>
            <button class="btn btn-success" type="submit"><i class="bi bi-key me-1" aria-hidden="true"></i>Actualizar contraseña</button>
        </form>
    </div>
</section>
