<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublicReviewRequest;
use App\Models\Avis;
use App\Models\PatientAccessToken;
use App\Models\Rendezvous;
use App\Services\PatientAccessService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientPublicReviewController extends Controller
{
    public function __construct(
        private readonly PatientAccessService $patientAccessService,
        private readonly ReviewService $reviewService,
    ) {}

    public function create(Request $request, string $token)
    {
        try {
            $accessToken = $this->patientAccessService->resolve($token, PatientAccessToken::TYPE_REVIEW);
            $rendezvous = $this->reviewableAppointment($accessToken);
        } catch (BusinessRuleException $exception) {
            return $this->invalidAccessResponse($request, $exception);
        }

        return Inertia::render('Public/PatientReview', [
            'token' => $token,
            'patient' => [
                'nom' => $accessToken->patient->nom,
                'prenom' => $accessToken->patient->prenom,
            ],
            'appointment' => [
                'id' => $rendezvous->id,
                'date_debut' => optional($rendezvous->date_debut)->toDateTimeString(),
                'medecin' => $rendezvous->medecin?->name,
            ],
        ]);
    }

    public function store(StorePublicReviewRequest $request, string $token)
    {
        try {
            $accessToken = $this->patientAccessService->resolve($token, PatientAccessToken::TYPE_REVIEW);
            $rendezvous = $this->reviewableAppointment($accessToken);

            $this->reviewService->createFor([
                'patient_id' => $accessToken->patient_id,
                'rendezvous_id' => $rendezvous->id,
                ...$request->validated(),
            ]);
            $this->patientAccessService->markUsed($accessToken);

            return to_route('patient.access.request')
                ->with('success', __('messages.reviews.public_submitted'));
        } catch (BusinessRuleException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }
    }

    private function reviewableAppointment(PatientAccessToken $accessToken): Rendezvous
    {
        $rendezvous = Rendezvous::query()
            ->with(['patient', 'medecin', 'avis'])
            ->whereKey($accessToken->related_id)
            ->first();

        if (! $rendezvous || (int) $rendezvous->patient_id !== (int) $accessToken->patient_id) {
            throw new BusinessRuleException(__('messages.reviews.invalid_link'), 403);
        }

        if ($rendezvous->presence_statut !== 'PRESENT') {
            throw new BusinessRuleException(__('messages.reviews.only_after_consultation'), 422);
        }

        if ($rendezvous->avis || Avis::query()->where('rendezvous_id', $rendezvous->id)->exists()) {
            throw new BusinessRuleException(__('messages.reviews.already_exists'), 422);
        }

        return $rendezvous;
    }

    private function invalidAccessResponse(Request $request, BusinessRuleException $exception)
    {
        return Inertia::render('Public/PatientAccessInvalid', [
            'message' => $exception->getMessage(),
            'status' => $exception->status(),
        ])->toResponse($request)->setStatusCode($exception->status());
    }
}
