<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\InteractsWithBusinessExceptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRendezvousRequest;
use App\Http\Requests\UpdateRendezvousPaymentRequest;
use App\Http\Requests\UpdateRendezvousPresenceRequest;
use App\Http\Requests\UpdateRendezvousStatusRequest;
use App\Http\Resources\PatientResource;
use App\Http\Resources\RendezvousResource;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Services\RendezvousService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RendezvousManagementController extends Controller
{
    use InteractsWithBusinessExceptions;

    public function __construct(
        private readonly RendezvousService $rendezvousService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewDailyList', Rendezvous::class);

        return Inertia::render('Rendezvous/Index', [
            'appointments' => RendezvousResource::collection(
                $this->rendezvousService->listVisibleTo()
            )->resolve(),
            'patients' => PatientResource::collection(
                Patient::query()->orderBy('nom')->orderBy('prenom')->get()
            )->resolve(),
            'medecins' => $this->rendezvousService->availableDoctors()->values(),
            'planningMeta' => $this->rendezvousService->disponibilitesFor()['meta'],
        ]);
    }

    public function store(StoreRendezvousRequest $request)
    {
        try {
            $this->rendezvousService->createFor($request->validated());

            return to_route('rendezvous.index')->with('success', __('messages.appointments.created'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function updateStatus(UpdateRendezvousStatusRequest $request, Rendezvous $rendezvous)
    {
        try {
            $this->rendezvousService->updateStatus($rendezvous, $request->validated()['statut']);

            return to_route('rendezvous.index')->with('success', __('messages.appointments.status_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function updatePayment(UpdateRendezvousPaymentRequest $request, Rendezvous $rendezvous)
    {
        $data = $request->validated();
        $paymentStatus = $data['statut_paiement']
            ?? $data['paiement_statut']
            ?? 'PAYE';

        try {
            $this->rendezvousService->updatePayment($request->user(), $rendezvous, $paymentStatus, $data);

            return to_route('rendezvous.index')->with('success', __('messages.appointments.payment_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function updatePresence(UpdateRendezvousPresenceRequest $request, Rendezvous $rendezvous)
    {
        $presenceStatus = $request->validated()['statut_presence']
            ?? $request->validated()['presence_statut']
            ?? null;

        if (! $presenceStatus) {
            return back()->withErrors([
                'statut_presence' => __('messages.appointments.presence_required'),
            ]);
        }

        try {
            $this->rendezvousService->updatePresence($rendezvous, $presenceStatus);

            return to_route('rendezvous.index')->with('success', __('messages.appointments.presence_updated'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function destroy(Request $request, Rendezvous $rendezvous)
    {
        $this->authorize('cancel', $rendezvous);

        try {
            $this->rendezvousService->cancel($request->user(), $rendezvous);

            return to_route('rendezvous.index')->with('success', __('messages.appointments.cancelled'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }
}
