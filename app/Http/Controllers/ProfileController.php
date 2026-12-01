<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $perfilCorrespondencia = null;
        $destinatarios = collect();
        if (\Illuminate\Support\Facades\Schema::connection('correspondencia')->hasTable('users')) {
            $perfilCorrespondencia = \App\Correspondencia\Models\User::where('scas_user_id', $request->user()->id)->where('active', true)->with(['office.institution', 'frequentRecipients.office'])->first();
            if ($perfilCorrespondencia) {
                $destinatarios = \App\Correspondencia\Models\User::where('active', true)->documentaryWorkers()->whereKeyNot($perfilCorrespondencia->id)->whereNotIn('id', $perfilCorrespondencia->frequentRecipients->pluck('id'))->with('office')->orderBy('name')->get();
            }
        }
        return view('profile.edit', [
            'perfilCorrespondencia' => $perfilCorrespondencia,
            'destinatarios' => $destinatarios,
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Ingresa tu contraseña para confirmar la eliminación.',
            'password.current_password' => 'La contraseña no es correcta.',
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
