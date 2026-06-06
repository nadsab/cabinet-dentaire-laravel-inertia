<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $query = $request->query();

        return match ($request->user()->role) {
            'MEDECIN' => redirect()->route('dashboard.medecin', $query),
            'SECRETAIRE' => redirect()->route('dashboard.secretaire', $query),
            default => redirect()->route('home'),
        };
    }
}
