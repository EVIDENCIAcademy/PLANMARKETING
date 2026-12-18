<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** En production, toute requête HTTP est redirigée vers HTTPS (le cookie de session n'est envoyé qu'en HTTPS). */
class ForcerHttps
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->isProduction() && ! $request->secure() && ! env('AUTORISER_HTTP', false)) {
            return redirect()->away('https://'.$request->getHttpHost().$request->getRequestUri(), 301);
        }
        return $next($request);
    }
}
