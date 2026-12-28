<?php

declare(strict_types=1);

use App\Filament\Actions\ViewVehicleMinimumPriceAction;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;

uses(RefreshDatabase::class);

it('hides action when no vehicle is resolved', function () {
    $action = ViewVehicleMinimumPriceAction::make(fn () => null, 'test_context');

    expect($action->isVisible())->toBeFalse();
});

it('builds negotiation floor form when minimum_price is set and fallback when null', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $host = new class extends Component implements HasForms
    {
        use InteractsWithForms;

        public function render(): string
        {
            return '';
        }
    };

    $withFloor = Vehicle::factory()->create([
        'price' => 100000,
        'minimum_price' => 92000,
    ]);

    $actionWithFloor = ViewVehicleMinimumPriceAction::make(fn () => $withFloor, 'floor_test');
    expect($actionWithFloor->isVisible())->toBeTrue();

    $formWithFloor = $actionWithFloor->getForm(Form::make($host));
    $schemaWithFloor = $formWithFloor->getComponents();

    expect($schemaWithFloor)->toHaveCount(1)
        ->and((string) $schemaWithFloor[0]->getContent())->toContain('Piso Autorizado:')
        ->and((string) $schemaWithFloor[0]->getContent())->toContain('R$ 92.000,00')
        ->and((string) $schemaWithFloor[0]->getContent())->toContain('até R$ 8.000,00');

    $withoutFloor = Vehicle::factory()->create([
        'price' => 85000,
        'minimum_price' => null,
    ]);

    $actionWithoutFloor = ViewVehicleMinimumPriceAction::make(fn () => $withoutFloor, 'no_floor_test');
    $formWithoutFloor = $actionWithoutFloor->getForm(Form::make($host));
    $schemaWithoutFloor = $formWithoutFloor->getComponents();

    expect($schemaWithoutFloor)->toHaveCount(1)
        ->and((string) $schemaWithoutFloor[0]->getContent())->toContain('Nenhum piso mínimo pré-autorizado foi cadastrado');
});
