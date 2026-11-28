<?php

namespace App\Http\Controllers;

use App\Http\Resources\SlotResource;
use App\Models\Slot;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SlotController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $slots = Slot::with('booking:id,slot_id')->orderBy('starts_at')->get();

        return SlotResource::collection($slots);
    }
}
