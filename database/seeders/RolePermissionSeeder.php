<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Droits accordés à chaque rôle (l'administrateur reçoit toutes les permissions).
     *
     * @var array<string, list<string>>
     */
    public const array ROLE_PERMISSIONS = [
        'manager' => ['category.manage', 'product.manage', 'order.view', 'order.manage'],
        'support' => ['order.view', 'review.moderate'],
        User::CUSTOMER_ROLE => [],
    ];

    /**
     * @var list<string>
     */
    public const array PERMISSIONS = [
        'category.manage',
        'product.manage',
        'order.view',
        'order.manage',
        'review.moderate',
        'role.manage',
    ];

    /**
     * Crée les permissions et les rôles de la boutique (idempotent).
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate('admin')->syncPermissions(Permission::all());

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            Role::findOrCreate($role)->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
