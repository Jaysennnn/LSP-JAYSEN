<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@parkir.test')->firstOrFail();

        foreach ([
            [
                'Jam operasional parkir',
                'Area parkir beroperasi setiap hari pukul 06.00 sampai 22.00 WIB. Pastikan kendaraan keluar sebelum jam tutup.',
            ],
            [
                'Gunakan slot sesuai nomor',
                'Parkirkan kendaraan hanya pada slot yang tercantum di tiket pemesanan agar area tetap tertata.',
            ],
            [
                'Siapkan bukti pembayaran',
                'Untuk pembayaran transfer atau e-wallet, unggah bukti pembayaran yang jelas melalui dashboard pengguna.',
            ],
            [
                'Periksa jadwal sebelum memesan',
                'Pastikan tanggal dan rentang waktu yang dipilih sudah benar sebelum mengirim permintaan pemesanan.',
            ],
            [
                'Jaga keamanan kendaraan',
                'Pastikan kendaraan terkunci dan barang berharga tidak ditinggalkan di dalam kendaraan.',
            ],
            [
                'Hubungi admin jika ada kendala',
                'Jika ada masalah dengan pemesanan atau pembayaran, sampaikan nomor tiket kepada admin.',
            ],
        ] as $index => [$title, $body]) {
            $publishedAt = now()->subSeconds(5 - $index);

            Announcement::query()->firstOrCreate(
                ['title' => $title],
                [
                    'user_id' => $admin->id,
                    'body' => $body,
                    'is_published' => true,
                    'created_at' => $publishedAt,
                    'updated_at' => $publishedAt,
                ],
            );
        }

        $topics = [
            'Jadwal operasional',
            'Informasi pembayaran',
            'Pemeliharaan area',
            'Panduan pemesanan',
            'Keamanan kendaraan',
        ];

        foreach (range(1, 50) as $number) {
            $topic = $topics[($number - 1) % count($topics)];
            $createdAt = now()->subDays(50 - $number)->setTime(10, 0);
            $legacyTitle = sprintf('Draft demo %03d: %s', $number, $topic);
            $title = sprintf('Pengumuman demo %03d: %s', $number, $topic);
            $body = sprintf('Informasi contoh mengenai %s untuk pengguna sistem parkir.', $topic);
            $legacyAnnouncement = Announcement::query()->where('title', $legacyTitle)->first();

            if ($legacyAnnouncement !== null) {
                $legacyAnnouncement->timestamps = false;
                $legacyAnnouncement->update([
                    'title' => $title,
                    'body' => $body,
                    'is_published' => true,
                ]);

                continue;
            }

            Announcement::query()->firstOrCreate(
                ['title' => $title],
                [
                    'user_id' => $admin->id,
                    'body' => $body,
                    'is_published' => true,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );
        }
    }
}
