<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\Leads\LeadDistributionService;
use App\Support\StoreContact;
use Illuminate\Http\RedirectResponse;

class VehicleWhatsappRedirectController extends Controller
{
    public function __invoke(string $slug, LeadDistributionService $distributionService): RedirectResponse
    {
        $vehicle = Vehicle::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->firstOrFail();

        $message = "Olá! Tenho interesse no {$vehicle->brand} {$vehicle->model} ({$vehicle->year_manufacture}/{$vehicle->year_model}) anunciado no site.";

        $assignee = $distributionService->resolveAndAdvanceWhatsappAssignee($vehicle);

        $targetUrl = ($assignee !== null && filled($assignee->phone))
            ? StoreContact::whatsappUrlTo($assignee->phone, $message)
            : StoreContact::whatsappUrl($message);

        return redirect()->away($targetUrl);
    }
}
