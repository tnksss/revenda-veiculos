<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class VehicleShareKitController extends Controller
{
    public function __invoke(Vehicle $vehicle): View
    {
        $title = trim("{$vehicle->brand} {$vehicle->model}".($vehicle->version ? " {$vehicle->version}" : ''));
        $year = "{$vehicle->year_manufacture}/{$vehicle->year_model}";
        $mileage = number_format((int) $vehicle->mileage, 0, ',', '.').' km';
        $price = 'R$ '.number_format((float) $vehicle->price, 2, ',', '.');
        $priceShort = 'R$ '.number_format((float) $vehicle->price, 0, ',', '.');

        $transmission = $vehicle->transmission?->getLabel()
            ?? (is_object($vehicle->transmission) && method_exists($vehicle->transmission, 'label')
                ? $vehicle->transmission->label()
                : ($vehicle->transmission?->value ?? 'Não informado'));

        $fuel = $vehicle->fuel_type?->getLabel()
            ?? (is_object($vehicle->fuel_type) && method_exists($vehicle->fuel_type, 'label')
                ? $vehicle->fuel_type->label()
                : ($vehicle->fuel_type?->value ?? 'Não informado'));

        $allPhotos = $vehicle->getMedia('gallery')
            ->map(fn ($media): string => $media->getUrl('large') ?: $media->getUrl())
            ->filter()
            ->values()
            ->all();

        $storyPhotos = array_slice($allPhotos, 0, 2);
        $carouselPhotos = array_slice($allPhotos, 1, 4);
        $photoUrl = $allPhotos[0] ?? '';
        $logoUrl = file_exists(public_path('logo-tobias.png'))
            ? asset('logo-tobias.png')
            : (file_exists(public_path('images/watermark.png')) ? asset('images/watermark.png') : null);

        $baseUrl = route('catalog.show', ['slug' => $vehicle->slug]);
        $whatsappUrl = $baseUrl.'?utm_source=whatsapp_share';
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=6&data='.urlencode($whatsappUrl);

        $whatsappText = implode("\n", [
            "*{$title} — {$year}*",
            '',
            "• Quilometragem: {$mileage}",
            "• Câmbio: {$transmission}",
            "• Combustível: {$fuel}",
            "• Valor: *{$price}*",
            '',
            'Aceitamos seu usado na troca e simulamos financiamento na hora.',
            '',
            'Veja todas as fotos e detalhes:',
            $whatsappUrl,
        ]);

        $brandTag = '#'.Str::slug((string) $vehicle->brand, '');
        $modelTag = '#'.Str::slug((string) $vehicle->model, '');

        $instagramText = implode("\n", [
            'Acabou de chegar na Tobias Veículos!',
            '',
            "{$title} ({$year})",
            "{$mileage} | {$transmission} | {$priceShort}",
            '',
            'Quer simular financiamento ou avaliar seu carro na troca?',
            'Chama no direct ou acesse o link na bio.',
            '',
            trim("#tobiasveiculos {$brandTag} {$modelTag} #seminovos #carrosguarapuava #guarapuava #carrosavenda"),
        ]);

        return view('admin.vehicles.share-kit', [
            'vehicle' => $vehicle,
            'title' => $title,
            'year' => $year,
            'mileage' => $mileage,
            'price' => $price,
            'transmission' => $transmission,
            'fuel' => $fuel,
            'photoUrl' => $photoUrl,
            'storyPhotos' => $storyPhotos,
            'carouselPhotos' => $carouselPhotos,
            'logoUrl' => $logoUrl,
            'baseUrl' => $baseUrl,
            'whatsappUrl' => $whatsappUrl,
            'qrUrl' => $qrUrl,
            'whatsappText' => $whatsappText,
            'instagramText' => $instagramText,
            'fileSlug' => Str::slug("{$vehicle->brand}-{$vehicle->model}-{$vehicle->year_model}"),
        ]);
    }
}
