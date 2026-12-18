<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\ProjetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'formulaire'])->name('login');
    Route::post('/connexion', [AuthController::class, 'connexion'])->middleware('throttle:30,1');
});

Route::middleware(['auth', 'compte'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnexion'])->name('logout');
    Route::get('/mot-de-passe', [MotDePasseController::class, 'edit'])->name('mot-de-passe.edit');
    Route::put('/mot-de-passe', [MotDePasseController::class, 'update'])->name('mot-de-passe.update');

    Route::middleware('mdp')->group(function () {
        Route::get('/', [ProjetController::class, 'accueil'])->name('accueil');
        Route::post('/projets', [ProjetController::class, 'store'])->name('projets.store');
        Route::get('/projets/{projet}', [ProjetController::class, 'show'])->name('projets.show');
        Route::put('/projets/{projet}', [ProjetController::class, 'update'])->name('projets.update');
        Route::get('/projets/{projet}/sections/{code}', [SectionController::class, 'show'])->name('sections.show')->where('code', 'p[1-5]_[a-z0-9_]+');
        Route::put('/projets/{projet}/sections/{code}', [SectionController::class, 'save'])->name('sections.save')->where('code', 'p[1-5]_[a-z0-9_]+')->middleware('throttle:120,1');
        Route::post('/projets/{projet}/logo', [LogoController::class, 'store'])->name('logo.store');
        Route::get('/projets/{projet}/logo', [LogoController::class, 'show'])->name('logo.show');
        Route::delete('/projets/{projet}/logo', [LogoController::class, 'destroy'])->name('logo.destroy');
        Route::get('/projets/{projet}/export', [ExportController::class, 'donnees'])->name('export.donnees');
        Route::post('/projets/{projet}/dupliquer', [ProjetController::class, 'dupliquer'])->name('projets.dupliquer');
        Route::delete('/projets/{projet}', [ProjetController::class, 'destroy'])->name('projets.destroy');

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/', [Admin\TableauController::class, 'index'])->name('tableau');
            Route::get('/projets', [Admin\TableauController::class, 'projets'])->name('projets');
            Route::get('/sessions', [Admin\SessionFormationController::class, 'index'])->name('sessions.index');
            Route::post('/sessions', [Admin\SessionFormationController::class, 'store'])->name('sessions.store');
            Route::get('/sessions/{session}', [Admin\SessionFormationController::class, 'show'])->name('sessions.show');
            Route::put('/sessions/{session}', [Admin\SessionFormationController::class, 'update'])->name('sessions.update');
            Route::get('/comptes', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('/comptes/nouveau', [Admin\UserController::class, 'create'])->name('users.create');
            Route::post('/comptes', [Admin\UserController::class, 'store'])->name('users.store');
            Route::get('/comptes/{user}', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('/comptes/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::post('/comptes/{user}/basculer', [Admin\UserController::class, 'basculer'])->name('users.basculer');
            Route::post('/comptes/{user}/reinitialiser', [Admin\UserController::class, 'reinitialiser'])->name('users.reinitialiser');
            Route::get('/import', [Admin\ImportController::class, 'formulaire'])->name('import');
            Route::post('/import', [Admin\ImportController::class, 'importer'])->name('import.store');
            Route::get('/import/modele.csv', [Admin\ImportController::class, 'modele'])->name('import.modele');
            Route::get('/identifiants', [Admin\IdentifiantsController::class, 'afficher'])->name('identifiants');
            Route::get('/identifiants.csv', [Admin\IdentifiantsController::class, 'telecharger'])->name('identifiants.csv');
            Route::post('/identifiants/oublier', [Admin\IdentifiantsController::class, 'oublier'])->name('identifiants.oublier');
        });
    });
});
