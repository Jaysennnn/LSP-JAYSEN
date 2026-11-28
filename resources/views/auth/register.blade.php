@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
        <div class="card p-4 p-lg-5">
            <span class="section-kicker">Pengguna parkir</span>
            <h1 class="h3 mt-2 mb-2">Buat akun</h1>
            <p class="text-muted mb-4">Akun baru berstatus menunggu. Admin akan meninjau pendaftaran Anda sebelum pemesanan dibuka.</p>
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label" for="name">Nama lengkap</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="120" required autofocus autocomplete="name"></div>
                <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
                <div class="mb-3"><label class="form-label" for="password">Kata sandi (minimal 8 karakter)</label><input class="form-control" id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
                <div class="mb-4"><label class="form-label" for="password_confirmation">Ulangi kata sandi</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
                <button class="btn btn-success w-100">Daftar dan cek status</button>
            </form>
            <p class="text-muted mt-4 mb-0">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk</a>.</p>
        </div>
    </div>
</div>
@endsection
