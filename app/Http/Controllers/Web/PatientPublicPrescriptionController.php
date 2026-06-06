<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Ordonnance;
use App\Models\PatientAccessToken;
use App\Services\OrdonnancePdfService;
use App\Services\PatientAccessService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientPublicPrescriptionController extends Controller
{
    public function __construct(
        private readonly PatientAccessService $patientAccessService,
        private readonly OrdonnancePdfService $ordonnancePdfService,
    ) {}

    public function download(Request $request, Ordonnance $ordonnance, string $token)
    {
        try {
            $accessToken = $this->patientAccessService->resolve(
                $token,
                PatientAccessToken::TYPE_PRESCRIPTION,
                $ordonnance->id,
            );

            if ((int) $accessToken->patient_id !== (int) $ordonnance->patient_id) {
                throw new BusinessRuleException(__('messages.patient_access.prescription_forbidden'), 403);
            }
        } catch (BusinessRuleException $exception) {
            return Inertia::render('Public/PatientAccessInvalid', [
                'message' => $exception->getMessage(),
                'status' => $exception->status(),
            ])->toResponse($request)->setStatusCode($exception->status());
        }

        $pdf = $this->ordonnancePdfService->make($ordonnance);

        return $pdf->download($this->ordonnancePdfService->filename($ordonnance));
    }
}
