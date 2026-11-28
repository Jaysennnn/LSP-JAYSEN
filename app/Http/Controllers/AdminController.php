<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ParkingSlot;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'users' => User::query()->where('role', 'user')->latest()->get(),
            'bookings' => Booking::query()->with(['user', 'parkingSlot', 'payment'])->latest()->get(),
            'payments' => Payment::query()->with(['booking.user', 'booking.parkingSlot'])->latest()->get(),
            'announcements' => Announcement::query()->with('author')->latest()->get(),
            'slots' => ParkingSlot::query()->orderBy('code')->get(),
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
            'is_published' => ['nullable', 'boolean'],
        ]);

        $request->user()->announcements()->create([
            ...$validated,
            'is_published' => $request->boolean('is_published'),
        ]);

        return back()->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $announcement->update([
            ...$validated,
            'is_published' => $request->boolean('is_published'),
        ]);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
