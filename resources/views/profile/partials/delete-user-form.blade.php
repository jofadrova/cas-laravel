<details class="perfil-eliminar mt-4" @if($errors->userDeletion->isNotEmpty()) open @endif>
    <summary>Eliminar mi cuenta</summary>
    <div class="mt-3" style="max-width:540px"><p>Esta acción elimina tu cuenta y cierra tu sesión. No podrás volver a acceder con estas credenciales.</p>
        <form novalidate method="POST" action="{{ route('profile.destroy') }}" data-process-busy="Eliminando cuenta…" data-confirm-title="Eliminar mi cuenta" data-confirm-message="Se eliminará tu cuenta de SCAS. Esta acción no se puede deshacer.">
            @csrf @method('DELETE')
            <label class="form-label" for="delete_password">Confirma tu contraseña</label><input class="form-control @error('password', 'userDeletion') is-invalid @enderror" type="password" name="password" id="delete_password" autocomplete="current-password">
            @error('password', 'userDeletion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <button class="btn btn-outline-danger mt-3" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i>Eliminar mi cuenta definitivamente</button>
        </form>
    </div>
</details>
