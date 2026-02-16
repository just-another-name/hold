<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\SlotService;

class AvailabilityController extends Controller
{
    public function __construct(private SlotService $slotService) {}
    
    public function getAvailability(): JsonResponse
    {
        $slots = $this->slotService->getAvailability();
        return response()->json($slots);
    }
}
