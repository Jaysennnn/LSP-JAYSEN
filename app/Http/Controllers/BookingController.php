<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ParkingSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BookingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'approved', 403, 'Akun harus disetujui admin sebelum memesan slot.');

        $validated = $request->validate([
            'parking_slot_id' => ['required', 'integer', 'exists:parking_slots,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $slot = ParkingSlot::query()
            ->whereKey($validated['parking_slot_id'])
            ->where('is_active', true)
            ->first();

        if ($slot === null) {
            return back()->withInput()->with('error', 'Slot tidak aktif atau tidak ditemukan. Pilih slot lain yang tersedia.');
        }

        $startsAt = Carbon::parse($validated['starts_at']);
        $endsAt = Carbon::parse($validated['ends_at']);
        $hasConflict = Booking::query()
            ->where('parking_slot_id', $slot->id)
            ->where('status', 'approved')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        if ($hasConflict) {
            return back()->withInput()->with('error', 'Slot sudah disetujui untuk waktu tersebut. Ubah waktu atau pilih slot lain.');
        }

        $hours = (int) ceil($startsAt->diffInMinutes($endsAt) / 60);
        $booking = DB::transaction(function () use ($user, $slot, $startsAt, $endsAt, $hours): Booking {
            $booking = $user->bookings()->create([
                'parking_slot_id' => $slot->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_amount' => $slot->price_per_hour * $hours,
                'status' => 'pending',
            ]);
            $booking->update([
                'ticket_number' => 'PKR-'.now()->format('Y').'-'.str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT),
            ]);

            return $booking;
        });

        return redirect()->route('bookings.waiting', $booking);
    }

    public function waiting(Request $request, Booking $booking): View|RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        if ($booking->status === 'approved') {
            return redirect()->route('dashboard', ['section' => 'payments']);
        }

        if ($booking->status === 'rejected') {
            return redirect()->route('dashboard', ['section' => 'history']);
        }

        return view('booking-waiting', ['booking' => $booking]);
    }

    public function status(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return response()->json(['status' => $booking->status]);
    }

    public function submitPayment(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        abort_unless($request->user()->account_status === 'approved', 403);

        if ($booking->status !== 'approved') {
            return back()->with('error', 'Konfirmasi pembayaran hanya tersedia untuk pemesanan yang telah diterima admin.');
        }

        $rules = [
            'method' => ['required', 'in:transfer,tunai,e-wallet'],
        ];
        if ($request->input('method') === 'tunai') {
            $rules['evidence'] = ['prohibited'];
        } else {
            $rules['evidence'] = ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
        }

        $validated = $request->validate($rules);
        $evidencePath = null;
        if (isset($validated['evidence'])) {
            $evidencePath = $validated['evidence']->store('payment-evidence', 'local');
            if (! is_string($evidencePath)) {
                throw new RuntimeException('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
            }
        }

        $previousEvidencePath = null;
        try {
            $submitted = DB::transaction(function () use ($booking, $validated, $evidencePath, &$previousEvidencePath): bool {
                $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($lockedBooking->status !== 'approved') {
                    return false;
                }

                $payment = $lockedBooking->payment()->lockForUpdate()->first();
                if ($payment !== null && $payment->status !== 'rejected') {
                    return false;
                }

                $previousEvidencePath = $payment?->evidence_path;
                $reference = $validated['method'] === 'tunai'
                    ? 'TUNAI-'.$lockedBooking->ticket_number
                    : 'BUKTI-'.$lockedBooking->ticket_number;
                $paymentData = [
                    'amount' => $lockedBooking->total_amount,
                    'method' => $validated['method'],
                    'reference' => $reference,
                    'evidence_path' => $evidencePath,
                    'status' => 'pending',
                    'admin_note' => null,
                ];

                if ($payment === null) {
                    $lockedBooking->payment()->create($paymentData);
                } else {
                    $payment->update($paymentData);
                }

                return true;
            });
        } catch (Throwable $exception) {
            if ($evidencePath !== null) {
                Storage::disk('local')->delete($evidencePath);
            }

            throw $exception;
        }

        if (! $submitted) {
            if ($evidencePath !== null) {
                Storage::disk('local')->delete($evidencePath);
            }

            return back()->with('error', 'Konfirmasi pembayaran sudah dikirim atau pemesanan belum disetujui. Periksa status pemesanan Anda.');
        }

        if ($previousEvidencePath !== null && $previousEvidencePath !== $evidencePath) {
            Storage::disk('local')->delete($previousEvidencePath);
        }

        return redirect()->route('dashboard')->with('success', 'Konfirmasi pembayaran berhasil dikirim ke admin.');
    }
}
