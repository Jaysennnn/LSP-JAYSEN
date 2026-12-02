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

    public function test_guest_can_view_announcements_regardless_of_legacy_publication_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $admin->announcements()->create([
            'title' => 'Jadwal operasional',
            'body' => 'Area parkir buka pukul delapan.',
            'is_published' => true,
        ]);
        $admin->announcements()->create([
            'title' => 'Pengumuman lampau',
            'body' => 'Pengumuman lama tetap dapat dibaca.',
            'is_published' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Jadwal operasional')
            ->assertSee('Area parkir buka pukul delapan.')
            ->assertSee('Pengumuman lampau')
            ->assertSee('Pengumuman lama tetap dapat dibaca.');
        $this->assertGuest();
    }

    public function test_homepage_shows_only_the_five_most_recent_announcements(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);

        for ($number = 1; $number <= 6; $number++) {
            $publishedAt = now()->addSeconds($number);
            $announcement = $admin->announcements()->create([
                'title' => "Pengumuman {$number}",
                'body' => "Isi pengumuman {$number}.",
                'is_published' => $number !== 6,
            ]);
            $announcement->forceFill([
                'created_at' => $publishedAt,
                'updated_at' => $publishedAt,
            ])->saveQuietly();
        }

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Cari pengumuman')
            ->assertSee('type="search"', false)
            ->assertSee('aria-label="Pengumuman berikutnya"', false)
            ->assertSee('Video panduan pemesanan')
            ->assertSee('<video controls preload="none"', false)
            ->assertDontSee('<details', false)
            ->assertSee('data-public-announcement', false);

        foreach (range(2, 6) as $number) {
            $response->assertSee("Pengumuman {$number}");
        }

        $response->assertDontSee('Pengumuman 1');
    }

    public function test_user_dashboard_shows_announcements_with_legacy_unpublished_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $admin->announcements()->create([
            'title' => 'Pengumuman lama untuk pengguna',
            'body' => 'Informasi ini tetap dapat dibaca.',
            'is_published' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengumuman lama untuk pengguna')
            ->assertSee('Informasi ini tetap dapat dibaca.');
    }

    public function test_user_can_search_announcements_by_title_or_body(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $admin->announcements()->create([
            'title' => 'Keyword pada judul',
            'body' => 'Informasi operasional area parkir.',
        ]);
        $admin->announcements()->create([
            'title' => 'Perubahan jadwal',
            'body' => 'Keyword pada isi pengumuman.',
        ]);
        $admin->announcements()->create([
            'title' => 'Keyword informasi tambahan',
            'body' => 'Detail tambahan untuk pengguna.',
        ]);
        $admin->announcements()->create([
            'title' => 'Informasi umum',
            'body' => 'Keyword muncul pada isi tambahan.',
        ]);
        $admin->announcements()->create([
            'title' => 'Informasi lainnya',
            'body' => 'Tidak berhubungan dengan pencarian.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['announcement_search' => 'Keyword']))
            ->assertOk()
            ->assertSee("Selamat datang, {$user->name}")
            ->assertDontSee('Akun: Disetujui')
            ->assertSee('Cari pengumuman')
            ->assertSee('Keyword pada judul')
            ->assertSee('Keyword pada isi pengumuman.')
            ->assertSee('Keyword informasi tambahan')
            ->assertSee('Pengumuman berikutnya')
            ->assertSee('Pemesanan')
            ->assertSee('Pembayaran')
            ->assertSee('Riwayat')
            ->assertDontSee('denah-parkir.svg')
            ->assertDontSee('Informasi lainnya');
    }

    public function test_user_can_reach_older_announcements_through_dashboard_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);

        foreach (range(1, 16) as $number) {
            $createdAt = now()->addSeconds($number);
            $announcement = $admin->announcements()->create([
                'title' => sprintf('Riwayat pengumuman %02d', $number),
                'body' => 'Isi pengumuman.',
            ]);
            $announcement->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('dashboard', ['announcement_search' => 'Riwayat pengumuman']))
            ->assertOk()
            ->assertSee('Riwayat pengumuman 16')
            ->assertSee('Riwayat pengumuman 14')
            ->assertDontSee('Riwayat pengumuman 13')
            ->assertSee('announcement_page=2', false)
            ->assertSee('announcement_search=Riwayat', false)
            ->assertDontSee('page-item', false);

        $this->get(route('dashboard', [
            'announcement_search' => 'Riwayat pengumuman',
            'announcement_page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Riwayat pengumuman 13')
            ->assertSee('Riwayat pengumuman 11')
            ->assertDontSee('Riwayat pengumuman 14')
            ->assertSee('announcement_page=1', false)
            ->assertSee('announcement_page=3', false);

        $this->get(route('dashboard', [
            'announcement_search' => 'Riwayat pengumuman',
            'announcement_page' => 6,
        ]))
            ->assertOk()
            ->assertSee('Riwayat pengumuman 01')
            ->assertDontSee('Riwayat pengumuman 16');
    }

    public function test_user_dashboard_separates_booking_payment_and_history_sections(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'F-01', 'area' => 'Timur', 'price_per_hour' => 5000]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-123456',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee("Selamat datang, {$user->name}");

        $this->actingAs($user)
            ->get(route('dashboard', ['section' => 'bookings']))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee(route('dashboard', ['section' => 'bookings']), false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee("Selamat datang, {$user->name}")
            ->assertSee('Pesan slot parkir')
            ->assertDontSee('Unggah bukti pembayaran')
            ->assertDontSee($booking->ticket_number);

        $this->get(route('dashboard', ['section' => 'payments']))
            ->assertOk()
            ->assertDontSee("Selamat datang, {$user->name}")
            ->assertSee('Unggah bukti pembayaran')
            ->assertSee($booking->ticket_number)
            ->assertDontSee('Riwayat pemesanan');

        $this->get(route('dashboard', ['section' => 'history']))
            ->assertOk()
            ->assertDontSee("Selamat datang, {$user->name}")
            ->assertSee('Riwayat pemesanan')
            ->assertSee($booking->ticket_number)
            ->assertDontSee('Unggah bukti pembayaran');
    }

    public function test_booking_waiting_and_status_are_private_and_rejection_returns_to_history(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $otherUser = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'G-01', 'area' => 'Barat', 'price_per_hour' => 5000]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-123457',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('bookings.waiting', $booking))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin')
            ->assertSee('spinner-border');
        $this->getJson(route('bookings.status', $booking))
            ->assertOk()
            ->assertExactJson(['status' => 'pending']);

        $this->actingAs($otherUser)
            ->getJson(route('bookings.status', $booking))
            ->assertNotFound();
        $this->get(route('bookings.waiting', $booking))->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'rejected'])
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->getJson(route('bookings.status', $booking))
            ->assertOk()
            ->assertExactJson(['status' => 'rejected']);
        $this->get(route('bookings.waiting', $booking))
            ->assertRedirect(route('dashboard', ['section' => 'history']));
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
        $this->get(route('dashboard'))->assertOk()->assertSee('Pendaftaran sedang ditinjau.');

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
        $this->actingAs($admin)->get(route('admin.dashboard', ['section' => 'accounts']))
            ->assertOk()
            ->assertSee('Pendaftaran pengguna');
        $this->assertSame('approved', $user->fresh()->account_status);
        $user->refresh();

        $bookingResponse = $this->actingAs($user)->post(route('bookings.store'), [
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
        ]);

        $booking = Booking::query()->firstOrFail();
        $bookingResponse->assertRedirect(route('bookings.waiting', $booking));
        $this->assertSame('pending', $booking->status);
        $this->assertSame(10000, $booking->total_amount);
        $this->assertMatchesRegularExpression('/^PKR-\d{4}-\d{6}$/', $booking->ticket_number);
        $this->get(route('bookings.waiting', $booking))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin')
            ->assertSee('spinner-border');
        $this->getJson(route('bookings.status', $booking))
            ->assertOk()
            ->assertExactJson(['status' => 'pending']);
        $this->get(route('dashboard', ['section' => 'history']))->assertOk()->assertSee($booking->ticket_number);

        $this->actingAs($admin)->patch(route('admin.bookings.update', $booking), ['status' => 'approved'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.dashboard', ['section' => 'bookings']))
            ->assertOk()
            ->assertSee('A-01')
            ->assertSee($booking->ticket_number);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->actingAs($user)->getJson(route('bookings.status', $booking))
            ->assertOk()
            ->assertExactJson(['status' => 'approved']);
        $this->get(route('bookings.waiting', $booking))
            ->assertRedirect(route('dashboard', ['section' => 'payments']));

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
        $this->actingAs($user)->get(route('dashboard', ['section' => 'payments']))->assertOk()->assertSee('BUKTI-'.$booking->ticket_number);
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
        $this->actingAs($user)->get(route('dashboard', ['section' => 'payments']))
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

    public function test_admin_can_create_update_and_delete_announcements_without_publication_controls(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $this->actingAs($admin);
        $this->get(route('admin.dashboard', ['section' => 'announcements']))
            ->assertOk()
            ->assertSee('Tambah pengumuman');

        $this->post(route('admin.announcements.store'), [
            'title' => 'Jadwal libur',
            'body' => 'Area parkir tutup pada hari Minggu.',
        ])->assertSessionHas('success');

        $announcement = Announcement::query()->firstOrFail();
        $this->assertTrue($announcement->is_published);
        $announcement->update(['is_published' => false]);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Jadwal baru',
            'body' => 'Area buka kembali hari Senin.',
        ])->assertSessionHas('success');
        $this->assertTrue($announcement->fresh()->is_published);
        $this->assertSame('Jadwal baru', $announcement->fresh()->title);

        $this->delete(route('admin.announcements.destroy', $announcement))->assertSessionHas('success');
        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_admin_default_dashboard_welcomes_admin_and_summarizes_pending_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'pending']);
        $activeSlot = ParkingSlot::query()->create([
            'code' => 'A-01',
            'area' => 'Utara',
            'price_per_hour' => 5000,
            'is_active' => true,
        ]);
        ParkingSlot::query()->create([
            'code' => 'B-01',
            'area' => 'Selatan',
            'price_per_hour' => 7000,
            'is_active' => false,
        ]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $activeSlot->id,
            'ticket_number' => 'PKR-2026-990050',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'pending',
        ]);
        $booking->payment()->create([
            'amount' => 5000,
            'method' => 'transfer',
            'reference' => 'OVERVIEW-REF',
            'status' => 'pending',
        ]);
        $admin->announcements()->create([
            'title' => 'Dashboard announcement',
            'body' => 'Announcement count for the overview.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('overview', [
                'pendingAccounts' => 1,
                'pendingBookings' => 1,
                'pendingPayments' => 1,
                'activeSlots' => 1,
                'totalSlots' => 2,
                'announcements' => 1,
            ])
            ->assertSee("Selamat datang, {$admin->name}")
            ->assertSee('Slot parkir aktif')
            ->assertSee(route('admin.dashboard', ['section' => 'accounts']), false);
    }

    public function test_admin_can_open_separate_dashboard_sections_from_top_navigation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertDontSee('Panel Admin')
            ->assertSee("Selamat datang, {$admin->name}")
            ->assertSee('Verifikasi pendaftaran')
            ->assertDontSee('Belum ada pendaftaran.');
        $this->get(route('admin.dashboard', ['section' => 'accounts']))
            ->assertOk()
            ->assertSee('Pendaftaran pengguna')
            ->assertSee('Belum ada pendaftaran.')
            ->assertDontSee('Belum ada pemesanan.');
        $this->get(route('admin.dashboard', ['section' => 'bookings']))
            ->assertOk()
            ->assertSee('Belum ada pemesanan.')
            ->assertDontSee('Pendaftaran pengguna');
        $this->get(route('admin.dashboard', ['section' => 'payments']))
            ->assertOk()
            ->assertSee('Belum ada konfirmasi pembayaran.')
            ->assertDontSee('Tambah pengumuman');
        $this->get(route('admin.dashboard', ['section' => 'announcements']))
            ->assertOk()
            ->assertSee('Tambah pengumuman')
            ->assertDontSee('name="is_published"', false)
            ->assertDontSee('Status tayang')
            ->assertDontSee('Belum ada pendaftaran.');
        $this->get(route('admin.dashboard', ['section' => 'slots']))
            ->assertOk()
            ->assertSee('Data referensi')
            ->assertDontSee('slotHistoryModal')
            ->assertDontSee('Tambah pengumuman');
    }

    public function test_admin_can_view_booking_history_for_a_selected_parking_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create([
            'code' => 'A-01',
            'area' => 'Utara',
            'price_per_hour' => 5000,
            'is_active' => true,
        ]);
        $otherSlot = ParkingSlot::query()->create([
            'code' => 'A-02',
            'area' => 'Utara',
            'price_per_hour' => 5000,
            'is_active' => true,
        ]);
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-991001',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);
        $booking->payment()->create([
            'amount' => 5000,
            'method' => 'transfer',
            'reference' => 'SLOT-HISTORY-REF',
            'status' => 'approved',
        ]);
        $user->bookings()->create([
            'parking_slot_id' => $otherSlot->id,
            'ticket_number' => 'PKR-2026-991002',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
            'total_amount' => 5000,
            'status' => 'rejected',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['section' => 'slots', 'slot' => $slot->id]))
            ->assertOk()
            ->assertSee('class="modal fade"', false)
            ->assertSee('id="slotHistoryModal"', false)
            ->assertSee('Riwayat pemesanan')
            ->assertSee('PKR-2026-991001')
            ->assertSee($user->name)
            ->assertSee('transfer')
            ->assertSee('1 pemesanan')
            ->assertDontSee('PKR-2026-991002');
    }

    public function test_admin_can_search_and_filter_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        User::factory()->create([
            'name' => 'Searchable Pending User',
            'email' => 'searchable-pending@example.test',
            'role' => 'user',
            'account_status' => 'pending',
        ]);
        User::factory()->create([
            'name' => 'Searchable Approved User',
            'email' => 'searchable-approved@example.test',
            'role' => 'user',
            'account_status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'section' => 'accounts',
                'search' => 'searchable',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee('Searchable Pending User')
            ->assertDontSee('Searchable Approved User');
    }

    public function test_admin_can_search_and_filter_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'SEARCH-01', 'area' => 'Utara', 'price_per_hour' => 5000]);
        $startsAt = now()->addDay();
        $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-990001',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'total_amount' => 5000,
            'status' => 'pending',
        ]);
        $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-990002',
            'starts_at' => $startsAt->copy()->addDays(2),
            'ends_at' => $startsAt->copy()->addDays(2)->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'section' => 'bookings',
                'search' => 'PKR-2026-990001',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee('PKR-2026-990001')
            ->assertDontSee('PKR-2026-990002');
    }

    public function test_admin_can_search_and_filter_payments_by_status_and_method(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'approved']);
        $slot = ParkingSlot::query()->create(['code' => 'PAYMENT-01', 'area' => 'Selatan', 'price_per_hour' => 5000]);
        $startsAt = now()->addDay();
        $booking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-990003',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);
        $otherBooking = $user->bookings()->create([
            'parking_slot_id' => $slot->id,
            'ticket_number' => 'PKR-2026-990004',
            'starts_at' => $startsAt->copy()->addDays(2),
            'ends_at' => $startsAt->copy()->addDays(2)->addHour(),
            'total_amount' => 5000,
            'status' => 'approved',
        ]);
        $booking->payment()->create([
            'amount' => 5000,
            'method' => 'transfer',
            'reference' => 'FILTER-REF-001',
            'status' => 'pending',
        ]);
        $otherBooking->payment()->create([
            'amount' => 5000,
            'method' => 'tunai',
            'reference' => 'FILTER-REF-002',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'section' => 'payments',
                'search' => 'FILTER-REF',
                'status' => 'pending',
                'method' => 'transfer',
            ]))
            ->assertOk()
            ->assertSee('FILTER-REF-001')
            ->assertDontSee('FILTER-REF-002');
    }

    public function test_admin_can_search_announcements_regardless_of_legacy_publication_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        $admin->announcements()->create([
            'title' => 'Filterable draft announcement',
            'body' => 'Draft content for administrator search.',
            'is_published' => false,
        ]);
        $admin->announcements()->create([
            'title' => 'Filterable published announcement',
            'body' => 'Published content for administrator search.',
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'section' => 'announcements',
                'search' => 'Filterable',
            ]))
            ->assertOk()
            ->assertSee('Filterable draft announcement')
            ->assertSee('Filterable published announcement');
    }

    public function test_admin_lists_are_paginated_and_keep_search_query(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'approved']);
        foreach (range(1, 16) as $number) {
            $createdAt = now()->subSeconds($number);
            User::factory()->create([
                'name' => sprintf('Paginated User %02d', $number),
                'email' => sprintf('paginated-%02d@example.test', $number),
                'role' => 'user',
                'account_status' => 'pending',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'section' => 'accounts',
                'search' => 'Paginated User',
            ]))
            ->assertOk()
            ->assertSee('Paginated User 01')
            ->assertDontSee('Paginated User 16');

        $this->get(route('admin.dashboard', [
            'section' => 'accounts',
            'search' => 'Paginated User',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Paginated User 16')
            ->assertDontSee('Paginated User 01');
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
