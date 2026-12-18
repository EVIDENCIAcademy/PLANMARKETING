<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Projet;
use App\Models\SessionFormation;
use App\Models\User;

class TableauController extends Controller
{
    public function index()
    {
        return view('admin.tableau', [
            'nbManagers' => User::where('role', User::ROLE_MANAGER)->count(),
            'nbActifs' => User::where('role', User::ROLE_MANAGER)->where('actif', true)->count(),
            'nbProjets' => Projet::count(),
            'sessions' => SessionFormation::withCount('managers')->where('active', true)->orderByDesc('id')->get(),
        ]);
    }

    public function projets()
    {
        $projets = Projet::with(['user.sessionFormation', 'sections'])->latest('updated_at')->paginate(50);
        return view('admin.projets', compact('projets'));
    }
}
