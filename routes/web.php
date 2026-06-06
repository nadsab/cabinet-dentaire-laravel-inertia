<?php

use App\Http\Controllers\Web\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Web\Auth\NewPasswordController;
use App\Http\Controllers\Web\Auth\PasswordResetLinkController;
use App\Http\Controllers\Web\Auth\RegisteredUserController;
use App\Http\Controllers\Web\CabinetAssistantController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\MedicalWorkspaceController;
use App\Http\Controllers\Web\OrdonnancePdfController;
use App\Http\Controllers\Web\PatientManagementController;
use App\Http\Controllers\Web\PatientPublicAccessController;
use App\Http\Controllers\Web\PatientPublicPrescriptionController;
use App\Http\Controllers\Web\PatientPublicReviewController;
use App\Http\Controllers\Web\PublicAppointmentRequestController;
use App\Http\Controllers\Web\RendezvousManagementController;
use App\Http\Controllers\Web\SecretaryWorkspaceController;
use App\Http\Middleware\NoStoreSensitiveResponse;
use Illuminate\Support\Facades\Route;

// Page publique : statistiques de vitrine et redirection des utilisateurs deja connectes.
Route::get('/', HomeController::class)->name('home');
Route::get('/demande-rendez-vous', [PublicAppointmentRequestController::class, 'create'])->name('public.appointments.create');
Route::post('/demande-rendez-vous', [PublicAppointmentRequestController::class, 'store'])
    ->middleware('throttle:8,1')
    ->name('public.appointments.store');
Route::post('/demande-rendez-vous/paiement-demo', [PublicAppointmentRequestController::class, 'payDemo'])
    ->middleware('throttle:6,1')
    ->name('public.appointments.payment.demo');
Route::get('/espace-patient', [PatientPublicAccessController::class, 'create'])->name('patient.access.request');
Route::post('/espace-patient', [PatientPublicAccessController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('patient.access.store');
Route::get('/espace-patient/{token}', [PatientPublicAccessController::class, 'show'])
    ->middleware(NoStoreSensitiveResponse::class)
    ->name('patient.access.show');
Route::post('/espace-patient/{token}/ordonnances/{ordonnance}/lien', [PatientPublicAccessController::class, 'requestPrescriptionDownload'])
    ->middleware(['throttle:6,1', NoStoreSensitiveResponse::class])
    ->name('patient.prescriptions.request');
Route::get('/patient/ordonnances/{ordonnance}/telecharger/{token}', [PatientPublicPrescriptionController::class, 'download'])
    ->middleware(NoStoreSensitiveResponse::class)
    ->name('patient.prescriptions.download');
Route::get('/patient/avis/{token}', [PatientPublicReviewController::class, 'create'])
    ->middleware(NoStoreSensitiveResponse::class)
    ->name('patient.reviews.create');
Route::post('/patient/avis/{token}', [PatientPublicReviewController::class, 'store'])
    ->middleware(['throttle:6,1', NoStoreSensitiveResponse::class])
    ->name('patient.reviews.store');
Route::post('/assistant/cabinet', CabinetAssistantController::class)
    ->middleware('throttle:10,1')
    ->name('assistant.cabinet');

// Authentification web classique : session Laravel, pas d'API REST separee.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
});

