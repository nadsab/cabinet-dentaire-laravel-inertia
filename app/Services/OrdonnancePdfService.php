<?php

namespace App\Services;

use App\Models\Ordonnance;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Service responsable du rendu PDF des ordonnances.
 *
 * Le controller reste fin : il controle l'acces puis demande ici un PDF pret a
 * afficher ou telecharger. Les donnees sont toujours relues depuis la base pour
 * generer un document fiable et a jour.
 */
class OrdonnancePdfService
{
    public function __construct(
        private readonly CabinetPlanningService $planningService,
    ) {}

    public function make(Ordonnance $ordonnance): DomPdfWrapper
    {
        $ordonnance->loadMissing(['patient', 'medecin', 'rendezvous']);

        return Pdf::loadView('pdf.ordonnance', [
            'ordonnance' => $ordonnance,
            'patient' => $ordonnance->patient,
            'medecin' => $ordonnance->medecin,
            'cabinet' => $this->cabinetIdentity(),
            'prescriptions' => $this->prescriptionLines($ordonnance),
        ])->setPaper('a4');
    }

    public function filename(Ordonnance $ordonnance): string
    {
        $patientName = str($ordonnance->patient?->nom.'-'.$ordonnance->patient?->prenom)
            ->ascii()
            ->slug('-')
            ->value();

        $date = optional($ordonnance->date_prescription)->format('Y-m-d') ?? now()->format('Y-m-d');

        return "ordonnance-{$patientName}-{$date}.pdf";
    }

    private function cabinetIdentity(): array
    {
        $identity = $this->planningService->publicIdentityPayload();

        return [
            'nom' => $identity['nom'],
            'adresse' => $identity['adresse'],
            'telephone' => $identity['telephone'],
            'email' => $identity['email'],
        ];
    }

    /**
     * Transforme le contenu libre de l'ordonnance en lignes imprimables.
     * Cela garde la saisie simple pour le medecin et produit un PDF lisible.
     */
    private function prescriptionLines(Ordonnance $ordonnance): array
    {
        $lines = preg_split('/\R/u', trim((string) $ordonnance->contenu)) ?: [];

        return collect($lines)
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
