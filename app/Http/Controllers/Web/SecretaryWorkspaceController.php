<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\InteractsWithBusinessExceptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateAvisRequest;
use App\Http\Requests\RespondReprogrammationRequest;
use App\Http\Requests\StoreAvisRequest;
use App\Http\Requests\StoreIndisponibiliteRequest;
use App\Http\Requests\UpdatePlanningSettingsRequest;
use App\Http\Requests\UpdateRendezvousPresenceRequest;
use App\Http\Requests\UpdateRendezvousStatusRequest;
use App\Http\Resources\AvisResource;
use App\Http\Resources\IndisponibiliteResource;
use App\Http\Resources\NotificationSmsResource;
use App\Http\Resources\PatientResource;
use App\Http\Resources\RendezvousResource;
use App\Models\Avis;
use App\Models\Indisponibilite;
use App\Models\Rendezvous;
use App\Services\CabinetAdministrationService;
use App\Services\PatientService;
use App\Services\RendezvousService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller web de l'espace secretaire.
 *
 * Il centralise les operations administratives : suivi des rendez-vous,
 * presence/absence, indisponibilites, moderation des avis, suivi des notifications et regles.
 */
class SecretaryWorkspaceController extends Controller
{
    use InteractsWithBusinessExceptions;

    public function __construct(
        private readonly CabinetAdministrationService $cabinetAdministrationService,
        private readonly PatientService $patientService,
        private readonly RendezvousService $rendezvousService,
        private readonly ReviewService $reviewService,
    ) {}

    public function show(Request $request): Response
    {
        abort_unless($request->user()?->role === 'SECRETAIRE', 403);

        return Inertia::render('Dashboard/Secretaire', [
            'appointments' => RendezvousResource::collection(
                $this->rendezvousService->listVisibleTo()
            )->resolve(),
            'patients' => PatientResource::collection(
                $this->patientService->listVisibleTo()
            )->resolve(),
            'blockedSlots' => IndisponibiliteResource::collection(
                $this->cabinetAdministrationService->listBlockedSlots()
            )->resolve(),
            'pendingReviews' => AvisResource::collection(
                $this->reviewService->pendingReviews()
            )->resolve(),
            'planningSettings' => $this->cabinetAdministrationService->planningSettings(),
            'smsHistory' => NotificationSmsResource::collection(
                $this->cabinetAdministrationService->recentSmsHistory()
            )->resolve(),
        ]);
    }

    public function updateAppointmentStatus(UpdateRendezvousStatusRequest $request, Rendezvous $rendezvous)
    {
        try {
            $this->rendezvousService->updateStatus($rendezvous, $request->validated()['statut']);

            return back()->with('success', __('messages.appointments.status_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function cancelAppointment(Request $request, Rendezvous $rendezvous)
    {
        $this->authorize('cancel', $rendezvous);

        try {
            $this->rendezvousService->cancel($request->user(), $rendezvous);

            return back()->with('success', __('messages.appointments.cancelled'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function updateAppointmentPresence(UpdateRendezvousPresenceRequest $request, Rendezvous $rendezvous)
    {
        $presenceStatus = $request->validated()['statut_presence']
            ?? $request->validated()['presence_statut']
            ?? null;

        if (! $presenceStatus) {
            return back()->withErrors([
                'presence' => __('messages.appointments.presence_required'),
            ]);
        }

        try {
            $this->rendezvousService->updatePresence($rendezvous, $presenceStatus);

            return back()->with('success', __('messages.appointments.presence_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function storeBlockedSlot(StoreIndisponibiliteRequest $request)
    {
        $this->cabinetAdministrationService->createBlockedSlot($request->validated());

        return back()->with('success', __('messages.blocks.created'));
    }

    public function destroyBlockedSlot(Indisponibilite $indisponibilite)
    {
        $this->authorize('delete', $indisponibilite);
        $this->cabinetAdministrationService->deleteBlockedSlot($indisponibilite);

        return back()->with('success', __('messages.blocks.deleted'));
    }

    public function updatePlanning(UpdatePlanningSettingsRequest $request)
    {
        $this->cabinetAdministrationService->updatePlanningSettings($request->validated());

        return back()->with('success', __('messages.planning.updated'));
    }

    public function moderateReview(ModerateAvisRequest $request, Avis $avis)
    {
        $this->reviewService->moderate($avis, $request->validated());

        return back()->with('success', __('messages.reviews.moderated'));
    }

    public function storeReview(StoreAvisRequest $request)
    {
        try {
            $this->reviewService->createFor($request->validated());

            return back()->with('success', __('messages.reviews.created_for_moderation'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function respondToReprogramming(
        RespondReprogrammationRequest $request,
        Rendezvous $rendezvous,
    ) {
        $data = $request->validated();

        try {
            $this->rendezvousService->respondToReprogramming(
                $request->user(),
                $rendezvous,
                $data['statut_proposition'],
                $data['date_heure_choisie'] ?? null,
            );

            return back()->with('success', __('messages.reprogramming.proposal_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }
}
