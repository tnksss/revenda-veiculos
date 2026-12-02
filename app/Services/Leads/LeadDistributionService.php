<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;

class LeadDistributionService
{
    public function isRoundRobinEnabled(): bool
    {
        return config('services.leads.distribution_mode', 'round_robin') === 'round_robin';
    }

    public function resolveNextAssignee(): ?User
    {
        if (! $this->isRoundRobinEnabled()) {
            return null;
        }

        $activeSellers = User::query()
            ->where('role', UserRole::Seller)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($activeSellers->isEmpty()) {
            return null;
        }

        $lastAssignedSellerId = Lead::query()
            ->whereNotNull('assigned_to')
            ->whereIn('assigned_to', $activeSellers->pluck('id'))
            ->latest('id')
            ->value('assigned_to');

        if ($lastAssignedSellerId === null) {
            return $activeSellers->first();
        }

        $currentIndex = $activeSellers->search(fn (User $seller): bool => $seller->id === (int) $lastAssignedSellerId);

        if ($currentIndex === false || $currentIndex + 1 >= $activeSellers->count()) {
            return $activeSellers->first();
        }

        return $activeSellers->get($currentIndex + 1);
    }
}
