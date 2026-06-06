<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ordonnance;
use App\Services\OrdonnancePdfService;
use Illuminate\Http\Request;

/**
 * Controller web dedie au PDF ordonnance.
 *
 * Il ne construit pas le document lui-meme : il verifie l'autorisation puis
 * delegue le rendu au service PDF.
 */
class OrdonnancePdfController extends Controller
{
    public function __construct(
        private readonly OrdonnancePdfService $ordonnancePdfService,
    ) {}

    public function __invoke(Request $request, Ordonnance $ordonnance)
    {
        $this->authorize('viewPdf', $ordonnance);

        $pdf = $this->ordonnancePdfService->make($ordonnance);
        $filename = $this->ordonnancePdfService->filename($ordonnance);

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
