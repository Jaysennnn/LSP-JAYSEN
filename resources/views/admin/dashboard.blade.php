@extends('layouts.app')

@section('title', 'Administrasi')

@section('content')
@php
    $statusColors = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
@endphp
        @if ($activeSection === 'dashboard')
<section class="hero-panel p-4 p-lg-5 mb-4">
    <span class="badge rounded-pill text-bg-light text-success mb-3">Dashboard</span>
    <h1 class="h2 fw-bold mb-2">Selamat datang, {{ auth()->user()->name }}</h1>
    <p class="mb-0 text-white-50">Pantau aktivitas parkir dan data yang memerlukan tindak lanjut.</p>
</section>

<div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3">
    @foreach ([
        ['title' => 'Verifikasi pendaftaran', 'value' => $overview['pendingAccounts'], 'description' => 'Pendaftaran menunggu pemeriksaan', 'section' => 'accounts'],
        ['title' => 'Pemesanan parkir', 'value' => $overview['pendingBookings'], 'description' => 'Pemesanan menunggu verifikasi', 'section' => 'bookings'],
        ['title' => 'Pembayaran', 'value' => $overview['pendingPayments'], 'description' => 'Pembayaran menunggu konfirmasi', 'section' => 'payments'],
        ['title' => 'Slot parkir aktif', 'value' => $overview['activeSlots'].' / '.$overview['totalSlots'], 'description' => 'Slot aktif dari total slot', 'section' => 'slots'],
        ['title' => 'Pengumuman', 'value' => $overview['announcements'], 'description' => 'Total pengumuman tersedia', 'section' => 'announcements'],
    ] as $metric)
        <div class="col">
            <a class="card h-100 p-3 text-decoration-none text-reset" href="{{ route('admin.dashboard', ['section' => $metric['section']]) }}">
                <span class="section-kicker">{{ $metric['title'] }}</span>
                <span class="display-6 fw-bold mt-2">{{ $metric['value'] }}</span>
                <span class="small text-muted mt-1">{{ $metric['description'] }}</span>
            </a>
        </div>
    @endforeach
</div>
        @elseif ($activeSection === 'accounts')
<section class="card p-4 mb-4">
    <span class="section-kicker">Verifikasi akun</span><h2 class="h4 mt-1 mb-3">Pendaftaran pengguna</h2>
    <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('admin.dashboard') }}">
        <input type="hidden" name="section" value="accounts">
        <div class="col-lg-6"><label class="form-label" for="accounts-search">Cari nama atau email</label><input class="form-control" id="accounts-search" name="search" value="{{ $filters['search'] }}" placeholder="Nama atau email"></div>
        <div class="col-lg-4"><label class="form-label" for="accounts-status">Status akun</label><select class="form-select" id="accounts-status" name="status"><option value="">Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu</option><option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option></select></div>
        <div class="col-lg-2 d-flex gap-2"><button class="btn btn-success flex-lg-fill">Cari</button><a class="btn btn-outline-secondary flex-lg-fill" href="{{ route('admin.dashboard', ['section' => 'accounts']) }}">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Nama</th><th>Email</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td><span class="badge text-bg-{{ $statusColors[$user->account_status] ?? 'secondary' }}">{{ $user->account_status }}</span></td><td>
                @if ($user->account_status === 'pending')
                    <form class="d-flex gap-2" method="POST" action="{{ route('admin.accounts.update', ['user' => $user, 'section' => 'accounts']) }}">@csrf @method('PATCH')<button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></form>
                @else
                    <span class="small text-muted">Sudah diverifikasi</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="4" class="text-muted">Belum ada pendaftaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
</section>

        @elseif ($activeSection === 'bookings')
<section class="card p-4 mb-4">
    <span class="section-kicker">Verifikasi pemesanan</span><h2 class="h4 mt-1 mb-3">Pemesanan parkir</h2>
    <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('admin.dashboard') }}">
        <input type="hidden" name="section" value="bookings">
        <div class="col-lg-6"><label class="form-label" for="bookings-search">Cari tiket, pengguna, atau slot</label><input class="form-control" id="bookings-search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor tiket, nama, email, atau kode slot"></div>
        <div class="col-lg-4"><label class="form-label" for="bookings-status">Status pemesanan</label><select class="form-select" id="bookings-status" name="status"><option value="">Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu</option><option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option></select></div>
        <div class="col-lg-2 d-flex gap-2"><button class="btn btn-success flex-lg-fill">Cari</button><a class="btn btn-outline-secondary flex-lg-fill" href="{{ route('admin.dashboard', ['section' => 'bookings']) }}">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Pengguna</th><th>Slot & jadwal</th><th>Biaya</th><th>Status</th><th>Verifikasi</th></tr></thead>
        <tbody>
        @forelse ($bookings as $booking)
            <tr><td>{{ $booking->user->name }}<div class="small text-muted">{{ $booking->user->email }}</div><div class="small text-success fw-semibold">Tiket: {{ $booking->ticket_number }}</div></td><td>{{ $booking->parkingSlot->code }} · {{ $booking->parkingSlot->area }}<div class="small text-muted">{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</div></td><td>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td><td><span class="badge text-bg-{{ $statusColors[$booking->status] ?? 'secondary' }}">{{ $booking->status }}</span>@if ($booking->admin_note)<div class="small text-muted">{{ $booking->admin_note }}</div>@endif</td><td>
                @if ($booking->status === 'pending')
                    <form method="POST" action="{{ route('admin.bookings.update', ['booking' => $booking, 'section' => 'bookings']) }}">@csrf @method('PATCH')<input class="form-control form-control-sm mb-1" name="admin_note" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex gap-1"><button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></div></form>
                @else
                    <span class="small text-muted">Selesai</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $bookings->links('pagination::bootstrap-5') }}</div>
    <div class="alert alert-info mt-3 mb-0">Persetujuan mengunci slot dan memeriksa jadwal yang tumpang tindih. Jika bentrok, pesanan tetap menunggu dan admin diberi alasan.</div>
