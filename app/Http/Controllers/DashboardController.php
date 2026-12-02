<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ParkingSlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $section = $request->query('section');
        $activeSection = is_string($section) && in_array($section, ['dashboard', 'bookings', 'payments', 'history'], true)
            ? $section
            : 'dashboard';
        $validated = $request->validate([
            'announcement_search' => ['nullable', 'string', 'max:100'],
        ]);
        $announcementSearch = trim($validated['announcement_search'] ?? '');
        $announcements = Announcement::query();

        if ($announcementSearch !== '') {
            $searchPattern = '%'.$announcementSearch.'%';
            $announcements->where(function (Builder $query) use ($searchPattern): void {
                $query->where('title', 'like', $searchPattern)
                    ->orWhere('body', 'like', $searchPattern);
            });
        }
        $bookings = $user->bookings()->with(['parkingSlot', 'payment'])->latest()->get();
        $paymentBookings = $bookings->filter(fn (Booking $booking): bool => $booking->payment !== null || $booking->status === 'approved')->values();

        return view('dashboard', [
            'user' => $user,
            'activeSection' => $activeSection,
            'bookings' => $bookings,
            'paymentBookings' => $paymentBookings,
            'parkingSlots' => ParkingSlot::query()->where('is_active', true)->orderBy('code')->get(),
            'announcements' => $announcements->latest()->paginate(3, ['*'], 'announcement_page')->withQueryString(),
            'announcementSearch' => $announcementSearch,
        ]);
    }
}
