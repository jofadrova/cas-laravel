<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold text-success">
            CAS R.L.
        </span>
        <div class="ms-auto d-flex align-items-center">
            <span class="me-3">
                {{ Auth::user()->name }} <br>
                @foreach (auth()->user()->getRoleNames() as $role )
                    {{ $role }}
                @endforeach
            </span>
            <div class="dropdown">
                <button class="btn btn-outline-success btn-sm dropdown-toggle" type="button" id="menuMiPerfil" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person-circle me-1" aria-hidden="true"></i> Mi perfil</button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="menuMiPerfil">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>Ver mi perfil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form data-process-busy="Cerrando sesión…" data-process-confirmation="access" novalidate method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Cerrar sesión</button>
                    </form></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
