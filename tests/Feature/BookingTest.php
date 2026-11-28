<?php

namespace Tests\Feature;

use App\Models\Slot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Slot $slot;

    protected function setUp(): void
    {
        parent::setUp();

        // Fixed server time and a slot one day ahead: the result does not
        // depend on when the tests run or on the seeder.
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));

        $this->slot = Slot::create([
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(11, 0),
        ]);
    }

    public function test_free_future_slot_can_be_booked(): void
    {
        $response = $this->postJson('/api/bookings', $this->bookingData());

        $response->assertCreated();
        $response->assertJsonStructure(['id']);
        $this->assertDatabaseHas('bookings', [
            'id' => $response->json('id'),
            'slot_id' => $this->slot->id,
            'customer_name' => 'Ivan Petrov',
            'customer_email' => 'ivan@example.com',
        ]);
    }

    public function test_booking_an_already_booked_slot_returns_conflict(): void
    {
        $this->postJson('/api/bookings', $this->bookingData())->assertCreated();

        $response = $this->postJson('/api/bookings', [
            'slot_id' => $this->slot->id,
            'customer_name' => 'Anna Smirnova',
            'customer_email' => 'anna@example.com',
        ]);

        $response->assertStatus(409);
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', [
            'slot_id' => $this->slot->id,
            'customer_name' => 'Ivan Petrov',
        ]);
    }

    private function bookingData(): array
    {
        return [
            'slot_id' => $this->slot->id,
            'customer_name' => 'Ivan Petrov',
            'customer_email' => 'ivan@example.com',
        ];
    }
}
