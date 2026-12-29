<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resolves StoreSetting urls, address, iframe extraction, and defaults', function () {
    $empty = new StoreSetting();

    expect($empty->fullAddress())->toBe('')
        ->and($empty->facadePhotoUrl())->toBeNull()
        ->and($empty->resolvedMapsUrl())->toBeNull()
        ->and($empty->resolvedWazeUrl())->toBeNull()
        ->and($empty->resolvedMapsEmbedUrl())->toBeNull()
        ->and($empty->resolvedInstagramUrl())->toBeNull()
        ->and($empty->resolvedFacebookUrl())->toBeNull();

    $defaults = StoreSetting::fromDefaults();
    expect($defaults->name)->not->toBeEmpty();

    $setting = StoreSetting::create([
        'name' => 'Tobias Veículos',
        'address' => 'Av. Manoel Ribas, 1000',
        'neighborhood' => 'Centro',
        'city_state' => 'Guarapuava - PR',
        'zip_code' => '85010-000',
        'facade_photo' => 'store/facade.jpg',
        'maps_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=12345"></iframe>',
        'instagram_url' => '@tobiasveiculos',
        'facebook_url' => 'facebook.com/tobiasveiculos',
    ]);

    expect($setting->maps_embed_url)->toBe('https://www.google.com/maps/embed?pb=12345')
        ->and($setting->fullAddress())->toBe('Av. Manoel Ribas, 1000 • Centro • Guarapuava - PR • CEP 85010-000')
        ->and($setting->facadePhotoUrl())->toContain('store/facade.jpg')
        ->and($setting->resolvedMapsUrl())->toContain('google.com/maps/search')
        ->and($setting->resolvedWazeUrl())->toContain('waze.com/ul')
        ->and($setting->resolvedMapsEmbedUrl())->toBe('https://www.google.com/maps/embed?pb=12345')
        ->and($setting->resolvedInstagramUrl())->toBe('https://instagram.com/tobiasveiculos')
        ->and($setting->resolvedFacebookUrl())->toBe('https://facebook.com/tobiasveiculos');

    $setting->fill([
        'maps_url' => 'https://maps.app.goo.gl/custom',
        'waze_url' => 'https://waze.com/ul/custom',
        'maps_embed_url' => 'https://example.com/not-an-embed',
        'instagram_url' => 'https://instagram.com/oficial',
        'facebook_url' => 'https://facebook.com/oficial',
    ]);

    expect($setting->resolvedMapsUrl())->toBe('https://maps.app.goo.gl/custom')
        ->and($setting->resolvedWazeUrl())->toBe('https://waze.com/ul/custom')
        ->and($setting->resolvedMapsEmbedUrl())->toContain('output=embed')
        ->and($setting->resolvedInstagramUrl())->toBe('https://instagram.com/oficial')
        ->and($setting->resolvedFacebookUrl())->toBe('https://facebook.com/oficial');

    $setting->instagram_url = 'instagram.com/semhttps';
    expect($setting->resolvedInstagramUrl())->toBe('https://instagram.com/semhttps');
});

it('handles User photoUrl, initials, roles, and relationships', function () {
    $user = User::factory()->create([
        'name' => 'Carlos Eduardo Silva',
        'role' => UserRole::Seller,
        'photo_path' => null,
        'is_active' => true,
    ]);

    expect($user->isAdmin())->toBeFalse()
        ->and($user->photoUrl())->toBeNull()
        ->and($user->initials())->toBe('CS')
        ->and($user->assignedLeads())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class)
        ->and($user->vehicles())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);

    $user->name = 'Ana';
    $user->photo_path = 'users/ana.jpg';

    expect($user->initials())->toBe('A')
        ->and($user->photoUrl())->toContain('users/ana.jpg');
});

it('builds Lead whatsapp url with and without vehicle and normalizes country code', function () {
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'HR-V',
    ]);

    $withVehicle = Lead::factory()->create([
        'name' => 'Lucas',
        'phone' => '(42) 99999-1234',
        'vehicle_id' => $vehicle->id,
    ]);

    expect($withVehicle->whatsapp_url)
        ->toContain('https://wa.me/5542999991234?text=')
        ->toContain(urlencode('Honda HR-V'));

    $withoutVehicle = Lead::factory()->create([
        'name' => 'Marcos',
        'phone' => '5542988887777',
        'vehicle_id' => null,
    ]);

    expect($withoutVehicle->whatsapp_url)
        ->toContain('https://wa.me/5542988887777?text=')
        ->toContain(urlencode('nossos veículos'));
});
