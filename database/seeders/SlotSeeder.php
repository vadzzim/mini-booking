<?php

namespace Database\Seeders;

use App\Models\Slot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SlotSeeder extends Seeder
{
    private const DAYS = 7;
    private const FIRST_HOUR = 9;
    private const LAST_HOUR = 17; // the last slot is 17:00–18:00

    /**
     * Adds missing hourly slots for 7 days starting today (in the app timezone).
     * Existing slots and their bookings are left untouched, so it is safe to rerun.
     */
    public function run(): void
    {
        $today = Carbon::today(config('app.timezone'));

        for ($day = 0; $day < self::DAYS; $day++) {
            for ($hour = self::FIRST_HOUR; $hour <= self::LAST_HOUR; $hour++) {
                $startsAt = $today->copy()->addDays($day)->setTime($hour, 0);

                Slot::firstOrCreate(
                    ['starts_at' => $startsAt],
                    ['ends_at' => $startsAt->copy()->addHour()],
                );
            }
        }
    }
}
