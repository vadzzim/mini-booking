<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'status' => $this->status(),
            'booking_id' => $this->booking?->id,
        ];
    }

    private function status(): string
    {
        if ($this->isPast()) {
            return 'past';
        }

        return $this->booking ? 'booked' : 'free';
    }
}
