@extends('layouts.app')

@section('title', 'Dashboard Pengguna')

@section('content')
@php
    $statusColors = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
@endphp
@if ($activeSection === 'dashboard')
    <div class="hero-panel p-4 p-lg-5 mb-4">
        <span class="badge rounded-pill bg-light text-success">Dashboard pengguna</span>
        <h1 class="h2 mt-3 mb-2">Selamat datang, {{ $user->name }}</h1>
        <p class="mb-0 text-white-50">Pantau pengumuman, pemesanan, dan pembayaran parkir Anda.</p>
    </div>
@endif

@if ($user->account_status === 'pending')
    <div class="alert alert-warning"><strong>Pendaftaran sedang ditinjau.</strong> Anda sudah bisa memantau status di halaman ini. Pemesanan akan terbuka setelah admin menyetujui akun.</div>
@elseif ($user->account_status === 'rejected')
    <div class="alert alert-danger"><strong>Pendaftaran ditolak.</strong> Hubungi admin untuk mendapatkan informasi lebih lanjut; pemesanan belum dapat dilakukan.</div>
@endif

@if ($activeSection === 'dashboard')
    <section class="card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <span class="section-kicker">Informasi terbaru</span>
                <h2 class="h4 mt-1 mb-0" id="announcements-heading">Pengumuman admin</h2>
            </div>
            <span class="badge text-bg-light">{{ $announcements->total() }} pengumuman</span>
        </div>
        <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('dashboard') }}">
            <input type="hidden" name="section" value="dashboard">
            <div class="col-lg-10">
                <label class="form-label" for="announcement-search">Cari pengumuman</label>
                <input class="form-control" id="announcement-search" name="announcement_search" value="{{ $announcementSearch }}" placeholder="Cari berdasarkan judul atau isi">
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-success flex-lg-fill">Cari</button>
                <a class="btn btn-outline-secondary flex-lg-fill" href="{{ route('dashboard', ['section' => 'dashboard']) }}">Reset</a>
            </div>
        </form>
        @forelse ($announcements as $announcement)
            @if ($loop->first)
                <div class="row row-cols-1 row-cols-md-3 g-3">
            @endif
            <article class="col">
                <div class="card h-100 p-3">
                    <h3 class="h6">{{ $announcement->title }}</h3>
                    <p>{{ $announcement->body }}</p>
                    <small class="text-muted mt-auto">{{ $announcement->created_at->format('d M Y, H:i') }}</small>
                </div>
            </article>
            @if ($loop->last)
                </div>
            @endif
        @empty
            <p class="text-muted mb-0">{{ $announcementSearch !== '' ? 'Tidak ada pengumuman yang cocok dengan pencarian.' : 'Belum ada pengumuman.' }}</p>
        @endforelse
        @if ($announcements->hasPages())
            <div class="d-flex justify-content-between mt-3">
                @if ($announcements->previousPageUrl())
                    <a class="btn btn-outline-success" href="{{ $announcements->previousPageUrl() }}" aria-label="Pengumuman sebelumnya">&larr;</a>
                @else
                    <button class="btn btn-outline-success" type="button" aria-label="Pengumuman sebelumnya" disabled>&larr;</button>
                @endif
                @if ($announcements->nextPageUrl())
                    <a class="btn btn-outline-success" href="{{ $announcements->nextPageUrl() }}" aria-label="Pengumuman berikutnya">&rarr;</a>
                @else
                    <button class="btn btn-outline-success" type="button" aria-label="Pengumuman berikutnya" disabled>&rarr;</button>
                @endif
            </div>
        @endif
    </section>
@elseif ($activeSection === 'bookings')
    <section class="card p-4">
        <span class="section-kicker">Ajukan jadwal</span>
        <h2 class="h4 mt-1 mb-3">Pesan slot parkir</h2>
        @if ($user->account_status === 'approved')
            @if ($parkingSlots->isNotEmpty())
                <form class="row g-3 align-items-end" method="POST" action="{{ route('bookings.store') }}">
                    @csrf
                    <div class="col-lg-3">
                        <label class="form-label" for="parking_slot_id">Pilih slot</label>
                        <select class="form-select" id="parking_slot_id" name="parking_slot_id" required>
                            <option value="">Pilih slot parkir</option>
                            @foreach ($parkingSlots as $slot)
                                <option value="{{ $slot->id }}" @selected(old('parking_slot_id') == $slot->id)>{{ $slot->code }} · {{ $slot->area }} · Rp{{ number_format($slot->price_per_hour, 0, ',', '.') }}/jam</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="starts_at">Waktu mulai</label>
                        <input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="ends_at">Waktu selesai</label>
                        <input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', now()->addDay()->addHours(2)->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-lg-3">
                        <button class="btn btn-success w-100">Ajukan pemesanan</button>
                    </div>
                    <div class="col-12"><p class="small text-muted mb-0">Tarif dihitung per jam dan dibulatkan ke atas. Pesanan baru menunggu pemeriksaan admin.</p></div>
                </form>
            @else
                <div class="alert alert-info mb-0">Belum ada slot aktif. Hubungi admin.</div>
            @endif
        @else
            <div class="alert alert-secondary mb-0">Pemesanan tersedia setelah akun Anda disetujui admin.</div>
        @endif
    </section>
