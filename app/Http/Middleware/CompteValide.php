<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Déconnecte un compte désactivé ou dont l'accès a expiré, même en cours de session. */
class CompteValide
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->peutSeConnecter()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['identifiant' => 'Votre compte est désactivé ou votre accès a expiré. Contactez EVIDENCIA.']);
        }
        return $next($request);
    }
}
