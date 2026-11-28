<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ParkingSlot;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParkingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_and_admins_can_log_in_and_logout_to_their_role_home(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'pending']);
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_registration_and_full_booking_payment_approval_flow(): void
    {
        Storage::fake('local');

        $this->post(route('register.store'), [
            'name' => 'Dina Parkir',
            'email' => 'dina@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'dina@example.test')->firstOrFail();
        $this->assertSame('pending', $user->account_status);
        $this->get(route('dashboard'))->assertOk()->assertSee('Menunggu verifikasi');

        $startsAt = now()->addDay()->startOfHour();
        $endsAt = $startsAt->copy()->addHours(2);
        $slot = ParkingSlot::query()->create(['code' => 'A-01', 'area' => 'Utara', 'price_per_hour' => 5000]);
        $this->post(route('bookings.store'), [
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $this->actingAs($admin)->patch(route('admin.accounts.update', $user), ['status' => 'approved'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Pendaftaran pengguna');
        $this->assertSame('approved', $user->fresh()->account_status);
        $user->refresh();

        $this->actingAs($user)->post(route('bookings.store'), [
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('dashboard'));

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertSame(10000, $booking->total_amount);
        $this->assertMatchesRegularExpression('/^PKR-\d{4}-\d{6}$/', $booking->ticket_number);
        $this->get(route('dashboard'))->assertOk()->assertSee($booking->ticket_number);

        $this->actingAs($admin)->patch(route('admin.bookings.update', $booking), ['status' => 'approved'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('A-01')->assertSee($booking->ticket_number);
        $this->assertSame('approved', $booking->fresh()->status);

        $this->actingAs($user)->post(route('payments.store', $booking), [
            'method' => 'transfer',
            'evidence' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertRedirect(route('dashboard'));

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame(10000, $payment->amount);
        $this->assertSame('BUKTI-'.$booking->ticket_number, $payment->reference);
        Storage::disk('local')->assertExists($payment->evidence_path);
        $oldEvidencePath = $payment->evidence_path;
        $this->actingAs($admin)->get(route('admin.payments.evidence', $payment))
            ->assertDownload('bukti-'.$booking->ticket_number.'.jpg');

        $this->actingAs($admin)->patch(route('admin.payments.update', $payment), [
            'status' => 'rejected',
            'admin_note' => 'Referensi transaksi belum cocok.',
        ])->assertSessionHas('success');
        $this->assertSame('rejected', $payment->fresh()->status);

        $this->actingAs($user)->post(route('payments.store', $booking), [
            'method' => 'transfer',
            'evidence' => UploadedFile::fake()->image('transfer-baru.jpg'),
        ])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('BUKTI-'.$booking->ticket_number, $payment->fresh()->reference);
        Storage::disk('local')->assertMissing($oldEvidencePath);
        Storage::disk('local')->assertExists($payment->fresh()->evidence_path);

        $this->actingAs($admin)->patch(route('admin.payments.update', $payment), ['status' => 'approved'])
            ->assertSessionHas('success');
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('BUKTI-'.$booking->ticket_number);
        $this->assertSame('approved', $payment->fresh()->status);
    }

    public function test_admin_cannot_approve_overlapping_approved_booking(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'B-01', 'area' => 'Selatan', 'price_per_hour' => 5000]);
        $startsAt = now()->addDay()->startOfHour();
        $existing = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'total_amount' => 10000,
            'status' => 'approved',
        ]);
        $pending = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt->copy()->addMinutes(30),
            'ends_at' => $startsAt->copy()->addHours(3),
            'total_amount' => 15000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.bookings.update', $pending), ['status' => 'approved'])
            ->assertSessionHas('error');

        $this->assertSame('approved', $existing->fresh()->status);
        $this->assertSame('pending', $pending->fresh()->status);

        $this->patch(route('admin.bookings.update', $pending), [
            'status' => 'rejected',
            'admin_note' => 'Silakan pilih waktu lain.',
        ])->assertSessionHas('success');
        $this->assertSame('rejected', $pending->fresh()->status);
    }

    public function test_cash_payment_uses_ticket_number_without_manual_reference(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'E-01', 'area' => 'Barat', 'price_per_hour' => 5000]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-000123',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Unggah bukti pembayaran')
            ->assertSee('Metode tunai tidak memerlukan bukti.');
        $this->post(route('payments.store', $booking), [
            'method' => 'tunai',
            'evidence' => UploadedFile::fake()->image('not-needed.jpg'),
        ])->assertSessionHasErrors('evidence');

        $this->actingAs($user)->post(route('payments.store', $booking), [
            'method' => 'tunai',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('tunai', $payment->method);
        $this->assertSame('TUNAI-PKR-2026-000123', $payment->reference);
        $this->assertNull($payment->evidence_path);
    }

    public function test_bank_transfer_requires_a_valid_image_or_pdf_receipt(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'F-01', 'area' => 'Barat', 'price_per_hour' => 5000]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-000124',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);

        $this->actingAs($user)->post(route('payments.store', $booking), ['method' => 'transfer'])
            ->assertSessionHasErrors('evidence');
        $this->post(route('payments.store', $booking), [
            'method' => 'transfer',
            'evidence' => UploadedFile::fake()->create('receipt.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('evidence');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_user_cannot_access_another_users_payment_or_admin_actions(): void
    {
        $owner = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $otherUser = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'C-01', 'area' => 'Timur', 'price_per_hour' => 5000]);
        $booking = $owner->bookings()->create([
            'parking_slot_id' => $slot->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);

        $this->actingAs($otherUser)->post(route('payments.store', $booking), [
            'method' => 'transfer',
            'reference' => 'NOT-MINE',
        ])->assertNotFound();

        $this->patch(route('admin.accounts.update', $owner), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
    }

    public function test_admin_can_create_update_publish_and_delete_announcements(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Tambah pengumuman');

        $this->post(route('admin.announcements.store'), [
            'title' => 'Jadwal libur',
            'body' => 'Area parkir tutup pada hari Minggu.',
            'is_published' => '1',
        ])->assertSessionHas('success');

        $announcement = Announcement::query()->firstOrFail();
        $this->assertTrue($announcement->is_published);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Jadwal baru',
            'body' => 'Area buka kembali hari Senin.',
        ])->assertSessionHas('success');
        $this->assertFalse($announcement->fresh()->is_published);
        $this->assertSame('Jadwal baru', $announcement->fresh()->title);

        $this->delete(route('admin.announcements.destroy', $announcement))->assertSessionHas('success');
        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_rejected_account_can_login_to_see_status_but_cannot_book(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'pending']);
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'D-01', 'area' => 'Barat', 'price_per_hour' => 5000]);

        $this->actingAs($admin)->patch(route('admin.accounts.update', $user), ['status' => 'rejected'])
            ->assertSessionHas('success');

        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->assertSee('Pendaftaran ditolak');
        $this->post(route('bookings.store'), [
            'parking_slot_id' => $slot->id,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
        ])->assertForbidden();
    }
}