@elseif ($activeSection === 'payments')
    <section class="card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div><span class="section-kicker">Konfirmasi transaksi</span><h2 class="h4 mt-1 mb-0">Pembayaran</h2></div>
        </div>
        @forelse ($paymentBookings as $booking)
            <article class="border rounded-3 p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <div>
                        <h3 class="h6 mb-1">Tiket {{ $booking->ticket_number }} · Slot {{ $booking->parkingSlot->code }}</h3>
                        <div class="small text-muted">{{ $booking->starts_at->format('d M Y, H:i') }} – {{ $booking->ends_at->format('d M Y, H:i') }}</div>
                        <div class="small mt-2">Total: <strong>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong></div>
                    </div>
                    <span class="badge text-bg-{{ $statusColors[$booking->payment?->status ?? ($booking->status === 'approved' ? 'pending' : $booking->status)] ?? 'secondary' }} status-pill align-self-start">{{ $booking->payment?->status ?? ($booking->status === 'approved' ? 'menunggu pembayaran' : $booking->status) }}</span>
                </div>
                @if ($booking->payment)
                    <div class="small mt-2">{{ $booking->payment->method }} · Ref {{ $booking->payment->reference }}
                        @if ($booking->payment->evidence_path)<span class="text-success"> · Bukti sudah dilampirkan</span>@endif
                        @if ($booking->payment->admin_note)<span class="text-muted"> · {{ $booking->payment->admin_note }}</span>@endif
                    </div>
                @endif
                @if ($booking->status === 'approved' && $user->account_status === 'approved' && (! $booking->payment || $booking->payment->status === 'rejected'))
                    <form class="row g-2 mt-2" method="POST" enctype="multipart/form-data" action="{{ route('payments.store', $booking) }}" data-payment-form>
                        @csrf
                        <div class="col-md-4"><label class="form-label small mb-1" for="method-{{ $booking->id }}">Metode</label><select class="form-select form-select-sm" id="method-{{ $booking->id }}" name="method" required><option value="transfer">Transfer</option><option value="e-wallet">E-wallet</option><option value="tunai">Tunai</option></select></div>
                        <div class="col-md-5" data-evidence-field><label class="form-label small mb-1" for="evidence-{{ $booking->id }}">Unggah bukti pembayaran</label><input class="form-control form-control-sm" id="evidence-{{ $booking->id }}" name="evidence" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"><small class="form-text">Wajib untuk transfer/e-wallet. JPG, PNG, atau PDF; maksimal 5 MB. Metode tunai tidak memerlukan bukti.</small></div>
                        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-success btn-sm w-100">Kirim konfirmasi</button></div>
                    </form>
                @endif
            </article>
        @empty
            <p class="text-muted mb-0">Belum ada pembayaran. Pembayaran tersedia setelah pemesanan disetujui admin.</p>
        @endforelse
    </section>
@else
    <section class="card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div><span class="section-kicker">Aktivitas Anda</span><h2 class="h4 mt-1 mb-0">Riwayat pemesanan</h2></div>
            <span class="badge text-bg-light">{{ $bookings->count() }} pesanan</span>
        </div>
        @forelse ($bookings as $booking)
            <article class="border rounded-3 p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <div><h3 class="h6 mb-1">Slot {{ $booking->parkingSlot->code }} · {{ $booking->parkingSlot->area }}</h3><div class="small text-success fw-semibold">Tiket: {{ $booking->ticket_number }}</div><div class="small text-muted">{{ $booking->starts_at->format('d M Y, H:i') }} – {{ $booking->ends_at->format('d M Y, H:i') }}</div></div>
                    <span class="badge text-bg-{{ $statusColors[$booking->status] ?? 'secondary' }} status-pill align-self-start">{{ $booking->status }}</span>
                </div>
                <div class="small mt-2">Tarif total: <strong>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                    @if ($booking->admin_note)<span class="text-muted"> · Catatan admin: {{ $booking->admin_note }}</span>@endif
                </div>
                @if ($booking->payment)
                    <div class="small mt-2">Pembayaran: <span class="badge text-bg-{{ $statusColors[$booking->payment->status] ?? 'secondary' }}">{{ $booking->payment->status }}</span> · {{ $booking->payment->method }} · Ref {{ $booking->payment->reference }}
                        @if ($booking->payment->evidence_path)<span class="text-success"> · Bukti sudah dilampirkan</span>@endif
                        @if ($booking->payment->admin_note)<span class="text-muted"> · {{ $booking->payment->admin_note }}</span>@endif
                    </div>
                @else
                    <div class="small text-muted mt-2">Pembayaran belum diajukan.</div>
                @endif
            </article>
        @empty
            <p class="text-muted mb-0">Belum ada pemesanan.</p>
        @endforelse
    </section>
@endif
@endsection
