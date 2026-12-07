<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

dataset('admin pages', [
    'produits' => 'admin.product.index',
    'catégories' => 'admin.category.index',
]);

it('redirects guests from the back-office to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with('admin pages');

it('forbids customers and support agents from the back-office with a French 403 page', function (string $role, string $routeName) {
    $this->actingAs(userWithRole($role))
        ->get(route($routeName))
        ->assertForbidden()
        ->assertSee('Accès refusé');
})->with(['customer', 'support'])->with('admin pages');

it('lets managers and admins into the back-office', function (string $role, string $routeName) {
    $this->actingAs(userWithRole($role))
        ->get(route($routeName))
        ->assertOk();
})->with(['manager', 'admin'])->with('admin pages');

it('forbids a customer from creating a category', function () {
    $this->actingAs(userWithRole('customer'))
        ->post(route('admin.category.store'), ['name' => 'Pirate'])
        ->assertForbidden();

    expect(Category::where('name', 'Pirate')->exists())->toBeFalse();
});

it('forbids a customer from deleting a product', function () {
    $product = Product::factory()->create();

    $this->actingAs(userWithRole('customer'))
        ->delete(route('admin.product.destroy', $product))
        ->assertForbidden();

    $this->assertModelExists($product);
});

it('shows the administration menu only to staff with the matching permissions', function () {
    $this->actingAs(userWithRole('customer'))
        ->get(route('product.index'))
        ->assertDontSee(route('admin.product.index'));

    $this->actingAs(userWithRole('manager'))
        ->get(route('product.index'))
        ->assertSee(route('admin.product.index'))
        ->assertSee(route('admin.category.index'));
});

it('assigns the customer role to newly registered users', function () {
    $this->post(route('register.store'), [
        'name' => 'Nouveau Client',
        'email' => 'client@example.com',
        'password' => 'Str0ng-Passw0rd!',
        'password_confirmation' => 'Str0ng-Passw0rd!',
    ]);

    expect(User::where('email', 'client@example.com')->firstOrFail()->hasRole('customer'))->toBeTrue();
});

it('seeds roles, permissions and one demo account per role', function () {
    $this->seed();

    expect(User::role('admin')->first()->getAllPermissions()->pluck('name')->sort()->values()->all())
        ->toBe(collect(RolePermissionSeeder::PERMISSIONS)->sort()->values()->all());

    foreach (['admin', 'manager', 'support', 'customer'] as $role) {
        $user = User::where('email', "{$role}@smartpc.test")->firstOrFail();
        expect($user->hasRole($role))->toBeTrue();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => DemoUserSeeder::PASSWORD]);
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));
    }

    expect(User::role('manager')->first()->can('product.manage'))->toBeTrue()
        ->and(User::role('support')->first()->can('product.manage'))->toBeFalse()
        ->and(Product::count())->toBeGreaterThan(0);
});
