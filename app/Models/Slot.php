<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Slot extends Model
{
    protected $fillable = ['starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    // A slot that starts now or earlier can no longer be booked.
    public function isPast(): bool
    {
        return $this->starts_at->lte(now());
    }
}
