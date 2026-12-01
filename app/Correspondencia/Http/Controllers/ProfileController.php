<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): RedirectResponse
    {
        return redirect()->route('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(['compact_trays' => ['nullable', 'boolean'], 'email_alerts' => ['nullable', 'boolean']]);
        $before = $user->only(['preferences']);
        $user->update(['preferences' => ['compact_trays' => $request->boolean('compact_trays'), 'email_alerts' => $request->boolean('email_alerts')]]);
        $this->audit($request, 'profile_updated', ['before' => $before, 'after' => $user->fresh()->only(['name', 'email', 'preferences'])]);
        return back()->with('success', 'Preferencias de correspondencia actualizadas.');
    }

    public function addRecipient(Request $request): RedirectResponse
    {
        $validated = $request->validate(['recipient_id' => ['required', 'integer', 'exists:correspondencia.users,id']]);
        $recipient = User::query()->where('active', true)->documentaryWorkers()->whereKeyNot($request->user()->id)->findOrFail($validated['recipient_id']);
        $request->user()->frequentRecipients()->syncWithoutDetaching([$recipient->id]);
        return back()->with('success', 'Destinatario frecuente agregado.');
    }

    public function removeRecipient(Request $request, User $recipient): RedirectResponse
    {
        $request->user()->frequentRecipients()->detach($recipient->id);
        return back()->with('success', 'Destinatario frecuente eliminado.');
    }

    private function audit(Request $request, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'subject_user_id' => $request->user()->id, 'action' => $action, 'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null, 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
