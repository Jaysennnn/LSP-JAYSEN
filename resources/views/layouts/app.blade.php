<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Parkir Digital') | UMDP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink: #17362f; --green: #176b51; --mint: #e8f4ee; --line: #dce8e1; }
        body { background: #f5f8f6; color: var(--ink); }
        .navbar { background: #123d32; }
        .brand-mark { color: #b6e4cc; }
        .hero-panel { background: linear-gradient(125deg,#123d32,#20775b); color: white; border-radius: 1.25rem; }
        .card { border: 1px solid var(--line); border-radius: 1rem; box-shadow: 0 8px 26px rgba(24,66,50,.045); }
        .section-kicker { color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .authenticated-navbar { background: #fff; border-bottom: 1px solid var(--line); box-shadow: 0 2px 12px rgba(24,66,50,.05); }
        .authenticated-navbar .navbar-brand { color: var(--ink); }
        .authenticated-navbar .brand-mark { color: var(--green); }
        .authenticated-navbar .nav-link { color: var(--ink); font-weight: 600; }
        .authenticated-navbar .nav-link:hover, .authenticated-navbar .nav-link.active { color: var(--green); }
        .authenticated-navbar .nav-link.active { border-bottom: 2px solid var(--green); }
        .admin-content { max-width: 1600px; }
        @media (min-width: 576px) { .admin-content { padding-left: 1.5rem; padding-right: 1.5rem; } }
        .status-pill { text-transform: capitalize; }
        .map-image { width: 100%; max-height: 360px; object-fit: cover; border-radius: .75rem; border: 1px solid var(--line); }
        video { width: 100%; border-radius: .75rem; background: #10251e; }
        .text-muted { color: #667b72 !important; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg {{ auth()->check() ? 'navbar-light authenticated-navbar' : 'navbar-dark' }}" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}"><span class="brand-mark">P</span> ParkirDigital</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                @auth
                    @if (auth()->user()->role === 'admin')
                        @foreach ([
                            'dashboard' => 'Dashboard',
                            'accounts' => 'Verifikasi pendaftaran',
                            'bookings' => 'Pemesanan parkir',
                            'payments' => 'Pembayaran',
                            'announcements' => 'Pengumuman',
                            'slots' => 'Slot parkir',
                        ] as $section => $label)
                            <a class="nav-link {{ request()->query('section', 'dashboard') === $section ? 'active' : '' }}" href="{{ route('admin.dashboard', ['section' => $section]) }}" @if (request()->query('section', 'dashboard') === $section) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    @else
                        @foreach ([
                            'dashboard' => 'Dashboard',
                            'bookings' => 'Pemesanan',
                            'payments' => 'Pembayaran',
                            'history' => 'Riwayat',
                        ] as $section => $label)
                            <a class="nav-link {{ request()->query('section', 'dashboard') === $section ? 'active' : '' }}" href="{{ route('dashboard', ['section' => $section]) }}" @if (request()->query('section', 'dashboard') === $section) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-success ms-lg-2">Keluar</button></form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-sm btn-light text-success fw-semibold ms-lg-2" href="{{ route('register') }}">Daftar akun</a>
                @endauth
            </div>
        </div>
    </div>
</nav>
<main class="{{ auth()->check() && auth()->user()->role === 'admin' ? 'container-fluid admin-content' : 'container' }} pt-3 pb-4 pt-lg-3 pb-lg-5">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-warning" role="alert">
            <strong>Periksa kembali data Anda.</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('[data-payment-form]').forEach((form) => {
        const method = form.querySelector('[name="method"]');
        const evidenceField = form.querySelector('[data-evidence-field]');
        const evidence = form.querySelector('[name="evidence"]');
        const updateEvidenceField = () => {
            const isCash = method.value === 'tunai';
            evidenceField.hidden = isCash;
            evidence.required = !isCash;
            evidence.disabled = isCash;
            if (isCash) {
                evidence.value = '';
            }
        };

        method.addEventListener('change', updateEvidenceField);
        updateEvidenceField();
    });
</script>
@stack('scripts')
</body>
</html>
