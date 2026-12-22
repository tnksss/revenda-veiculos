<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $team = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Admin, UserRole::Seller])
            ->orderByRaw('CASE WHEN role = ? THEN 0 ELSE 1 END', [UserRole::Admin->value])
            ->orderBy('name')
            ->get();

        return view('pages.about', [
            'team' => $team,
        ]);
    }
}
