@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
        <div class="card p-4 p-lg-5">
            <span class="section-kicker">Selamat datang kembali</span>
            <h1 class="h3 mt-2 mb-4">Masuk ke akun</h1>
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"></div>
                <div class="mb-3"><label class="form-label" for="password">Kata sandi</label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
                <div class="form-check mb-4"><input class="form-check-input" id="remember" name="remember" type="checkbox" value="1"><label class="form-check-label" for="remember">Ingat saya</label></div>
                <button class="btn btn-success w-100">Masuk</button>
            </form>
            <p class="text-muted mt-4 mb-0">Belum memiliki akun? <a href="{{ route('register') }}">Daftar di sini</a>.</p>
        </div>
    </div>
</div>
@endsection
