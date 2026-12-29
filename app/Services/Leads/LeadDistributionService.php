<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class LeadDistributionService
{
    public function isRoundRobinEnabled(): bool
    {
        return config('services.leads.distribution_mode', 'round_robin') === 'round_robin';
    }

    /**
     * @return Collection<int, User>
     */
    public function eligibleSellers(): Collection
    {
        return User::query()
            ->where('role', UserRole::Seller)
            ->where('is_active', true)
            ->where('receives_leads', true)
            ->orderBy('id')
            ->get();
    }

    public function resolveNextAssignee(?Vehicle $vehicle = null): ?User
    {
        if (
            $vehicle !== null
            && $vehicle->isConsigned()
            && $vehicle->consignment_lead_routing === 'direct'
            && $vehicle->consignment_seller_id !== null
        ) {
            $directSeller = User::query()
                ->whereKey($vehicle->consignment_seller_id)
                ->where('is_active', true)
                ->first();

            if ($directSeller !== null) {
                return $directSeller;
            }
        }

        if (! $this->isRoundRobinEnabled()) {
            return null;
        }

        $activeSellers = $this->eligibleSellers();

        if ($activeSellers->isEmpty()) {
            return null;
        }

        $lastQueueSellerId = Lead::query()
            ->whereNotNull('assigned_to')
            ->whereIn('assigned_to', $activeSellers->pluck('id'))
            ->where(function ($query): void {
                $query->whereNull('vehicle_id')
                    ->orWhereHas('vehicle', function ($vehQuery): void {
                        $vehQuery->where('consignment_lead_routing', '!=', 'direct')
                            ->orWhereNull('consignment_lead_routing');
                    });
            })
            ->latest('id')
            ->value('assigned_to');

        if ($lastQueueSellerId === null) {
            return $activeSellers->first();
        }

        $currentIndex = $activeSellers->search(fn (User $seller): bool => $seller->id === (int) $lastQueueSellerId);

        if ($currentIndex === false || $currentIndex + 1 >= $activeSellers->count()) {
            return $activeSellers->first();
        }

        return $activeSellers->get($currentIndex + 1);
    }

    public function resolveAndAdvanceWhatsappAssignee(Vehicle $vehicle): ?User
    {
        if (
            $vehicle->isConsigned()
            && $vehicle->consignment_lead_routing === 'direct'
            && $vehicle->consignment_seller_id !== null
        ) {
            $directSeller = User::query()
                ->whereKey($vehicle->consignment_seller_id)
                ->where('is_active', true)
                ->first();

            if ($directSeller !== null && filled($directSeller->phone)) {
                return $directSeller;
            }
        }

        if (! $this->isRoundRobinEnabled()) {
            return null;
        }

        $whatsappSellers = $this->eligibleSellers()
            ->filter(fn (User $seller): bool => filled($seller->phone))
            ->values();

        if ($whatsappSellers->isEmpty()) {
            return null;
        }

        return Cache::lock('leads:whatsapp_round_robin_lock', 5)->block(3, function () use ($whatsappSellers): User {
            $lastSellerId = Cache::get('leads:last_whatsapp_seller_id');

            if ($lastSellerId === null) {
                $chosen = $whatsappSellers->first();
            } else {
                $currentIndex = $whatsappSellers->search(fn (User $seller): bool => $seller->id === (int) $lastSellerId);

                $chosen = ($currentIndex === false || $currentIndex + 1 >= $whatsappSellers->count())
                    ? $whatsappSellers->first()
                    : $whatsappSellers->get($currentIndex + 1);
            }

            if (! $chosen instanceof User) {
                throw new \RuntimeException('Nenhum vendedor disponível para distribuição de leads.');
            }

            Cache::forever('leads:last_whatsapp_seller_id', $chosen->id);

            return $chosen;
        });
    }
}
