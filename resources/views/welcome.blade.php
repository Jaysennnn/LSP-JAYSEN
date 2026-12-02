@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<section class="hero-panel p-4 p-lg-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge rounded-pill text-bg-light text-success mb-3">Parkir kampus UMDP</span>
            <h1 class="display-5 fw-bold mb-3">Reservasi parkir secara online.</h1>
            <p class="lead text-white-50 mb-4">Pilih slot dan jadwal, lalu pantau persetujuan serta pembayaran dari satu akun.</p>
            <a class="btn btn-light btn-lg text-success fw-semibold me-2" href="{{ route('register') }}">Mulai daftar</a>
            <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Masuk</a>
        </div>
        <div class="col-lg-5">
            <img class="map-image" src="{{ asset('denah-parkir.svg') }}" alt="Denah ilustrasi slot parkir lantai satu dan dua">
        </div>
    </div>
</section>

<section class="mb-4" aria-labelledby="booking-process-heading">
    <div class="mb-3">
        <span class="section-kicker">Proses reservasi</span>
        <h2 class="h4 mt-1 mb-0" id="booking-process-heading">Dari pendaftaran hingga pembayaran</h2>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3">
        @foreach ([['Buat akun', 'Daftar menggunakan data diri yang valid.'], ['Verifikasi akun', 'Admin meninjau pendaftaran Anda.'], ['Pilih slot', 'Tentukan slot serta waktu parkir.'], ['Persetujuan admin', 'Tunggu konfirmasi atas pemesanan.'], ['Pembayaran', 'Kirim pembayaran setelah disetujui.']] as [$title, $description])
            <div class="col">
                <div class="h-100 border-start border-3 border-success ps-3">
                    <h3 class="h6 mb-1">{{ $title }}</h3>
                    <p class="small text-muted mb-0">{{ $description }}</p>
                </div>
            </div>
        @endforeach
</section>

<section class="card p-4 mb-4" data-public-announcements>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <span class="section-kicker">Informasi terbaru</span>
            <h2 class="h4 mt-1 mb-0">Pengumuman admin</h2>
        </div>
        <span class="badge text-bg-light">{{ $announcements->count() }} pengumuman terbaru</span>
    </div>
    @if ($announcements->isNotEmpty())
        <div class="row g-2 align-items-end mb-3" role="search">
            <div class="col">
                <label class="form-label" for="public-announcement-search">Cari pengumuman</label>
                <input class="form-control" id="public-announcement-search" type="search" placeholder="Cari berdasarkan judul atau isi" data-announcement-search>
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-secondary" type="button" data-clear-announcement-search>Bersihkan</button>
            </div>
        </div>
    @endif
    <div class="row row-cols-1 row-cols-md-3 g-3" data-announcement-list>
        @forelse ($announcements as $announcement)
            <article class="col {{ $loop->iteration > 3 ? 'd-none' : '' }}" data-public-announcement data-announcement-search="{{ $announcement->title }} {{ $announcement->body }}">
                <div class="d-flex flex-column h-100 border rounded-3 p-3">
                    <h3 class="h6">{{ $announcement->title }}</h3>
                    <p>{{ $announcement->body }}</p>
                    <small class="text-muted mt-auto">{{ $announcement->created_at->format('d M Y, H:i') }}</small>
                </div>
            </article>
        @empty
            <div class="col"><p class="text-muted mb-0">Belum ada pengumuman aktif.</p></div>
        @endforelse
    </div>
    @if ($announcements->isNotEmpty())
        <p class="small text-muted mt-3 mb-0" data-announcement-count role="status" aria-live="polite">{{ $announcements->count() }} pengumuman terbaru.</p>
        <p class="text-muted mt-3 mb-0 d-none" data-no-announcement-results role="status" aria-live="polite">Tidak ada pengumuman yang cocok dengan pencarian.</p>
        <div class="d-flex justify-content-between mt-3 {{ $announcements->count() > 3 ? '' : 'd-none' }}" data-announcement-controls>
            <button class="btn btn-outline-success" type="button" data-previous-announcements aria-label="Pengumuman sebelumnya" disabled>&larr;</button>
            <button class="btn btn-outline-success" type="button" data-next-announcements aria-label="Pengumuman berikutnya">&rarr;</button>
        </div>
    @endif
</section>

<section class="border rounded-3 bg-white p-3" aria-labelledby="booking-guide-heading">
    <h2 class="h5 mb-0" id="booking-guide-heading">Video panduan pemesanan</h2>
    <div class="row g-4 align-items-center mt-1">
        <div class="col-lg-4">
            <p class="text-muted mb-0">Panduan singkat untuk membuat akun, memesan slot, dan mengirim pembayaran.</p>
        </div>
        <div class="col-lg-8">
            <video controls preload="none" poster="{{ asset('denah-parkir.svg') }}" aria-label="Video panduan pemesanan slot parkir">
                <source src="{{ asset('panduan-pemesanan.mp4') }}" type="video/mp4">
                Browser Anda belum mendukung video. Silakan ikuti alur reservasi di atas.
            </video>
        </div>
    </div>
</section>
@endsection

@push('scripts')
@if ($announcements->isNotEmpty())
    <script>
        (() => {
            const container = document.querySelector('[data-public-announcements]');
            const announcements = Array.from(container.querySelectorAll('[data-public-announcement]'));
            const search = container.querySelector('[data-announcement-search]');
            const clearSearch = container.querySelector('[data-clear-announcement-search]');
            const controls = container.querySelector('[data-announcement-controls]');
            const previousButton = container.querySelector('[data-previous-announcements]');
            const nextButton = container.querySelector('[data-next-announcements]');
            const countMessage = container.querySelector('[data-announcement-count]');
            const noResultsMessage = container.querySelector('[data-no-announcement-results]');
            const batchSize = 3;
            let currentBatch = 0;

            const updateAnnouncements = () => {
                const searchTerm = search.value.trim().toLocaleLowerCase();
                const matchingAnnouncements = announcements.filter((announcement) => {
                    return announcement.dataset.announcementSearch.toLocaleLowerCase().includes(searchTerm);
                });
                const batchCount = Math.ceil(matchingAnnouncements.length / batchSize);
                currentBatch = Math.min(currentBatch, Math.max(0, batchCount - 1));
                const visibleAnnouncements = matchingAnnouncements.slice(currentBatch * batchSize, (currentBatch + 1) * batchSize);

                announcements.forEach((announcement) => {
                    announcement.classList.toggle('d-none', !visibleAnnouncements.includes(announcement));
                });

                controls.classList.toggle('d-none', matchingAnnouncements.length <= batchSize);
                previousButton.disabled = currentBatch === 0;
                nextButton.disabled = currentBatch >= batchCount - 1;
                countMessage.classList.toggle('d-none', matchingAnnouncements.length === 0);
                countMessage.textContent = `${matchingAnnouncements.length} pengumuman ditemukan.`;
                noResultsMessage.classList.toggle('d-none', matchingAnnouncements.length > 0);
            };

            search.addEventListener('input', () => {
                currentBatch = 0;
                updateAnnouncements();
            });
            clearSearch.addEventListener('click', () => {
                search.value = '';
                currentBatch = 0;
                updateAnnouncements();
                search.focus();
            });
            previousButton.addEventListener('click', () => {
                currentBatch -= 1;
                updateAnnouncements();
            });
            nextButton.addEventListener('click', () => {
                currentBatch += 1;
                updateAnnouncements();
            });

            updateAnnouncements();
        })();
    </script>
@endif
@endpush