</section>

        @elseif ($activeSection === 'payments')
<section class="card p-4 mb-4">
    <span class="section-kicker">Pemeriksaan pembayaran</span><h2 class="h4 mt-1 mb-3">Konfirmasi pembayaran</h2>
    <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('admin.dashboard') }}">
        <input type="hidden" name="section" value="payments">
        <div class="col-lg-5"><label class="form-label" for="payments-search">Cari tiket, pengguna, atau referensi</label><input class="form-control" id="payments-search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor tiket, nama, email, atau referensi"></div>
        <div class="col-lg-3"><label class="form-label" for="payments-status">Status pembayaran</label><select class="form-select" id="payments-status" name="status"><option value="">Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu</option><option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option></select></div>
        <div class="col-lg-2"><label class="form-label" for="payments-method">Metode</label><select class="form-select" id="payments-method" name="method"><option value="">Semua metode</option><option value="transfer" @selected($filters['method'] === 'transfer')>Transfer</option><option value="e-wallet" @selected($filters['method'] === 'e-wallet')>E-wallet</option><option value="tunai" @selected($filters['method'] === 'tunai')>Tunai</option></select></div>
        <div class="col-lg-2 d-flex gap-2"><button class="btn btn-success flex-lg-fill">Cari</button><a class="btn btn-outline-secondary flex-lg-fill" href="{{ route('admin.dashboard', ['section' => 'payments']) }}">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Pengguna / pesanan</th><th>Metode & referensi</th><th>Jumlah</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse ($payments as $payment)
            <tr><td>{{ $payment->booking->user->name }} · #{{ $payment->booking_id }}<div class="small text-success fw-semibold">Tiket: {{ $payment->booking->ticket_number }}</div><div class="small text-muted">Slot {{ $payment->booking->parkingSlot->code }}</div></td><td>{{ $payment->method }}<div class="small text-muted">{{ $payment->reference }}</div>@if ($payment->evidence_path)<a class="btn btn-outline-primary btn-sm mt-1" href="{{ route('admin.payments.evidence', $payment) }}">Unduh bukti</a>@else<div class="small text-muted">Tanpa lampiran</div>@endif</td><td>Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td><span class="badge text-bg-{{ $statusColors[$payment->status] ?? 'secondary' }}">{{ $payment->status }}</span>@if ($payment->admin_note)<div class="small text-muted">{{ $payment->admin_note }}</div>@endif</td><td>
                @if ($payment->status === 'pending')
                    <form method="POST" action="{{ route('admin.payments.update', ['payment' => $payment, 'section' => 'payments']) }}">@csrf @method('PATCH')<input class="form-control form-control-sm mb-1" name="admin_note" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex gap-1"><button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></div></form>
                @else
                    <span class="small text-muted">Selesai</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">Belum ada konfirmasi pembayaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
</section>

        @elseif ($activeSection === 'announcements')
<section class="card p-4 mb-4">
    <span class="section-kicker">Pengumuman</span><h2 class="h4 mt-1 mb-3">Tambah pengumuman</h2>
    <form method="POST" action="{{ route('admin.announcements.store', ['section' => 'announcements']) }}">@csrf
        <div class="mb-3"><label class="form-label" for="title">Judul</label><input class="form-control" id="title" name="title" maxlength="160" required></div>
        <div class="mb-3"><label class="form-label" for="body">Isi pengumuman</label><textarea class="form-control" id="body" name="body" rows="3" maxlength="5000" required></textarea></div>
        <button class="btn btn-success">Simpan pengumuman</button>
    </form>
</section>

