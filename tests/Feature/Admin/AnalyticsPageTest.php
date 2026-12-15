<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Filament\Pages\AnalyticsPage;
use App\Models\SiteEvent;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_analytics_page_and_filter_periods(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $vehicle = Vehicle::factory()->create([
            'status' => VehicleStatus::Available,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'price' => 95000,
        ]);

        SiteEvent::create([
            'event_type' => 'vehicle_view',
            'ip_hash' => hash('sha256', 'visitor-1'),
            'vehicle_id' => $vehicle->id,
            'path' => "/veiculos/{$vehicle->slug}",
        ]);

        SiteEvent::create([
            'event_type' => 'financing_simulate',
            'ip_hash' => hash('sha256', 'visitor-1'),
            'vehicle_id' => $vehicle->id,
            'path' => "/veiculos/{$vehicle->slug}",
        ]);

        SiteEvent::create([
            'event_type' => 'whatsapp_click',
            'ip_hash' => hash('sha256', 'visitor-1'),
            'vehicle_id' => $vehicle->id,
            'path' => "/veiculos/{$vehicle->slug}",
        ]);

        $this->actingAs($admin)
            ->get(AnalyticsPage::getUrl())
            ->assertOk()
            ->assertSee('Analytics & Audiência da Vitrine')
            ->assertSee('Toyota Corolla')
            ->assertSee('Simulações de Parcela');

        Livewire::actingAs($admin)
            ->test(AnalyticsPage::class)
            ->call('setPeriod', '7')
            ->assertSet('period', '7');
    }

    public function test_non_admin_cannot_access_analytics_page(): void
    {
        $seller = User::factory()->create(['role' => UserRole::Seller]);

        $this->actingAs($seller)
            ->get(AnalyticsPage::getUrl())
            ->assertForbidden();
    }
}