// Tout le flux metier passe par ce groupe protege.
// Les FormRequest valident les donnees, les policies verifient les droits,
// puis les controllers deleguent les regles au service concerne.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Espace medecin : consultation, dossier medical, odontogramme, ordonnances et planning.
    Route::get('/dashboard/medecin', [MedicalWorkspaceController::class, 'show'])->name('dashboard.medecin');
    Route::post('/dashboard/medecin/historiques-soins', [MedicalWorkspaceController::class, 'storeHistory'])->name('dashboard.medecin.histories.store');
    Route::post('/dashboard/medecin/ordonnances', [MedicalWorkspaceController::class, 'storePrescription'])->name('dashboard.medecin.prescriptions.store');
    Route::post('/dashboard/medecin/indisponibilites', [MedicalWorkspaceController::class, 'storeBlockedSlot'])->name('dashboard.medecin.blocks.store');
    Route::delete('/dashboard/medecin/indisponibilites/{indisponibilite}', [MedicalWorkspaceController::class, 'destroyBlockedSlot'])->name('dashboard.medecin.blocks.destroy');
    Route::put('/dashboard/medecin/planning', [MedicalWorkspaceController::class, 'updatePlanning'])->name('dashboard.medecin.planning.update');
    Route::put('/dashboard/medecin/patients/{patient}/odontogramme', [MedicalWorkspaceController::class, 'updateOdontogram'])->name('dashboard.medecin.odontogram.update');
    Route::put('/dashboard/medecin/patients/{patient}/deblocage', [MedicalWorkspaceController::class, 'unblockPatient'])->name('dashboard.medecin.patients.unblock');

    // Espace secretaire : suivi operationnel des RDV, absences, avis, SMS et indisponibilites.
    Route::get('/dashboard/secretaire', [SecretaryWorkspaceController::class, 'show'])->name('dashboard.secretaire');
    Route::put('/dashboard/secretaire/rendezvous/{rendezvous}/statut', [SecretaryWorkspaceController::class, 'updateAppointmentStatus'])->name('dashboard.secretaire.rendezvous.status');
    Route::delete('/dashboard/secretaire/rendezvous/{rendezvous}', [SecretaryWorkspaceController::class, 'cancelAppointment'])->name('dashboard.secretaire.rendezvous.cancel');
    Route::put('/dashboard/secretaire/rendezvous/{rendezvous}/presence', [SecretaryWorkspaceController::class, 'updateAppointmentPresence'])->name('dashboard.secretaire.rendezvous.presence');
    Route::post('/dashboard/secretaire/indisponibilites', [SecretaryWorkspaceController::class, 'storeBlockedSlot'])->name('dashboard.secretaire.blocks.store');
    Route::delete('/dashboard/secretaire/indisponibilites/{indisponibilite}', [SecretaryWorkspaceController::class, 'destroyBlockedSlot'])->name('dashboard.secretaire.blocks.destroy');
    Route::put('/dashboard/secretaire/planning', [SecretaryWorkspaceController::class, 'updatePlanning'])->name('dashboard.secretaire.planning.update');
    Route::post('/dashboard/secretaire/avis', [SecretaryWorkspaceController::class, 'storeReview'])->name('dashboard.secretaire.reviews.store');
    Route::put('/dashboard/secretaire/avis/{avis}', [SecretaryWorkspaceController::class, 'moderateReview'])->name('dashboard.secretaire.reviews.update');
    Route::put('/dashboard/secretaire/rendezvous/{rendezvous}/reprogrammation', [SecretaryWorkspaceController::class, 'respondToReprogramming'])->name('dashboard.secretaire.reprogramming.update');

    // CRUD simple des dossiers patients.
    Route::get('/patients', [PatientManagementController::class, 'index'])->name('patients.index');
    Route::post('/patients', [PatientManagementController::class, 'store'])->name('patients.store');
    Route::put('/patients/{patient}', [PatientManagementController::class, 'update'])->name('patients.update');
    Route::delete('/patients/{patient}', [PatientManagementController::class, 'destroy'])->name('patients.destroy');

    // Gestion transversale des rendez-vous.
    Route::get('/rendezvous', [RendezvousManagementController::class, 'index'])->name('rendezvous.index');
    Route::post('/rendezvous', [RendezvousManagementController::class, 'store'])->name('rendezvous.store');
    Route::put('/rendezvous/{rendezvous}/statut', [RendezvousManagementController::class, 'updateStatus'])->name('rendezvous.status');
    Route::put('/rendezvous/{rendezvous}/paiement', [RendezvousManagementController::class, 'updatePayment'])->name('rendezvous.payment');
    Route::put('/rendezvous/{rendezvous}/presence', [RendezvousManagementController::class, 'updatePresence'])->name('rendezvous.presence');
    Route::delete('/rendezvous/{rendezvous}', [RendezvousManagementController::class, 'destroy'])->name('rendezvous.destroy');

    // Sortie PDF : le fichier est genere a la demande, sans stockage permanent.
    Route::get('/ordonnances/{ordonnance}/pdf', OrdonnancePdfController::class)->name('ordonnances.pdf');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
