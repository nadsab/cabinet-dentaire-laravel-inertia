<?php

namespace App\Http\Middleware;

use App\Services\CabinetPlanningService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Propriete partagee entre toutes les pages Inertia.
     */
    public function share(Request $request): array
    {
        /** @var CabinetPlanningService $planningService */
        $planningService = app(CabinetPlanningService::class);

        return [
            ...parent::share($request),
            'cabinet' => $planningService->publicIdentityPayload(),
            'locale' => [
                'current' => app()->getLocale(),
                'default' => 'fr',
                'supported' => [
                    ['code' => 'fr', 'label' => 'FR', 'name' => 'Français', 'dir' => 'ltr'],
                    ['code' => 'en', 'label' => 'EN', 'name' => 'English', 'dir' => 'ltr'],
                    ['code' => 'ar', 'label' => 'AR', 'name' => 'العربية', 'dir' => 'rtl'],
                ],
            ],
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'patient_access_link' => $this->shouldExposeDemoLinks()
                    ? $request->session()->get('patient_access_link')
                    : null,
                'patient_download_link' => $this->shouldExposeDemoLinks()
                    ? $request->session()->get('patient_download_link')
                    : null,
            ],
        ];
    }

    private function shouldExposeDemoLinks(): bool
    {
        return config('app.debug') || app()->environment('local', 'testing');
    }
}
