<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class MotDePasseController extends Controller
{
    public function edit(Request $request)
    {
        return view('auth.mot-de-passe', ['impose' => $request->user()->doit_changer_mdp]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'actuel' => ['required', 'string'],
            'nouveau' => ['required', 'string', 'confirmed', 'different:actuel', Password::min(10)->letters()->numbers()],
        ], [
            'nouveau.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'nouveau.confirmed' => 'Les deux saisies du nouveau mot de passe ne correspondent pas.',
        ], ['actuel' => 'mot de passe actuel', 'nouveau' => 'nouveau mot de passe']);

        if (! Hash::check($request->input('actuel'), $user->password)) {
            return back()->withErrors(['actuel' => 'Le mot de passe actuel est incorrect.']);
        }

        $user->forceFill(['password' => $request->input('nouveau'), 'doit_changer_mdp' => false])->save();
        $request->session()->regenerate();
        Journal::noter('mot_de_passe_change', $user->identifiant);

        return redirect()->route('accueil')->with('succes', 'Votre mot de passe a été modifié.');
    }
}
