<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Avis;
use App\Models\Patient;
use App\Models\User;
use App\Services\CabinetPlanningService;
use App\Services\RendezvousService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly RendezvousService $rendezvousService,
        private readonly CabinetPlanningService $planningService,
    ) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Public/Home', [
            'stats' => [
                ...$this->rendezvousService->dashboardSummary(),
                'patients' => Patient::query()->count(),
                'reviews_validated' => Avis::query()->where('statut', 'VALIDE')->count(),
            ],
            'roleAvailability' => [
                'doctor_exists' => User::query()->where('role', 'MEDECIN')->exists(),
                'secretary_exists' => User::query()->where('role', 'SECRETAIRE')->exists(),
            ],
            'cabinetContact' => $this->planningService->publicContactPayload(),
        ]);
    }
}
