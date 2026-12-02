<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\ParkingSlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@parkir.test'],
            [
                'name' => 'Admin Parkir',
                'password' => Hash::make('Password123!'),
                'role' => 'admin',
                'account_status' => 'approved',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'pengguna@parkir.test'],
            [
                'name' => 'Pengguna Demo',
                'password' => Hash::make('Password123!'),
                'role' => 'user',
                'account_status' => 'approved',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'menunggu@parkir.test'],
            [
                'name' => 'Pendaftar Menunggu',
                'password' => Hash::make('Password123!'),
                'role' => 'user',
                'account_status' => 'pending',
            ],
        );

        foreach ([
            ['A-01', 'Lantai 1 - Utara'],
            ['A-02', 'Lantai 1 - Utara'],
            ['B-01', 'Lantai 1 - Selatan'],
            ['B-02', 'Lantai 1 - Selatan'],
            ['C-01', 'Lantai 2 - Timur'],
            ['C-02', 'Lantai 2 - Timur'],
        ] as [$code, $area]) {
            ParkingSlot::query()->updateOrCreate(
                ['code' => $code],
                ['area' => $area, 'price_per_hour' => 5000, 'is_active' => true],
            );
        }

        Announcement::query()->firstOrCreate(
            ['title' => 'Selamat datang di Sistem Parkir Digital'],
            [
                'user_id' => $admin->id,
                'body' => 'Daftar akun dan tunggu verifikasi admin. Setelah disetujui, pilih slot dan waktu parkir untuk mengirim permintaan.',
                'is_published' => true,
            ],
        );

        $this->call(AnnouncementSeeder::class);
        $this->call(AdminManagementDemoSeeder::class);
    }
}
