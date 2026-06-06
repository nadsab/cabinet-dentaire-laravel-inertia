<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\InteractsWithBusinessExceptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublicDemoPaymentRequest;
use App\Http\Requests\StorePublicRendezvousRequest;
use App\Models\Rendezvous;
use App\Services\RendezvousService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicAppointmentRequestController extends Controller
{
    use InteractsWithBusinessExceptions;

    public function __construct(
        private readonly RendezvousService $rendezvousService,
    ) {}

    public function create(Request $request): Response
    {
        $pendingPayment = $this->rendezvousService->publicPendingPaymentPayload(
            $request->session()->get('public_pending_payment_rendezvous_id')
        );

        if (! $pendingPayment) {
            $request->session()->forget('public_pending_payment_rendezvous_id');
        }

        return Inertia::render('Public/AppointmentRequest', [
            'availability' => $this->rendezvousService->disponibilitesFor(),
            'pendingPayment' => $pendingPayment,
        ]);
    }

    public function store(StorePublicRendezvousRequest $request): RedirectResponse
    {
        try {
            $rendezvous = $this->rendezvousService->createPublicRequest($request->validated());

            if ($this->rendezvousService->requiresPublicDemoPayment($rendezvous)) {
                $request->session()->put('public_pending_payment_rendezvous_id', $rendezvous->id);

                return to_route('public.appointments.create')
                    ->with('success', __('messages.appointments.public_payment_required'));
            }

            $request->session()->forget('public_pending_payment_rendezvous_id');

            return to_route('public.appointments.create')
                ->with('success', __('messages.appointments.public_requested'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }

    public function payDemo(StorePublicDemoPaymentRequest $request): RedirectResponse
    {
        $rendezvousId = $request->session()->get('public_pending_payment_rendezvous_id');
        $rendezvous = $rendezvousId ? Rendezvous::query()->find($rendezvousId) : null;

        if (! $rendezvous) {
            return to_route('public.appointments.create')
                ->withErrors(['payment' => __('messages.appointments.public_payment_unavailable')]);
        }

        try {
            $this->rendezvousService->confirmPublicDemoPayment($rendezvous);
            $request->session()->forget('public_pending_payment_rendezvous_id');

            return to_route('home')
                ->with('success', __('messages.appointments.public_payment_confirmed'));
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }
}
