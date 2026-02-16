<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\SlotService;
use RuntimeException;

class HoldController extends Controller
{
    public function __construct(private SlotService $slotService) {}

    public function createHold(Request $request, int $id): JsonResponse
    {
        try {
            $idempotencyKey = $request->header('Idempotency-Key');
            $hold = $this->slotService->createHold($id, $idempotencyKey);
            return response()->json($hold);
        } catch (RuntimeException $e) {
            $statusCode = $e->getCode() ?? 400;
            return response()->json(['error' => $e->getMessage()], $statusCode);
        }
    }

    public function confirmHold(Request $request, int $holdId): JsonResponse
    {
        try {
            $hold = $this->slotService->confirmHold($holdId);
            return response()->json($hold);
        } catch (RuntimeException $e) {
            $statusCode = $e->getCode() ?? 400;
            return response()->json(['error' => $e->getMessage()], $statusCode);
        }
    }

    public function cancelHold(Request $request, int $holdId): JsonResponse
    {
        try {
            $hold = $this->slotService->cancelHold($holdId);
            return response()->json($hold);
        } catch (RuntimeException $e) {
            $statusCode = $e->getCode() ?? 400;
            return response()->json(['error' => $e->getMessage()], $statusCode);
        }
    }

}
