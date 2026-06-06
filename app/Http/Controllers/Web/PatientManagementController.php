<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientManagementController extends Controller
{
    public function __construct(
        private readonly PatientService $patientService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('create', Patient::class);

        return Inertia::render('Patients/Index', [
            'patients' => PatientResource::collection(
                $this->patientService->listVisibleTo()
            )->resolve(),
        ]);
    }

    public function store(StorePatientRequest $request)
    {
        $this->patientService->create($request->validated());

        return to_route('patients.index')->with('success', __('messages.patients.created'));
    }

    public function update(UpdatePatientRequest $request, Patient $patient)
    {
        $this->patientService->update($patient, $request->validated());

        return to_route('patients.index')->with('success', __('messages.patients.updated'));
    }

    public function destroy(Patient $patient)
    {
        $this->authorize('delete', $patient);
        $this->patientService->delete($patient);

        return to_route('patients.index')->with('success', __('messages.patients.deleted'));
    }
}
