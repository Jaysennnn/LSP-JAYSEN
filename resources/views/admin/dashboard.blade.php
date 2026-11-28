@extends('layouts.app')

@section('title', 'Panel Admin')

@section('content')
@php
    $statusColors = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><span class="section-kicker">Ruang kendali</span><h1 class="h2 mt-1 mb-0">Panel Admin</h1></div>
    <span class="text-muted">Kelola pendaftaran, pemesanan, pembayaran, dan pengumuman.</span>
</div>

<section class="card p-4 mb-4">
    <span class="section-kicker">1 · Verifikasi akun</span><h2 class="h4 mt-1 mb-3">Pendaftaran pengguna</h2>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Nama</th><th>Email</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td><span class="badge text-bg-{{ $statusColors[$user->account_status] ?? 'secondary' }}">{{ $user->account_status }}</span></td><td>
                @if ($user->account_status === 'pending')
                    <form class="d-flex gap-2" method="POST" action="{{ route('admin.accounts.update', $user) }}">@csrf @method('PATCH')<button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></form>
                @else
                    <span class="small text-muted">Sudah diverifikasi</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="4" class="text-muted">Belum ada pendaftaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card p-4 mb-4">
    <span class="section-kicker">2 · Verifikasi slot</span><h2 class="h4 mt-1 mb-3">Pemesanan parkir</h2>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Pengguna</th><th>Slot & jadwal</th><th>Biaya</th><th>Status</th><th>Verifikasi</th></tr></thead>
        <tbody>
        @forelse ($bookings as $booking)
            <tr><td>{{ $booking->user->name }}<div class="small text-muted">{{ $booking->user->email }}</div><div class="small text-success fw-semibold">Tiket: {{ $booking->ticket_number }}</div></td><td>{{ $booking->parkingSlot->code }} · {{ $booking->parkingSlot->area }}<div class="small text-muted">{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</div></td><td>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td><td><span class="badge text-bg-{{ $statusColors[$booking->status] ?? 'secondary' }}">{{ $booking->status }}</span>@if ($booking->admin_note)<div class="small text-muted">{{ $booking->admin_note }}</div>@endif</td><td>
                @if ($booking->status === 'pending')
                    <form method="POST" action="{{ route('admin.bookings.update', $booking) }}">@csrf @method('PATCH')<input class="form-control form-control-sm mb-1" name="admin_note" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex gap-1"><button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></div></form>
                @else
                    <span class="small text-muted">Selesai</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="alert alert-info mt-3 mb-0">Persetujuan mengunci slot dan memeriksa jadwal yang tumpang tindih. Jika bentrok, pesanan tetap menunggu dan admin diberi alasan.</div>
</section>

<section class="card p-4 mb-4">
    <span class="section-kicker">3 · Pemeriksaan pembayaran</span><h2 class="h4 mt-1 mb-3">Konfirmasi pembayaran</h2>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Pengguna / pesanan</th><th>Metode & referensi</th><th>Jumlah</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse ($payments as $payment)
            <tr><td>{{ $payment->booking->user->name }} · #{{ $payment->booking_id }}<div class="small text-success fw-semibold">Tiket: {{ $payment->booking->ticket_number }}</div><div class="small text-muted">Slot {{ $payment->booking->parkingSlot->code }}</div></td><td>{{ $payment->method }}<div class="small text-muted">{{ $payment->reference }}</div>@if ($payment->evidence_path)<a class="btn btn-outline-primary btn-sm mt-1" href="{{ route('admin.payments.evidence', $payment) }}">Unduh bukti</a>@else<div class="small text-muted">Tanpa lampiran</div>@endif</td><td>Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td><span class="badge text-bg-{{ $statusColors[$payment->status] ?? 'secondary' }}">{{ $payment->status }}</span>@if ($payment->admin_note)<div class="small text-muted">{{ $payment->admin_note }}</div>@endif</td><td>
                @if ($payment->status === 'pending')
                    <form method="POST" action="{{ route('admin.payments.update', $payment) }}">@csrf @method('PATCH')<input class="form-control form-control-sm mb-1" name="admin_note" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex gap-1"><button class="btn btn-success btn-sm" name="status" value="approved">Terima</button><button class="btn btn-outline-danger btn-sm" name="status" value="rejected">Tolak</button></div></form>
                @else
                    <span class="small text-muted">Selesai</span>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">Belum ada konfirmasi pembayaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card p-4 mb-4">
    <span class="section-kicker">4 · Konten pengguna</span><h2 class="h4 mt-1 mb-3">Tambah pengumuman</h2>
    <form method="POST" action="{{ route('admin.announcements.store') }}">@csrf
        <div class="mb-3"><label class="form-label" for="title">Judul</label><input class="form-control" id="title" name="title" maxlength="160" required></div>
        <div class="mb-3"><label class="form-label" for="body">Isi pengumuman</label><textarea class="form-control" id="body" name="body" rows="3" maxlength="5000" required></textarea></div>
        <div class="form-check mb-3"><input class="form-check-input" id="is_published" name="is_published" type="checkbox" value="1" checked><label class="form-check-label" for="is_published">Tampilkan kepada pengguna</label></div>
        <button class="btn btn-success">Simpan pengumuman</button>
    </form>
</section>

<section class="card p-4 mb-4">
    <span class="section-kicker">Kelola pengumuman</span><h2 class="h4 mt-1 mb-3">Daftar pengumuman (lihat, ubah, hapus)</h2>
    @forelse ($announcements as $announcement)
        <article class="border rounded-3 p-3 mb-3">
            <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}">@csrf @method('PUT')
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label" for="title-{{ $announcement->id }}">Judul</label><input class="form-control" id="title-{{ $announcement->id }}" name="title" value="{{ $announcement->title }}" maxlength="160" required></div>
                    <div class="col-md-6"><label class="form-label" for="body-{{ $announcement->id }}">Isi</label><textarea class="form-control" id="body-{{ $announcement->id }}" name="body" rows="2" maxlength="5000" required>{{ $announcement->body }}</textarea></div>
                    <div class="col-md-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" id="published-{{ $announcement->id }}" name="is_published" type="checkbox" value="1" @checked($announcement->is_published)><label class="form-check-label" for="published-{{ $announcement->id }}">Tayang</label></div></div>
                    <div class="col-12 d-flex justify-content-between align-items-center"><small class="text-muted">Oleh {{ $announcement->author->name }} · {{ $announcement->created_at->format('d M Y') }}</small><div class="d-flex gap-2"><button class="btn btn-outline-success btn-sm">Simpan perubahan</button></div></div>
                </div>
            </form>
            <form class="mt-2 text-end" method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Hapus</button></form>
        </article>
    @empty
        <p class="text-muted mb-0">Belum ada pengumuman.</p>
    @endforelse
</section>

<section class="card p-4">
    <span class="section-kicker">Data referensi</span><h2 class="h4 mt-1 mb-3">Slot parkir</h2>
    <div class="d-flex flex-wrap gap-2">@foreach ($slots as $slot)<span class="badge rounded-pill text-bg-light border text-dark p-2">{{ $slot->code }} · {{ $slot->area }} · Rp{{ number_format($slot->price_per_hour, 0, ',', '.') }}/jam {{ $slot->is_active ? '· Aktif' : '· Nonaktif' }}</span>@endforeach</div>
</section>
@endsection