<section class="card p-4 mb-4">
    <span class="section-kicker">Kelola pengumuman</span><h2 class="h4 mt-1 mb-3">Daftar pengumuman</h2>
    <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('admin.dashboard') }}">
        <input type="hidden" name="section" value="announcements">
        <div class="col-lg-10"><label class="form-label" for="announcements-search">Cari judul atau isi</label><input class="form-control" id="announcements-search" name="search" value="{{ $filters['search'] }}" placeholder="Judul atau isi pengumuman"></div>
        <div class="col-lg-2 d-flex gap-2"><button class="btn btn-success flex-lg-fill">Cari</button><a class="btn btn-outline-secondary flex-lg-fill" href="{{ route('admin.dashboard', ['section' => 'announcements']) }}">Reset</a></div>
    </form>
    <div class="row row-cols-1 row-cols-lg-2 row-cols-xxl-3 g-3">
        @forelse ($announcements as $announcement)
            <div class="col">
                <article class="border rounded-3 p-3 h-100">
                    <form method="POST" action="{{ route('admin.announcements.update', ['announcement' => $announcement, 'section' => 'announcements']) }}">@csrf @method('PUT')
                        <div class="mb-2"><label class="form-label small mb-1" for="title-{{ $announcement->id }}">Judul</label><input class="form-control" id="title-{{ $announcement->id }}" name="title" value="{{ $announcement->title }}" maxlength="160" required></div>
                        <div class="mb-2"><label class="form-label small mb-1" for="body-{{ $announcement->id }}">Isi</label><textarea class="form-control" id="body-{{ $announcement->id }}" name="body" rows="2" maxlength="5000" required>{{ $announcement->body }}</textarea></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <small class="text-muted">Oleh {{ $announcement->author->name }} · {{ $announcement->created_at->format('d M Y') }}</small>
                        </div>
                        <div class="mt-2 text-end"><button class="btn btn-outline-success btn-sm">Simpan perubahan</button></div>
                    </form>
                    <form class="mt-2 text-end" method="POST" action="{{ route('admin.announcements.destroy', ['announcement' => $announcement, 'section' => 'announcements']) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Hapus</button></form>
                </article>
            </div>
        @empty
            <div class="col"><p class="text-muted mb-0">Belum ada pengumuman.</p></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $announcements->links('pagination::bootstrap-5') }}</div>
</section>

        @elseif ($activeSection === 'slots')
<section class="card p-4">
    <span class="section-kicker">Data referensi</span><h2 class="h4 mt-1 mb-2">Slot parkir</h2>
    <p class="text-muted">Pilih slot untuk melihat riwayat pemesanan, termasuk tiket, pengguna, jadwal, dan statusnya.</p>
    @forelse ($slots as $slot)
        <article class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h3 class="h5 mb-1">{{ $slot->code }} · {{ $slot->area }}</h3>
                    <span class="text-muted">Rp{{ number_format($slot->price_per_hour, 0, ',', '.') }}/jam · {{ $slot->bookings_count }} pemesanan</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge text-bg-{{ $slot->is_active ? 'success' : 'secondary' }}">{{ $slot->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    <a class="btn btn-outline-success btn-sm" href="{{ route('admin.dashboard', ['section' => 'slots', 'slot' => $slot->id]) }}">Lihat riwayat</a>
                </div>
            </div>
        </article>
    @empty
        <p class="text-muted mb-0">Belum ada data slot parkir.</p>
    @endforelse
</section>

@if (isset($selectedSlot))
<div class="modal fade" id="slotHistoryModal" tabindex="-1" aria-labelledby="slotHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div><span class="section-kicker">Riwayat pemesanan</span><h2 class="modal-title fs-5 mt-1" id="slotHistoryModalLabel">{{ $selectedSlot->code }} · {{ $selectedSlot->area }}</h2></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Tiket</th><th>Pengguna</th><th>Jadwal parkir</th><th>Biaya</th><th>Status pemesanan</th><th>Pembayaran</th></tr></thead>
                        <tbody>
                        @forelse ($slotBookings as $booking)
                            <tr>
                                <td class="fw-semibold">{{ $booking->ticket_number }}</td>
                                <td>{{ $booking->user->name }}<div class="small text-muted">{{ $booking->user->email }}</div></td>
                                <td>{{ $booking->starts_at->format('d/m/Y H:i') }}<div class="small text-muted">sampai {{ $booking->ends_at->format('d/m/Y H:i') }}</div></td>
                                <td>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td><span class="badge text-bg-{{ $statusColors[$booking->status] ?? 'secondary' }}">{{ $booking->status }}</span></td>
                                <td>
                                    @if ($booking->payment)
                                        <span class="badge text-bg-{{ $statusColors[$booking->payment->status] ?? 'secondary' }}">{{ $booking->payment->status }}</span>
                                        <div class="small text-muted">{{ $booking->payment->method }}</div>
                                    @else
                                        <span class="small text-muted">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Belum ada riwayat pemesanan untuk slot ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $slotBookings->links('pagination::bootstrap-5') }}</div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard', ['section' => 'slots']) }}">Kembali ke daftar slot</a>
                <button type="button" class="btn btn-success" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    const slotHistoryModal = document.getElementById('slotHistoryModal');
    if (slotHistoryModal) {
        bootstrap.Modal.getOrCreateInstance(slotHistoryModal).show();
        slotHistoryModal.addEventListener('hidden.bs.modal', () => {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('slot');
            currentUrl.searchParams.delete('page');
            window.history.replaceState({}, '', currentUrl);
        });
    }
</script>
@endpush
@endif
        @endif
@endsection
