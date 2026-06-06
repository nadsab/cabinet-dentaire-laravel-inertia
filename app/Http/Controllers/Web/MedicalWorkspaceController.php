<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\InteractsWithBusinessExceptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHistoriqueSoinRequest;
use App\Http\Requests\StoreIndisponibiliteRequest;
use App\Http\Requests\StoreOrdonnanceRequest;
use App\Http\Requests\UpdateOdontogrammeRequest;
use App\Http\Requests\UpdatePlanningSettingsRequest;
use App\Http\Resources\AvisResource;
use App\Http\Resources\HistoriqueSoinResource;
use App\Http\Resources\IndisponibiliteResource;
use App\Http\Resources\OrdonnanceResource;
use App\Http\Resources\PatientResource;
use App\Http\Resources\RendezvousResource;
use App\Models\Indisponibilite;
use App\Models\Patient;
use App\Services\CabinetAdministrationService;
use App\Services\MedicalService;
use App\Services\PatientService;
use App\Services\RendezvousService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller web de l'espace medecin.
 *
 * Il affiche les rendez-vous confirmes, le dossier medical selectionne et les
 * regles cabinet que le medecin peut parametrer.
 */
class MedicalWorkspaceController extends Controller
{
    use InteractsWithBusinessExceptions;

    public function __construct(
        private readonly CabinetAdministrationService $cabinetAdministrationService,
        private readonly MedicalService $medicalService,
        private readonly PatientService $patientService,
        private readonly RendezvousService $rendezvousService,
    ) {}

    public function show(Request $request): Response
    {
        abort_unless($request->user()?->role === 'MEDECIN', 403);

        $patients = Patient::query()
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get();

        $selectedPatient = $this->selectedPatientFromRequest(
            $request,
            $patients->firstWhere('est_bloque', false)
        );

        return Inertia::render('Dashboard/Medecin', [
            'appointments' => RendezvousResource::collection(
                $this->rendezvousService
                    ->listVisibleTo()
                    ->where('statut', 'CONFIRME')
                    ->values()
            )->resolve(),
            'patients' => PatientResource::collection($patients)->resolve(),
            'blockedSlots' => IndisponibiliteResource::collection(
                $this->cabinetAdministrationService->listBlockedSlots()
            )->resolve(),
            'selectedPatientId' => $selectedPatient?->id,
            'dossier' => $selectedPatient ? $this->dossierPayload($selectedPatient) : null,
            'planningSettings' => $this->cabinetAdministrationService->planningSettings(),
        ]);
    }

    public function storeHistory(StoreHistoriqueSoinRequest $request)
    {
        $this->medicalService->createHistory($request->user(), $request->validated());

        return back()->with('success', __('messages.medical.history_created'));
    }

    public function storePrescription(StoreOrdonnanceRequest $request)
    {
        $this->medicalService->createPrescription($request->user(), $request->validated());

        return back()->with('success', __('messages.medical.prescription_created'));
    }

    public function updateOdontogram(UpdateOdontogrammeRequest $request, Patient $patient)
    {
        $this->medicalService->updateOdontogram($request->user(), $patient, $request->validated()['schema_dentaire']);

        return back()->with('success', __('messages.medical.odontogram_updated'));
    }

    public function unblockPatient(Request $request, Patient $patient)
    {
        try {
            $this->patientService->unblock($patient, $request->user());

            return back()->with('success', __('messages.medical.patient_unblocked'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function updatePlanning(UpdatePlanningSettingsRequest $request)
    {
        $this->cabinetAdministrationService->updatePlanningSettings($request->validated());

        return back()->with('success', __('messages.planning.updated'));
    }

    public function storeBlockedSlot(StoreIndisponibiliteRequest $request)
    {
        $this->cabinetAdministrationService->createBlockedSlot([
            ...$request->validated(),
            'medecin_id' => $request->user()->id,
        ]);

        return back()->with('success', __('messages.blocks.created'));
    }

    public function destroyBlockedSlot(Indisponibilite $indisponibilite)
    {
        $this->authorize('delete', $indisponibilite);
        $this->cabinetAdministrationService->deleteBlockedSlot($indisponibilite);

        return back()->with('success', __('messages.blocks.deleted'));
    }

    private function selectedPatientFromRequest(Request $request, ?Patient $fallback): ?Patient
    {
        if (! $request->filled('patient')) {
            return $fallback;
        }

        return Patient::query()
            ->where('est_bloque', false)
            ->find($request->integer('patient')) ?? $fallback;
    }

    private function dossierPayload(Patient $patient): array
    {
        $dossier = $this->patientService->buildDossier($patient);

        return [
            'patient' => [
                ...PatientResource::make($dossier['patient'])->resolve(),
                'rendezvous' => RendezvousResource::collection($dossier['patient']->rendezvous)->resolve(),
                'historiques_soins' => HistoriqueSoinResource::collection($dossier['patient']->historiquesSoins)->resolve(),
                'dents' => $dossier['patient']->dents->map(fn ($dent) => [
                    'id' => $dent->id,
                    'numero' => $dent->numero,
                    'etat_actuel' => $dent->etat_actuel,
                    'observation' => $dent->observation,
                    'historiques_soins' => HistoriqueSoinResource::collection($dent->historiquesSoins)->resolve(),
                ])->values(),
                'ordonnances' => OrdonnanceResource::collection($dossier['patient']->ordonnances)->resolve(),
                'avis' => AvisResource::collection($dossier['patient']->avis)->resolve(),
                'odontogramme' => [
                    'schema_dentaire' => $this->medicalService->getOdontogram($dossier['patient']),
                ],
            ],
            'resume' => $dossier['resume'],
        ];
    }
}
