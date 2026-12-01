<section class="card" id="datos-personales" aria-labelledby="titulo-datos">
    <div class="card-header"><h2 class="h5 mb-0" id="titulo-datos"><i class="bi bi-person-vcard me-2" aria-hidden="true"></i>Datos personales</h2></div>
    <div class="card-body"><p class="text-muted">Actualiza el nombre y el correo electrónico de tu cuenta.</p>
        @if(session('status') === 'profile-updated')<div class="alert alert-success" role="status">Tus datos se guardaron correctamente.</div>@endif
        @if(session('status') === 'verification-link-sent')<div class="alert alert-success" role="status">Enviamos un nuevo enlace de verificación a tu correo.</div>@endif
        <form novalidate id="send-verification" method="POST" action="{{ route('verification.send') }}" data-process-busy="Guardando…" data-confirm-message="¿Reenviar el correo de verificación?">@csrf</form>
        <form novalidate method="POST" action="{{ route('profile.update') }}" data-process-busy="Guardando datos…" data-confirm-message="¿Guardar los datos de su perfil?">
            @csrf @method('PATCH')
            <div class="mb-3"><label class="form-label" for="name">Nombre completo</label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-4"><label class="form-label" for="email">Correo electrónico</label><input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())<p class="text-warning-emphasis mt-2 mb-1">Tu correo aún no está verificado.</p><button class="btn btn-link text-success p-0" form="send-verification"><i class="bi bi-send me-1" aria-hidden="true"></i>Reenviar correo de verificación</button>@endif
            </div>
            <button class="btn btn-success" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Guardar datos</button>
        </form>
    </div>
</section>
