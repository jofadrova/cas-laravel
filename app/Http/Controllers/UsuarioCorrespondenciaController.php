<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Correspondencia\Models\User as Perfil;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UsuarioCorrespondenciaController extends Controller
{
    public function edit(User $usuario)
    {
        return view('usuarios.correspondencia', [
            'usuario' => $usuario,
            'perfil' => Perfil::where('scas_user_id', $usuario->id)->with('permittedDocumentTypes')->first(),
            'oficinas' => Office::where('active', true)->whereHas('institution', fn ($q) => $q->where('active', true))->with('institution')->orderBy('name')->get(),
            'tipos' => DocumentType::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $usuario)
    {
        $data = $request->validate([
            'active' => ['required', 'boolean'],
            'office_id' => ['required_if:active,1', 'nullable', Rule::exists('correspondencia.offices', 'id')->where('active', true)->whereNull('deleted_at')],
            'rubric' => ['required_if:active,1', 'nullable', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'document_types' => ['nullable', 'array'],
            'document_types.*' => ['integer', 'distinct', Rule::exists('correspondencia.document_types', 'id')->where('active', true)->whereNull('deleted_at')],
        ]);
        if (! empty($data['office_id'])) {
            if (! Office::whereKey($data['office_id'])->whereHas('institution', fn ($q) => $q->where('active', true))->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['office_id' => 'La institución de la oficina debe estar activa.']);
            }
        }
        DB::connection('correspondencia')->transaction(function () use ($data, $usuario, $request): void {
            $perfil = Perfil::withTrashed()->firstOrNew(['scas_user_id' => $usuario->id]);
            if ($perfil->trashed()) $perfil->restore();
            $before = $perfil->only(['office_id', 'rubric', 'job_title', 'active']);
            // The SCAS account is the only identity and credential source.
            $perfil->fill(collect($data)->except('document_types')->all());
            $perfil->name = $usuario->name;
            $perfil->username = 'scas-'.$usuario->id;
            $perfil->email = 'scas-'.$usuario->id.'@correspondencia.local';
            $perfil->rubric = ($data['rubric'] ?? null) ?: 'SC'.$usuario->id;
            $perfil->is_admin = $usuario->getAllPermissions()->contains('name', 'correspondencia.administrar');
            if (! $perfil->exists) $perfil->password = Str::random(64);
            // A disabled profile may have no office; the legacy flag is not an authority.
            if (! $perfil->office_id) $perfil->is_admin = true;
            $perfil->save();
            $actor = Perfil::where('scas_user_id', $request->user()->id)->first();
            $perfil->permittedDocumentTypes()->sync(collect($data['document_types'] ?? [])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $actor?->id]])->all());
            DB::connection('correspondencia')->table('audit_logs')->insert([
                'actor_id' => $actor?->id, 'subject_user_id' => $perfil->id,
                'action' => 'user_correspondencia_updated', 'created_at' => now(), 'ip_address' => $request->ip(),
                'changes' => json_encode(['scas_actor_id' => $request->user()->id, 'before' => $before, 'after' => $data]),
            ]);
        });
        return redirect()->route('usuarios.index')->with('success', 'Configuración de correspondencia actualizada.');
    }
}
