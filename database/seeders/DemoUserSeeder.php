<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Mot de passe commun aux comptes de démonstration (documenté dans le README).
     */
    public const string PASSWORD = 'password';

    /**
     * Crée un compte de démonstration par rôle.
     */
    public function run(): void
    {
        $demoUsers = [
            'admin' => 'Administrateur SmartPC',
            'manager' => 'Gestionnaire SmartPC',
            'support' => 'Support SmartPC',
            User::CUSTOMER_ROLE => 'Client SmartPC',
        ];

        foreach ($demoUsers as $role => $name) {
            $user = User::updateOrCreate(
                ['email' => "{$role}@smartpc.test"],
                ['name' => $name, 'password' => self::PASSWORD],
            );

            $user->syncRoles([$role]);
        }
    }
}
