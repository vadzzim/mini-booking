<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Slot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            // 'numeric' rejects JSON true, which 'integer' alone would accept as 1.
            'slot_id' => ['required', 'numeric', 'integer', 'exists:slots,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
        ]);

        $slot = Slot::findOrFail($data['slot_id']);

        if ($slot->isPast()) {
            return $this->conflict('Этот слот уже прошёл, выберите другое время.');
        }

        // The unique index on bookings.slot_id decides the winner when two
        // requests try to book the same free slot at the same time.
        try {
            $booking = Booking::create($data);
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains($e->getMessage(), 'bookings.slot_id')) {
                throw $e;
            }

            return $this->conflict('Этот слот уже забронирован, выберите другое время.');
        }

        return response()->json(['id' => $booking->id], 201);
    }

    public function destroy(string $id): Response
    {
        Booking::findOrFail($id)->delete();

        return response()->noContent();
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 409);
    }
}
