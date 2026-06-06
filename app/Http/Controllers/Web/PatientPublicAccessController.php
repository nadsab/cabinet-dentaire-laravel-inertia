<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PatientAccessRequest;
use App\Models\Ordonnance;
use App\Models\PatientAccessToken;
use App\Services\CabinetPlanningService;
use App\Services\PatientAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientPublicAccessController extends Controller
{
    public function __construct(
        private readonly PatientAccessService $patientAccessService,
        private readonly CabinetPlanningService $planningService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Public/PatientAccessRequest');
    }

    public function store(PatientAccessRequest $request): RedirectResponse
    {
        try {
            $link = $this->patientAccessService->requestAccess(
                $request->validated('type'),
                $request->validated('identifier'),
                $request->validated('date_naissance'),
            );

            $response = back()->with('success', __('messages.patient_access.link_generated'));

            if ($this->shouldExposeDemoLinks()) {
                $response->with('patient_access_link', $link['url']);
            }

            return $response;
        } catch (BusinessRuleException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }
    }

    public function show(Request $request, string $token)
    {
        try {
            $accessToken = $this->patientAccessService->resolve($token);
        } catch (BusinessRuleException $exception) {
            return $this->invalidAccessResponse($request, $exception);
        }

        return match ($accessToken->type) {
            PatientAccessToken::TYPE_APPOINTMENTS => $this->appointmentsResponse($token, $accessToken),
            PatientAccessToken::TYPE_CARE_HISTORY => $this->careHistoryResponse($token, $accessToken),
            default => $this->invalidAccessResponse($request, new BusinessRuleException(
                'Ce lien ne correspond pas a un espace patient consultable.',
                403,
            )),
        };
    }

    public function requestPrescriptionDownload(Request $request, string $token, Ordonnance $ordonnance): RedirectResponse
    {
        try {
            $accessToken = $this->patientAccessService->resolve($token);

            if (! in_array($accessToken->type, [PatientAccessToken::TYPE_APPOINTMENTS, PatientAccessToken::TYPE_CARE_HISTORY], true)
                || (int) $ordonnance->patient_id !== (int) $accessToken->patient_id) {
                throw new BusinessRuleException(__('messages.patient_access.prescription_forbidden'), 403, [
                    'ordonnance' => [__('messages.patient_access.prescription_forbidden')],
                ]);
            }

            $link = $this->patientAccessService->issuePrescriptionLink($ordonnance);

            $response = back()->with('success', __('messages.patient_access.prescription_link_generated'));

            if ($this->shouldExposeDemoLinks()) {
                $response->with('patient_download_link', $link['url']);
            }

            return $response;
        } catch (BusinessRuleException $exception) {
            return back()->withErrors($exception->errors());
        }
    }

    private function appointmentsResponse(string $plainToken, PatientAccessToken $accessToken): Response
    {
        $patient = $accessToken->patient;
        $appointments = $patient->rendezvous()
            ->with(['medecin', 'avis'])
            ->orderByDesc('date_debut')
            ->get()
            ->map(fn ($appointment) => [
                'id' => $appointment->id,
                'date_debut' => optional($appointment->date_debut)->toDateTimeString(),
                'date_fin' => optional($appointment->date_fin)->toDateTimeString(),
                'statut' => $appointment->statut,
                'paiement_statut' => $appointment->paiement_statut,
                'montant_acompte' => (float) $appointment->montant_acompte,
                'montant_acompte_rembourse' => (float) $appointment->montant_acompte_rembourse,
                'date_remboursement_acompte' => optional($appointment->date_remboursement_acompte)->toDateTimeString(),
                'mode_remboursement_acompte' => $appointment->mode_remboursement_acompte,
                'presence_statut' => $appointment->presence_statut,
                'motif' => $appointment->motif,
                'medecin' => $appointment->medecin?->name,
                'reprogrammation_statut' => $appointment->reprogrammation_statut,
                'reprogrammation_date_limite_reponse' => optional($appointment->reprogrammation_date_limite_reponse)->toDateString(),
                'can_request_change' => $this->canRequestAppointmentChange($appointment),
            ]);

        return Inertia::render('Public/PatientAppointments', [
            'access' => $this->accessPayload($plainToken, $accessToken),
            'patient' => $this->publicPatientPayload($patient),
            'appointments' => $appointments,
            'rules' => [
                'delai_annulation_heures' => $this->planningService->cancellationDelayHours(),
            ],
        ]);
    }

    private function careHistoryResponse(string $plainToken, PatientAccessToken $accessToken): Response
    {
        $patient = $accessToken->patient;
        $histories = $patient->historiquesSoins()
            ->with(['medecin', 'dent', 'rendezvous'])
            ->orderByDesc('date_soin')
            ->get()
            ->map(fn ($history) => [
                'id' => $history->id,
                'titre' => $history->titre,
                'categorie_soin' => $history->categorie_soin,
                'description' => $history->description,
                'date_soin' => optional($history->date_soin)->toDateString(),
                'numero_dent' => $history->numero_dent,
                'medecin' => $history->medecin?->name,
            ]);
        $prescriptions = $patient->ordonnances()
            ->with(['medecin', 'rendezvous'])
            ->orderByDesc('date_prescription')
            ->get()
            ->map(fn ($prescription) => [
                'id' => $prescription->id,
                'titre' => $prescription->titre ?: 'Ordonnance',
                'date_prescription' => optional($prescription->date_prescription)->toDateString(),
                'medecin' => $prescription->medecin?->name,
            ]);

        return Inertia::render('Public/PatientCareHistory', [
            'access' => $this->accessPayload($plainToken, $accessToken),
            'patient' => $this->publicPatientPayload($patient),
            'histories' => $histories,
            'prescriptions' => $prescriptions,
        ]);
    }

    private function accessPayload(string $plainToken, PatientAccessToken $accessToken): array
    {
        return [
            'token' => $plainToken,
            'type' => $accessToken->type,
            'expires_at' => optional($accessToken->expires_at)->toDateTimeString(),
        ];
    }

    private function publicPatientPayload($patient): array
    {
        return [
            'nom' => $patient->nom,
            'prenom' => $patient->prenom,
        ];
    }

    private function canRequestAppointmentChange($appointment): bool
    {
        if (! in_array($appointment->statut, ['DEMANDE', 'CONFIRME'], true)) {
            return false;
        }

        return now()->diffInHours($appointment->date_debut, false) >= $this->planningService->cancellationDelayHours();
    }

    private function invalidAccessResponse(Request $request, BusinessRuleException $exception)
    {
        return Inertia::render('Public/PatientAccessInvalid', [
            'message' => $exception->getMessage(),
            'status' => $exception->status(),
        ])->toResponse($request)->setStatusCode($exception->status());
    }

    private function shouldExposeDemoLinks(): bool
    {
        return config('app.debug') || app()->environment('local', 'testing');
    }
}
