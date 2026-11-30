<x-app-layout>
    <x-validation-errors />
    <x-slot name="header">Gestión de Roles</x-slot>
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-person-badge-fill me-2"></i>
                Roles
            </h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalRol"><i class="bi bi-plus-circle me-1"></i>
                Nuevo Rol
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="80">ID</th>
                            <th>Rol</th>
                            <th width="120">Usuarios</th>
                            <th width="150" class="text-center">
                                Opciones
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles as $rol)
                            <tr>
                                <td>{{ $rol->id }}</td>
                                <td><strong>{{ $rol->name }}</strong></td>
                                <td>
                                    <span class="badge bg-primary">{{ $rol->users_count }}</span>
                                </td>
                                <td class="text-center">
                                    <!-- Editar -->
                                    <button class="btn btn-sm btn-warning me-1 btnEditarRol" data-id="{{ $rol->id }}"
                                        data-name="{{ $rol->name }}"
                                        title="Editar Rol">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <!-- Usuarios -->
                                    <button class="btn btn-sm btn-info btnUsuariosRol" title="Asignar Usuarios"
                                        data-id="{{ $rol->id }}"
                                        data-name="{{ $rol->name }}"><i class="fa-solid fa-users"></i>
                                    </button>
                                    <button class="btn btn-sm btn-secondary btnPermisosRol" title="Asignar Permisos" data-id="{{ $rol->id }}"
                                        data-name="{{ $rol->name }}">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No existen roles registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
<!-- Modal Nuevo Rol -->
<div class="modal fade" id="modalRol" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
<form data-process-busy="Registrar rol…" data-confirm-title="Registrar rol" data-confirm-message="Se registrará un nuevo rol en el sistema." novalidate method="POST" action="{{ route('roles.store') }}">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-plus me-2"></i>Nuevo Rol
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre del Rol</label>
                        <input type="text" name="name" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Editar Rol -->
<div class="modal fade" id="modalEditarRol" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
<form data-process-busy="Actualizar rol…" data-confirm-title="Actualizar rol" data-confirm-message="Se actualizará el nombre del rol seleccionado." novalidate method="POST" id="formEditarRol">
                @csrf
                @method('PUT')
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-pen-to-square me-2"></i>
                        Editar Rol
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre del Rol</label>
                        <input type="text" id="edit_name" name="name" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="modalUsuariosRol" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
<form data-process-busy="Asignar usuarios…" data-confirm-title="Asignar usuarios" data-confirm-message="Se reemplazará la lista de usuarios asignados a este rol por la selección actual." novalidate method="POST" id="formUsuariosRol">
                @csrf
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-users me-2"></i>
                        Usuarios del Rol
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong>Rol:</strong>
                        <span id="nombreRol"></span>
                    </div>
                    <div id="listaUsuarios">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i>  Cancelar </button>
                    <button type="submit" class="btn btn-info"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Permisos -->
<div class="modal fade" id="modalPermisosRol" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
<form data-process-busy="Asignar permisos…" data-confirm-title="Asignar permisos" data-confirm-message="Se reemplazarán los permisos del rol por la selección actual. Esto modifica el acceso de sus usuarios." novalidate method="POST" id="formPermisosRol">
                @csrf
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-key me-2"></i>
                        Permisos del Rol
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="alert alert-secondary mb-3">
                        <strong>Rol:</strong>
                        <span id="nombreRolPermiso"></span>
                    </div>
                    <div id="listaPermisos"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
