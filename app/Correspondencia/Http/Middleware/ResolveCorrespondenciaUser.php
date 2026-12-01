<?php

namespace App\Correspondencia\Http\Middleware;

use App\Correspondencia\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ResolveCorrespondenciaUser
{
    public function handle(Request $request, Closure $next)
    {
        $account = Auth::guard('web')->user();
        abort_unless($account && $account->estado === 'ACTIVO', 403, 'Su cuenta SCAS no está activa.');

        // Only SCAS administrators may bootstrap their own documentary profile.
        // Existing inactive/deleted profiles are never silently reactivated.
        if ($account->hasRole('Administrador') && ! User::withTrashed()->where('scas_user_id', $account->id)->exists()) {
            User::create([
                'scas_user_id' => $account->id,
                'username' => 'scas-'.$account->id,
                'name' => $account->name,
                'email' => 'scas-'.$account->id.'@correspondencia.local',
                'rubric' => 'SC'.$account->id,
                'password' => Str::random(64),
                'active' => true,
                'is_admin' => true,
            ]);
        }

        $user = User::where('scas_user_id', $account->id)->where('active', true)->first();
        abort_unless($user, 403, 'Solicite al administrador que vincule su cuenta SCAS a un usuario activo de Correspondencia.');
        Auth::guard('correspondencia')->setUser($user);
        $resolver = $request->getUserResolver();
        $request->setUserResolver(fn ($guard = null) => $guard === null || $guard === 'correspondencia' ? $user : $resolver($guard));

        try {
            return $next($request);
        } finally {
            $request->setUserResolver($resolver);
            Auth::guard('correspondencia')->forgetUser();
        }
    }
}
