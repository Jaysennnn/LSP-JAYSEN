# Sistem Parkir Digital

Aplikasi full-stack pemesanan slot parkir untuk uji kompetensi Web Developer LSP Universitas Multi Data Palembang. Pengguna mendaftar, menunggu verifikasi, mengajukan jadwal parkir, dan mengirim konfirmasi pembayaran. Lima pengumuman terbaru dapat dibaca dari beranda tanpa login. Admin mendapat ringkasan aktivitas, memverifikasi akun, pesanan, dan pembayaran, serta mengelola pengumuman.

## Use case

![Use case diagram Sistem Parkir Digital](public/use-case-diagram.png)

| Aktor | Use case |
| --- | --- |
| Pengguna Parkir | Login, mendaftar akun, melihat status pendaftaran akun, memesan slot parkir, melihat status pemesanan slot parkir, mengonfirmasi pembayaran, dan melihat pengumuman. |
| Admin | Login, melihat ringkasan aktivitas, memverifikasi pendaftaran akun dan pemesanan, memverifikasi pembayaran, melihat referensi slot parkir, serta mengelola pengumuman. |

Use case login digunakan bersama oleh Pengguna Parkir dan Admin. Pengguna hanya dapat memesan slot setelah pendaftaran akun disetujui, sedangkan setiap pemesanan dan pembayaran menunggu keputusan verifikasi dari Admin.

## Teknologi dan dependensi

| Komponen | Versi / fungsi |
| --- | --- |
| PHP | 8.3 atau lebih baru |
| Laravel | 13.x (kerangka backend, routing, validasi, Eloquent, autentikasi sesi) |
| MySQL | 8.0+ (database aplikasi; MariaDB kompatibel) |
| Blade | Template HTML server-side bawaan Laravel |
| Bootstrap | 5.3.8 via CDN (layout dan komponen responsif) |
| FFmpeg | Hanya alat authoring untuk menghasilkan video demo lokal; tidak dibutuhkan saat aplikasi berjalan |
| Laravel Boost | Alat bantu pengembangan, bukan dependensi fitur runtime |

Tidak ada paket frontend tambahan. Bootstrap dan Bootstrap JS dimuat dari jsDelivr; untuk demo UI tanpa internet, unduh Bootstrap dan layani asetnya secara lokal.

## Persyaratan lingkungan

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, dan `tokenizer`.
- Composer 2.x.
- MySQL 8+ dan Node.js/npm hanya jika ingin membangun aset Vite bawaan kerangka.
- Browser modern.

## Instalasi lokal

Jalankan perintah dari folder repositori:

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Di macOS/Linux, gunakan `cp .env.example .env`. Buat database MySQL kosong, misalnya:

```sql
CREATE DATABASE sistem_parkir
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `.env`:

```dotenv
APP_NAME="Sistem Parkir Digital"
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_parkir
DB_USERNAME=root
DB_PASSWORD=
```

Jangan commit `.env`; kredensial database tidak boleh dibagikan. Migrasikan tabel dan isi akun, slot, serta data demo panel admin:

```bash
php artisan migrate --seed
php artisan serve
```

Seeder demo menambahkan 50 akun, 50 pemesanan untuk verifikasi, 50 pemesanan pendukung pembayaran yang sudah disetujui, 50 pembayaran, dan 50 pengumuman contoh yang dapat dilihat pengguna.

Buka `http://127.0.0.1:8000`. Bootstrap dimuat dari CDN, tetapi denah SVG dan video MP4 demo disimpan di `public/` sehingga konten multimedia tetap tersedia secara lokal.

Untuk reset database khusus lingkungan demo (menghapus seluruh data):

```bash
php artisan migrate:fresh --seed
```

## Akun demo

