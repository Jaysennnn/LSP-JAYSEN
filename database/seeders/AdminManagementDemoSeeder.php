<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ParkingSlot;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminManagementDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('Password123!');
        $users = [];

        foreach (range(1, 50) as $number) {
            $accountStatus = $number <= 20
                ? 'pending'
                : ($number <= 35 ? 'approved' : 'rejected');

            $users[] = User::query()->firstOrCreate(
                ['email' => sprintf('demo.user.%03d@parkir.test', $number)],
                [
                    'name' => sprintf('Pengguna Demo %03d', $number),
                    'password' => $password,
                    'role' => 'user',
                    'account_status' => $accountStatus,
                ],
            );
        }

        $slots = ParkingSlot::query()->where('is_active', true)->orderBy('code')->get()->values();

        if ($slots->isEmpty()) {
            throw new RuntimeException('Slot aktif diperlukan untuk membuat data demo pemesanan.');
        }

        foreach (range(1, 50) as $number) {
            $slot = $slots[($number - 1) % $slots->count()];
            $user = $users[($number - 1) % count($users)];
            $bookingStatus = $number <= 20
                ? 'pending'
                : ($number <= 35 ? 'approved' : 'rejected');
            $startsAt = now()->subDays(70 - $number)->setTime(8, 0);
            $createdAt = now()->subDays(50 - $number);

            Booking::query()->firstOrCreate(
                ['ticket_number' => sprintf('PKR-DEMO-BOOK-%03d', $number)],
                [
                    'user_id' => $user->id,
                    'parking_slot_id' => $slot->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->copy()->addHours(2),
                    'total_amount' => $slot->price_per_hour * 2,
                    'status' => $bookingStatus,
                    'admin_note' => $bookingStatus === 'rejected' ? 'Contoh data demo.' : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );
        }

        foreach (range(1, 50) as $number) {
            $slot = $slots[($number - 1) % $slots->count()];
            $user = $users[($number - 1) % count($users)];
            $startsAt = now()->subDays(200 + $number)->setTime(9, 0);
            $createdAt = now()->subDays(50 - $number);
            $booking = Booking::query()->firstOrCreate(
                ['ticket_number' => sprintf('PKR-DEMO-PAY-%03d', $number)],
                [
                    'user_id' => $user->id,
                    'parking_slot_id' => $slot->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->copy()->addHours(2),
                    'total_amount' => $slot->price_per_hour * 2,
                    'status' => 'approved',
                    'admin_note' => 'Pemesanan contoh untuk data pembayaran demo.',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );
            $paymentStatus = $number <= 20
                ? 'pending'
                : ($number <= 35 ? 'approved' : 'rejected');
            $method = ['transfer', 'e-wallet', 'tunai'][($number - 1) % 3];

            Payment::query()->firstOrCreate(
                ['booking_id' => $booking->id],
                [
                    'amount' => $booking->total_amount,
                    'method' => $method,
                    'reference' => sprintf('DEMO-REF-%03d', $number),
                    'status' => $paymentStatus,
                    'admin_note' => $paymentStatus === 'rejected' ? 'Contoh data demo.' : null,
                ],
            );
        }
    }
}
