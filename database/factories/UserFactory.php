<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'identifiant' => 'u'.Str::lower(Str::random(8)),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'entreprise' => fake()->company(),
            'role' => User::ROLE_MANAGER,
            'actif' => true,
            'doit_changer_mdp' => false,
            'password' => 'MotDePasse2027',
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => User::ROLE_ADMIN]);
    }
}
