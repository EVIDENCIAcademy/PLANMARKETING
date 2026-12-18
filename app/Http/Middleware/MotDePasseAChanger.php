<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Impose le changement du mot de passe provisoire avant tout autre écran. */
class MotDePasseAChanger
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->doit_changer_mdp && ! $request->routeIs('mot-de-passe.*', 'logout')) {
            return redirect()->route('mot-de-passe.edit');
        }
        return $next($request);
    }
}
