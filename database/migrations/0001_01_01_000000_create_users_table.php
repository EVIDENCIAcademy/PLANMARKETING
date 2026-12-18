<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions_formation', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 60)->unique();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('email', 190)->nullable();
            $table->string('entreprise', 150)->nullable();
            $table->string('role', 20)->default('manager'); // admin | manager
            $table->boolean('actif')->default(true);
            $table->boolean('doit_changer_mdp')->default(true);
            $table->foreignId('session_formation_id')->nullable()->constrained('sessions_formation')->nullOnDelete();
            $table->date('acces_jusqu_au')->nullable();
            $table->timestamp('derniere_connexion')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('journal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('cible', 190)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('projets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nom', 150);
            $table->string('secteur', 40);
            $table->string('famille', 40);
            $table->string('type_offre', 20); // produits | services | mixte
            $table->string('clientele', 10); // b2b | b2c | les_deux
            $table->json('options_7p')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('mention_evidencia')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->string('code', 40);
            $table->json('donnees')->nullable();
            $table->unsignedTinyInteger('completude')->default(0);
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
            $table->unique(['projet_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
        Schema::dropIfExists('projets');
        Schema::dropIfExists('journal');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions_formation');
    }
};
