<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\ParkingSlot;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'bookings' => $user->bookings()->with(['parkingSlot', 'payment'])->latest()->get(),
            'parkingSlots' => ParkingSlot::query()->where('is_active', true)->orderBy('code')->get(),
            'announcements' => Announcement::query()
                ->where('is_published', true)
                ->latest()
                ->get(),
        ]);
    }
}
