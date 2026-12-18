<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public const MAX_TENTATIVES = 5;
    public const BLOCAGE_SECONDES = 900; // 15 minutes

    public function formulaire()
    {
        return view('auth.login');
    }

    public function connexion(Request $request)
    {
        $donnees = $request->validate([
            'identifiant' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['identifiant' => 'identifiant', 'password' => 'mot de passe']);

        $identifiant = Str::lower(trim($donnees['identifiant']));
        $cle = 'connexion|'.$identifiant.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($cle, self::MAX_TENTATIVES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($cle) / 60);
            return back()->withInput($request->only('identifiant'))
                ->withErrors(['identifiant' => "Trop de tentatives. Réessayez dans $minutes minute(s)."]);
        }

        $user = User::where('identifiant', $identifiant)->first();
        $ok = Auth::attempt(['identifiant' => $identifiant, 'password' => $donnees['password']]);

        if (! $ok) {
            RateLimiter::hit($cle, self::BLOCAGE_SECONDES);
            Journal::noter('connexion_echec', $identifiant, $user?->id);
            return back()->withInput($request->only('identifiant'))
                ->withErrors(['identifiant' => 'Identifiant ou mot de passe incorrect.']);
        }

        if (! Auth::user()->peutSeConnecter()) {
            Auth::logout();
            return back()->withInput($request->only('identifiant'))
                ->withErrors(['identifiant' => 'Votre compte est désactivé ou votre accès a expiré. Contactez EVIDENCIA.']);
        }

        RateLimiter::clear($cle);
        $request->session()->regenerate();
        Auth::user()->forceFill(['derniere_connexion' => now()])->save();
        Journal::noter('connexion', $identifiant);

        return redirect()->intended(route('accueil'));
    }

    public function deconnexion(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
