<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ParkingSlot;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'section' => ['nullable', 'in:dashboard,accounts,bookings,payments,announcements,slots'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'method' => ['nullable', 'in:transfer,e-wallet,tunai'],
            'slot' => ['nullable', 'integer', 'exists:parking_slots,id'],
        ]);
        $activeSection = $validated['section'] ?? 'dashboard';
        $filters = [
            'search' => trim($validated['search'] ?? ''),
            'status' => $validated['status'] ?? '',
            'method' => $validated['method'] ?? '',
        ];
        $searchPattern = '%'.$filters['search'].'%';
        $sectionData = [];

        if ($activeSection === 'dashboard') {
            $sectionData['overview'] = [
                'pendingAccounts' => User::query()->where('role', 'user')->where('account_status', 'pending')->count(),
                'pendingBookings' => Booking::query()->where('status', 'pending')->count(),
                'pendingPayments' => Payment::query()->where('status', 'pending')->count(),
                'activeSlots' => ParkingSlot::query()->where('is_active', true)->count(),
                'totalSlots' => ParkingSlot::query()->count(),
                'announcements' => Announcement::query()->count(),
            ];
        } elseif ($activeSection === 'accounts') {
            $users = User::query()->where('role', 'user');

            if ($filters['search'] !== '') {
                $users->where(function (Builder $query) use ($searchPattern): void {
                    $query->where('name', 'like', $searchPattern)
                        ->orWhere('email', 'like', $searchPattern);
                });
            }

            if ($filters['status'] !== '') {
                $users->where('account_status', $filters['status']);
            }

            $sectionData['users'] = $users->latest()->paginate(15)->withQueryString();
        } elseif ($activeSection === 'bookings') {
            $bookings = Booking::query()->with(['user', 'parkingSlot', 'payment']);

            if ($filters['search'] !== '') {
                $bookings->where(function (Builder $query) use ($searchPattern): void {
                    $query->where('ticket_number', 'like', $searchPattern)
                        ->orWhereHas('user', function (Builder $userQuery) use ($searchPattern): void {
                            $userQuery->where('name', 'like', $searchPattern)
                                ->orWhere('email', 'like', $searchPattern);
                        })
                        ->orWhereHas('parkingSlot', function (Builder $slotQuery) use ($searchPattern): void {
                            $slotQuery->where('code', 'like', $searchPattern)
                                ->orWhere('area', 'like', $searchPattern);
                        });
                });
            }

            if ($filters['status'] !== '') {
                $bookings->where('status', $filters['status']);
            }

            $sectionData['bookings'] = $bookings->latest()->paginate(15)->withQueryString();
        } elseif ($activeSection === 'payments') {
            $payments = Payment::query()->with(['booking.user', 'booking.parkingSlot']);

            if ($filters['search'] !== '') {
                $payments->where(function (Builder $query) use ($searchPattern): void {
                    $query->where('reference', 'like', $searchPattern)
                        ->orWhereHas('booking', function (Builder $bookingQuery) use ($searchPattern): void {
                            $bookingQuery->where('ticket_number', 'like', $searchPattern)
                                ->orWhereHas('user', function (Builder $userQuery) use ($searchPattern): void {
                                    $userQuery->where('name', 'like', $searchPattern)
                                        ->orWhere('email', 'like', $searchPattern);
                                });
                        });
                });
            }

            if ($filters['status'] !== '') {
                $payments->where('status', $filters['status']);
            }

            if ($filters['method'] !== '') {
                $payments->where('method', $filters['method']);
            }

            $sectionData['payments'] = $payments->latest()->paginate(15)->withQueryString();
        } elseif ($activeSection === 'announcements') {
            $announcements = Announcement::query()->with('author');

            if ($filters['search'] !== '') {
                $announcements->where(function (Builder $query) use ($searchPattern): void {
                    $query->where('title', 'like', $searchPattern)
                        ->orWhere('body', 'like', $searchPattern);
                });
            }

            $sectionData['announcements'] = $announcements->latest()->paginate(15)->withQueryString();
        } else {
            $sectionData['slots'] = ParkingSlot::query()->withCount('bookings')->orderBy('code')->get();

            if (isset($validated['slot'])) {
                $selectedSlot = ParkingSlot::query()->findOrFail($validated['slot']);
                $sectionData['selectedSlot'] = $selectedSlot;
                $sectionData['slotBookings'] = $selectedSlot->bookings()
                    ->with(['user', 'payment'])
                    ->latest()
                    ->paginate(15)
                    ->withQueryString();
            }
        }

        return view('admin.dashboard', [
            'activeSection' => $activeSection,
            'filters' => $filters,
            ...$sectionData,
        ]);
    }

    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
        ]);

        if ($user->role !== 'user' || $user->account_status !== 'pending') {
            return back()->with('error', 'Hanya pendaftaran pengguna yang masih menunggu dapat diverifikasi.');
        }

        $user->update(['account_status' => $validated['status']]);

        return back()->with('success', 'Status pendaftaran '.$user->name.' berhasil diperbarui.');
    }

    public function updateBooking(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'Hanya pemesanan yang masih menunggu dapat diverifikasi.');
        }

        $collision = false;
        $alreadyReviewed = false;
        DB::transaction(function () use ($booking, $validated, &$collision, &$alreadyReviewed): void {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($lockedBooking->status !== 'pending') {
                $alreadyReviewed = true;

                return;
            }

            $slot = ParkingSlot::query()->whereKey($lockedBooking->parking_slot_id)->lockForUpdate()->firstOrFail();

            if ($validated['status'] === 'approved') {
                $collision = Booking::query()
                    ->where('parking_slot_id', $slot->id)
                    ->where('status', 'approved')
                    ->where('id', '!=', $lockedBooking->id)
                    ->where('starts_at', '<', $lockedBooking->ends_at)
                    ->where('ends_at', '>', $lockedBooking->starts_at)
                    ->exists();
            }

            if ($collision) {
                return;
            }

            $lockedBooking->update([
                'status' => $validated['status'],
                'admin_note' => $validated['admin_note'] ?? null,
            ]);
        });

        if ($alreadyReviewed) {
            return back()->with('error', 'Pemesanan ini sudah diverifikasi. Muat ulang halaman untuk melihat status terbaru.');
        }

        if ($collision) {
            return back()->with('error', 'Pemesanan tidak dapat diterima karena slot sudah disetujui untuk waktu yang bertabrakan. Tolak pesanan ini atau minta pengguna memilih waktu lain.');
        }

        return back()->with('success', 'Status pemesanan #'.$booking->id.' berhasil diperbarui.');
    }

    public function updatePayment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($payment->status !== 'pending' || $payment->booking->status !== 'approved') {
            return back()->with('error', 'Hanya pembayaran tertunda untuk pemesanan yang diterima dapat diverifikasi.');
        }

        $payment->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? null,
        ]);

        return back()->with('success', 'Status pembayaran untuk pesanan #'.$payment->booking_id.' berhasil diperbarui.');
    }

    public function downloadPaymentEvidence(Payment $payment): StreamedResponse
    {
        abort_if($payment->evidence_path === null, 404, 'Bukti pembayaran tidak tersedia untuk pembayaran ini.');
        abort_unless(Storage::disk('local')->exists($payment->evidence_path), 404, 'Berkas bukti pembayaran tidak ditemukan.');

        $extension = pathinfo($payment->evidence_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $payment->evidence_path,
            'bukti-'.$payment->booking->ticket_number.'.'.$extension,
        );
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $request->user()->announcements()->create([
            ...$validated,
            'is_published' => true,
        ]);

        return back()->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $announcement->update([
            ...$validated,
            'is_published' => true,
        ]);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
