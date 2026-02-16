<?php

namespace App\Services;

use App\Models\{Slot, Hold};
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;


class SlotService
{
    public function __construct()
    {
    }
    
    public function getAvailability(): array
    {
        $cacheKey = 'slot_availability';
        
        $slots = Cache::get($cacheKey);
        if ($slots !== null) {
            return $slots;
        }
        $lock = Cache::lock($cacheKey . '_lock', 10);
        return $lock->block(10, function() use ($cacheKey) {
            $slots = Cache::get($cacheKey);
            if ($slots !== null) {
                return $slots;
            }
            $slots = Slot::select('id as slot_id', 'capacity', 'remaining')->get()->toArray();
            $ttl = rand(5, 15);
            Cache::put($cacheKey, $slots, $ttl);
            return $slots;
        });
    }
    
    public function clearCache(): void
    {
        Cache::forget('slot_availability');
    }
        
    public function createHold(int $id, string $idempotencyKey): Hold
    {
        if (empty($idempotencyKey)) {
            throw new RuntimeException('Нет ключа идемпотентности', 400);
        }
        $oldHold = Hold::where('idempotency_key', $idempotencyKey)->first();
        if ($oldHold) {
            if ($oldHold->slot_id !== $id) {
                throw new RuntimeException('Ключ идемпотентности уже использован', 400);
            }
            return $oldHold;
        }
        
        return DB::transaction(function() use ($id, $idempotencyKey) {
            $slot = Slot::lockForUpdate()->findOrFail($id);
            if ($slot->remaining < 1) {
                throw new RuntimeException('Capacity исчерпан', 409);
            }
            $newHold = [
                'slot_id' => $id,
                'idempotency_key' => $idempotencyKey,
                'status' => 'held',
                'expires_at' => now()->addMinutes(5),
            ];
            $hold = Hold::create($newHold);
            return $hold;
        });
    }
    
    public function confirmHold(int $holdId): Hold
    {
        return DB::transaction(function() use ($holdId) {
            $hold = Hold::lockForUpdate()->findorFail($holdId);
            if ($hold->status === 'confirmed') {
                return $hold;
            }
            if ($hold->status === 'cancelled') {
                throw new RuntimeException('Нельзя подтверждать отменённые холды', 400);
            }
            if ($hold->isExpired()) {
                throw new RuntimeException('Время жизни холда закончилось', 400);
            }
            $slotId = $hold->slot_id;
            
            $slot = Slot::lockforUpdate()->findOrFail($slotId);
            $countConfirmed = Hold::where(['slot_id' => $slotId, 'status' => 'confirmed'])->count();
            if ($slot->remaining < 1 || $countConfirmed >= $slot->capacity) {
                throw new RuntimeException('Capacity исчерпан', 409);
            }
            
            $slot->decrement('remaining');
            $hold->status = 'confirmed';
            $hold->save();
            
            $this->clearCache();
            
            return $hold;
        });
    }
    
    public function cancelHold(int $holdId): Hold
    {
        return DB::transaction(function() use ($holdId) {
            $hold = Hold::lockForUpdate()->findorFail($holdId);
            $slotId = $hold->slot_id;
            $slot = Slot::lockforUpdate()->findOrFail($slotId);
            if ($hold->status === 'confirmed') {
                if ($slot->remaining < $slot->capacity) {
                    $slot->increment('remaining');
                }
                $this->clearCache();
            }
            if ($hold->status !== 'confirmed') {
                $hold->status = 'cancelled';
                $hold->save();
            }
            return $hold;
        });
    }
    
}
