@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<section class="hero-panel p-4 p-lg-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge rounded-pill text-bg-light text-success mb-3">Parkir lebih tertata</span>
            <h1 class="display-5 fw-bold mb-3">Pesan slot parkir, tanpa menebak-nebak.</h1>
            <p class="lead text-white-50 mb-4">Ajukan jadwal secara online, pantau verifikasi admin, lalu konfirmasi pembayaran dalam satu dashboard.</p>
            <a class="btn btn-light btn-lg text-success fw-semibold me-2" href="{{ route('register') }}">Mulai daftar</a>
            <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Masuk</a>
        </div>
        <div class="col-lg-5">
            <img class="map-image" src="{{ asset('denah-parkir.svg') }}" alt="Denah ilustrasi slot parkir lantai satu dan dua">
        </div>
    </div>
</section>

<section class="row g-3 mb-4">
    @foreach ([['01', 'Daftar akun', 'Lengkapi identitas dan tunggu verifikasi admin.'], ['02', 'Pilih jadwal', 'Tentukan slot, tanggal, dan durasi parkir.'], ['03', 'Konfirmasi pembayaran', 'Setelah pesanan diterima, kirim metode dan nomor referensi.']] as [$number, $title, $description])
        <div class="col-md-4"><div class="card h-100 p-4"><span class="section-kicker">Langkah {{ $number }}</span><h2 class="h5 mt-2">{{ $title }}</h2><p class="text-muted mb-0">{{ $description }}</p></div></div>
    @endforeach
</section>

<section class="card p-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-5">
            <span class="section-kicker">Panduan singkat</span>
            <h2 class="h4 mt-2">Alur pemesanan dalam 4 langkah</h2>
            <p class="text-muted mb-0">Video demo lokal: daftar dan verifikasi akun, ajukan slot, tunggu persetujuan, lalu kirim konfirmasi pembayaran.</p>
        </div>
        <div class="col-lg-7">
            <video controls preload="metadata" poster="{{ asset('denah-parkir.svg') }}" aria-label="Video panduan pemesanan slot parkir">
                <source src="{{ asset('panduan-pemesanan.mp4') }}" type="video/mp4">
                Browser Anda belum mendukung video. Lihat langkah pemesanan di samping.
            </video>
        </div>
    </div>
</section>
@endsection
