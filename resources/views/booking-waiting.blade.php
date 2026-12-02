@extends('layouts.app')

@section('title', 'Menunggu Persetujuan')

@section('content')
<div class="hero-panel p-4 p-lg-5 mb-4">
    <span class="badge rounded-pill bg-light text-success">Pemesanan parkir</span>
    <h1 class="h2 mt-3 mb-2">Menunggu persetujuan admin</h1>
    <p class="mb-0 text-white-50">Pemesanan Anda sedang diperiksa. Halaman ini akan berlanjut ke pembayaran setelah disetujui.</p>
</div>

<section class="card p-4 p-md-5 text-center" aria-labelledby="waiting-heading">
    <div class="spinner-border text-success align-self-center mb-3" data-approval-spinner role="status">
        <span class="visually-hidden">Memeriksa status pemesanan...</span>
    </div>
    <h2 class="h4" id="waiting-heading">Pemesanan sedang ditinjau</h2>
    <p class="mb-2">Nomor tiket: <strong>{{ $booking->ticket_number }}</strong></p>
    <p class="text-muted" data-approval-message role="status" aria-live="polite">Kami akan memeriksa keputusan admin secara otomatis.</p>
    <div>
        <a class="btn btn-outline-success" href="{{ route('bookings.waiting', $booking) }}">Muat ulang status</a>
        <a class="btn btn-success d-none" data-rejected-action href="{{ route('dashboard', ['section' => 'history']) }}">Lihat riwayat pemesanan</a>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const statusMessage = document.querySelector('[data-approval-message]');
        const spinner = document.querySelector('[data-approval-spinner]');
        const rejectedAction = document.querySelector('[data-rejected-action]');
        const statusUrl = @json(route('bookings.status', $booking));
        const paymentUrl = @json(route('dashboard', ['section' => 'payments']));
        let pollingTimer;

        const checkApproval = async () => {
            let response;

            try {
                response = await fetch(statusUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
            } catch {
                statusMessage.textContent = 'Koneksi terputus. Status akan diperiksa kembali secara otomatis.';

                return;
            }

            if (!response.ok) {
                statusMessage.textContent = `Status belum dapat diperiksa (HTTP ${response.status}). Pemeriksaan akan dicoba kembali.`;

                return;
            }

            let result;

            try {
                result = await response.json();
            } catch {
                statusMessage.textContent = 'Respons status tidak dapat dibaca. Pemeriksaan akan dicoba kembali.';

                return;
            }

            if (result.status === 'approved') {
                window.clearInterval(pollingTimer);
                statusMessage.textContent = 'Pemesanan disetujui. Membuka halaman pembayaran...';
                window.location.assign(paymentUrl);

                return;
            }

            if (result.status === 'rejected') {
                window.clearInterval(pollingTimer);
                spinner.classList.add('d-none');
                statusMessage.textContent = 'Pemesanan ditolak admin. Silakan lihat riwayat untuk membaca catatan admin.';
                rejectedAction.classList.remove('d-none');

                return;
            }

            statusMessage.textContent = 'Pemesanan masih menunggu persetujuan admin. Status akan diperiksa otomatis.';
        };

        pollingTimer = window.setInterval(checkApproval, 5000);
        checkApproval();
    })();
</script>
@endpush