| Peran/status | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@parkir.test` | `Password123!` |
| Pengguna disetujui | `pengguna@parkir.test` | `Password123!` |
| Pengguna menunggu | `menunggu@parkir.test` | `Password123!` |

Akun dan kata sandi di atas hanya untuk demonstrasi lokal. Ganti sebelum dipakai di lingkungan nyata.

## Alur demo aplikasi

### Pengguna parkir

1. Daftar melalui **Daftar akun**. Akun otomatis `pending`; pengguna tetap dapat login dan melihat status serta pengumuman.
2. Admin menerima/menolak pendaftaran dari panel admin. Hanya akun `approved` yang dapat mengirim pemesanan.
3. Pengguna memilih slot dan rentang waktu. Status pemesanan dimulai sebagai `pending`.
4. Setiap pesanan mendapatkan nomor tiket unik (contoh `PKR-2026-000123`), yang tampil kepada pengguna dan admin. Setelah admin menerima pesanan, pengguna mengirim konfirmasi pembayaran. Transfer/e-wallet mewajibkan unggah bukti JPG/PNG/PDF (maksimal 5 MB); admin dapat mengunduh bukti melalui panel yang terproteksi. Metode tunai otomatis memakai `TUNAI-{nomor tiket}` dan tidak meminta bukti.
5. Status pembayaran dimulai `pending`; admin memeriksa dan menerima/menolaknya. Pengguna dapat mengirim ulang jika pembayaran sebelumnya ditolak.

### Admin

1. Masuk dengan akun admin untuk membuka Dashboard dan melihat ringkasan yang menunggu tindakan.
2. Putuskan pendaftaran pengguna dan pemesanan parkir. Jika jadwal bentrok dengan pesanan yang telah disetujui, sistem menolak persetujuan dan memberi alasan.
3. Tinjau metode dan referensi pembayaran, lalu terima/tolak.
4. Pilih slot parkir untuk melihat riwayat pemesanan, tiket, jadwal, pengguna, serta status pembayaran.
5. Tambah, cari, ubah, dan hapus pengumuman.

## Rancangan data

| Tabel | Relasi dan fungsi |
| --- | --- |
| `users` | Pengguna/admin, peran (`role`) dan status pendaftaran (`account_status`). |
| `parking_slots` | Data slot, area, tarif per jam, dan status aktif. |
| `bookings` | Milik satu `user` dan satu `parking_slot`; menyimpan nomor tiket unik, waktu, nilai tarif saat pemesanan, status, dan catatan admin. |
| `payments` | Satu konfirmasi per `booking` (unik); menyimpan nilai, metode, referensi tiket, lokasi berkas bukti privat (opsional untuk tunai), status, dan catatan admin. |
| `announcements` | Dibuat oleh `user` berperan admin dan terlihat oleh semua pengguna. |

Status akun, pemesanan, dan pembayaran terpisah: masing-masing `pending/approved/rejected`. Relasi Eloquent ada pada `app/Models/`.

## Validasi, akses, dan pencegahan bentrok

- Middleware `auth` mengharuskan login; middleware `role:user`/`role:admin` membatasi kelompok route.
- Pengguna hanya membaca pemesanannya melalui relasi miliknya dan endpoint pembayaran memeriksa kepemilikan booking.
- Validasi Laravel memeriksa format, rentang waktu, slot aktif, referensi, dan status sebelum mutasi.
- Persetujuan booking memakai transaksi database dan `lockForUpdate()` pada baris slot; query interval memakai aturan `jadwal_lama.mulai < jadwal_baru.selesai AND jadwal_lama.selesai > jadwal_baru.mulai`. Batas akhir yang sama dengan awal slot berikutnya tidak dianggap bentrok.
- Permintaan yang masih `pending` tidak memblokir slot. Pengecekan akhir dilakukan saat admin menyetujui.
- Perubahan status hanya tersedia untuk data yang masih menunggu, agar keputusan selesai tidak tertimpa oleh form lama.

## Asumsi ruang lingkup

- Pendaftaran tidak memakai verifikasi email; admin melakukan verifikasi akun secara manual.
- Semua pengguna demo menggunakan satu mata uang (rupiah); tarif slot berlaku per jam, durasi parsial dibulatkan ke atas.
- Slot tidak mempunyai kalender jam operasional atau pengelolaan kapasitas terpisah. Pemesanan pending boleh tumpang tindih; persetujuan admin adalah keputusan final.
- Pembayaran bukan integrasi payment gateway; pengguna mengunggah bukti transfer/e-wallet JPG, PNG, atau PDF (maksimal 5 MB), disimpan pada disk privat aplikasi dan hanya admin dapat mengunduhnya. Pembayaran tunai tidak memerlukan lampiran.
- Setiap tiket menggunakan nomor berurutan berdasarkan ID booking (`PKR-{tahun}-{ID}`); pembayaran tunai mereferensikan nomor tiket tersebut secara otomatis.
- Pembayaran yang ditolak dapat dikirim ulang pada booking yang sama; maksimal satu record pembayaran per booking.
- Admin demo disediakan oleh seeder; aplikasi contoh ini tidak menyediakan formulir pembuatan admin melalui registrasi publik.
- Denah adalah ilustrasi. Video panduan singkat MP4 dibuat lokal untuk demo, bukan rekaman operasional lokasi tertentu.

## Pengujian

Jalankan suite fitur:

```bash
php artisan test --compact
```

Tes `tests/Feature/ParkingWorkflowTest.php` meliputi alur pendaftaran hingga pembayaran, pembuatan ID tiket, upload dan unduh bukti pembayaran, validasi berkas, konfirmasi tunai tanpa lampiran, penolakan booking bentrok, pembatasan akses/privasi, serta CRUD pengumuman. Suite berjalan dengan SQLite in-memory agar tidak mengubah database MySQL lokal. Uji kunci transaksi bersamaan dan layout pada browser MySQL perlu dicek manual sebelum dipresentasikan.

## Urutan demonstrasi maksimal 10 menit

| Waktu | Tunjukkan |
| --- | --- |
| 0:00–1:00 | Tujuan aplikasi dan ringkasan tabel di atas; buka MySQL Workbench/phpMyAdmin untuk `users`, `parking_slots`, `bookings`, `payments`, `announcements`. |
| 1:00–2:00 | Struktur Laravel: route (`routes/web.php`), controller, model Eloquent, migration, dan Blade. Sebut Bootstrap CDN; tanpa payment gateway. |
| 2:00–4:00 | Login pengguna demo; lihat pengumuman/status. Gunakan akun baru atau `menunggu@parkir.test` untuk menunjukkan pendaftaran pending. |
| 4:00–5:30 | Login admin; setujui pendaftaran baru. |
| 5:30–7:30 | Kembali sebagai pengguna, ajukan slot/jadwal; admin setujui booking. Tunjukkan penolakan jadwal tumpang tindih jika waktu cukup. |
| 7:30–8:30 | Pengguna kirim referensi pembayaran; admin verifikasi. |
| 8:30–9:15 | Tunjukkan CRUD pengumuman dan tampilannya di dashboard pengguna. |
| 9:15–10:00 | Tampilkan repository Git, README, dan ringkasan test. |

## Persiapan tanya-jawab maksimal 30 menit

Pelajari file ini sesuai urutan:

1. `database/migrations/` — kolom, foreign key, unique payment per booking, dan indeks interval.
2. `app/Models/User.php`, `Booking.php`, `ParkingSlot.php`, `Payment.php`, `Announcement.php` — relasi `hasMany`, `belongsTo`, dan `hasOne`.
3. `routes/web.php` dan `app/Http/Middleware/EnsureRole.php` — route bernama dan batas peran; alias didaftarkan di `bootstrap/app.php`.
4. `app/Http/Controllers/AuthController.php` — registrasi pending, login sesi, dan logout.
5. `app/Http/Controllers/BookingController.php` — validasi jadwal, harga, kepemilikan booking, dan konfirmasi/resubmit pembayaran.
6. `app/Http/Controllers/AdminController.php` — transisi status, transaksi + kunci slot, pencegahan overlap, serta CRUD pengumuman.
7. `resources/views/dashboard.blade.php` dan `resources/views/admin/dashboard.blade.php` — form CSRF, status yang ditampilkan, dan alert.
8. `tests/Feature/ParkingWorkflowTest.php` — bukti alur utama, authorization, dan collision.

Pertanyaan yang mungkin muncul: alasan status dibuat terpisah; mengapa jadwal pending tidak mengunci slot; bagaimana overlap dihitung; mengapa persetujuan dilakukan di dalam transaksi; apa pembatasan SQLite untuk menguji row lock; dan bagaimana pembayaran ditautkan satu-ke-satu ke booking.

## Git dan GitHub

Repositori mengabaikan `.env`, `vendor/`, dan artefak lokal. Contoh urutan commit yang mudah dipresentasikan:

```text
feat: add parking data model and demo seeders
feat: implement account, booking, and payment approval workflows
feat: add Indonesian Bootstrap dashboards and local demo media
test: cover parking workflow, authorization, and slot conflicts
docs: explain setup, assumptions, and assessment demo
```

Untuk menghubungkan ke GitHub, buat repositori kosong lalu:

```bash
git init
git add .
git commit -m "feat: build Sistem Parkir Digital"
git branch -M main
git remote add origin https://github.com/USERNAME/sistem-parkir-digital.git
git push -u origin main
```
