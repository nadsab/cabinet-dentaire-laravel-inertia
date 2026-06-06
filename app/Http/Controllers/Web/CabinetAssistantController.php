<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CabinetAssistantRequest;
use App\Services\OpenAiCabinetAssistantService;
use Illuminate\Http\JsonResponse;
use Throwable;

class CabinetAssistantController extends Controller
{
    public function __invoke(
        CabinetAssistantRequest $request,
        OpenAiCabinetAssistantService $assistant,
    ): JsonResponse {
        $data = $request->validated();

        try {
            $answer = $assistant->answer($data['message'], $data['locale'] ?? app()->getLocale());
        } catch (Throwable $exception) {
            report($exception);

            $answer = $assistant->fallbackAnswer($data['message'], $data['locale'] ?? app()->getLocale());
        }

        return response()->json([
            'answer' => $answer,
        ]);
    }
}
