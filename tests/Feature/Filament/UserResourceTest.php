<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('lists users, shows queue status, filters by role and active status, and hides delete on self', function () {
    $admin = User::factory()->create([
        'name' => 'Admin Principal',
        'role' => UserRole::Admin,
        'is_active' => true,
        'receives_leads' => false,
    ]);

    $sellerActive = User::factory()->create([
        'name' => 'Consultor Ativo',
        'role' => UserRole::Seller,
        'is_active' => true,
        'receives_leads' => true,
    ]);

    $sellerPaused = User::factory()->create([
        'name' => 'Consultor Pausado',
        'role' => UserRole::Seller,
        'is_active' => false,
        'receives_leads' => false,
    ]);

    $this->actingAs($admin);

    Livewire::test(ListUsers::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$admin, $sellerActive, $sellerPaused])
        ->filterTable('role', UserRole::Seller->value)
        ->assertCanSeeTableRecords([$sellerActive, $sellerPaused])
        ->assertCanNotSeeTableRecords([$admin])
        ->resetTableFilters()
        ->filterTable('is_active', true)
        ->assertCanSeeTableRecords([$admin, $sellerActive])
        ->assertCanNotSeeTableRecords([$sellerPaused])
        ->resetTableFilters()
        ->assertTableActionHidden('delete', $admin)
        ->assertTableActionVisible('delete', $sellerPaused);
});

it('creates a user with hashed password and edits without overwriting blank password', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Novo Consultor',
            'email' => 'novo.consultor@example.com',
            'phone' => '(42) 99999-1111',
            'role' => UserRole::Seller->value,
            'password' => 'secret1234',
            'receives_leads' => true,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::query()->where('email', 'novo.consultor@example.com')->firstOrFail();

    expect($created->name)->toBe('Novo Consultor')
        ->and($created->role)->toBe(UserRole::Seller)
        ->and(Hash::check('secret1234', $created->password))->toBeTrue();

    Livewire::test(EditUser::class, ['record' => $created->getRouteKey()])
        ->assertFormSet([
            'name' => 'Novo Consultor',
            'email' => 'novo.consultor@example.com',
        ])
        ->fillForm([
            'name' => 'Consultor Atualizado',
            'password' => '',
            'receives_leads' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $created->refresh();

    expect($created->name)->toBe('Consultor Atualizado')
        ->and($created->receives_leads)->toBeFalse()
        ->and(Hash::check('secret1234', $created->password))->toBeTrue();
});
