<?php

namespace Database\Seeders;

use App\Models\HotspotAccount;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        $admin = User::query()->firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@nadibayang.test')],
            [
                'name' => env('ADMIN_NAME', 'Administrator Nadi Bayang'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['administrator']);

        $operator = User::query()->firstOrCreate(
            ['email' => 'operator@nadibayang.test'],
            [
                'name' => 'Operator TKJ Piket',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $operator->syncRoles(['operator']);

        $samples = [
            [
                'username' => 'bayang-rpl01',
                'password' => 'nadi1234',
                'profile' => 'lab-rpl',
                'time_limit_minutes' => 480,
                'data_limit_mb' => 4096,
                'expires_at' => now()->addDays(7),
                'is_active' => true,
                'used_uptime_seconds' => 3420,
                'comment' => 'Unit kerja praktikum XI RPL 1',
            ],
            [
                'username' => 'tkj-noc02',
                'password' => 'nadi1234',
                'profile' => 'siswa-tkj',
                'time_limit_minutes' => 720,
                'data_limit_mb' => null,
                'expires_at' => now()->addDays(5),
                'is_active' => true,
                'used_uptime_seconds' => 5280,
                'comment' => 'Tim konfigurasi MikroTik XI TKJ',
            ],
            [
                'username' => 'tamu-senja',
                'password' => 'senja99',
                'profile' => 'tamu-2jam',
                'time_limit_minutes' => 120,
                'data_limit_mb' => 1024,
                'expires_at' => now()->addMinutes(45),
                'is_active' => true,
                'used_uptime_seconds' => 6420,
                'comment' => 'Voucher tamu bengkel — mendekati batas',
            ],
            [
                'username' => 'bayang-kaji04',
                'password' => 'kaji44',
                'profile' => 'default',
                'time_limit_minutes' => 1440,
                'data_limit_mb' => 2048,
                'expires_at' => now()->addDays(3),
                'is_active' => true,
                'used_uptime_seconds' => 1800,
                'comment' => 'Akses ruang uji jaringan',
            ],
            [
                'username' => 'voucher-lewat',
                'password' => 'lewat00',
                'profile' => 'tamu-2jam',
                'time_limit_minutes' => 120,
                'data_limit_mb' => 512,
                'expires_at' => now()->subHours(6),
                'is_active' => true,
                'used_uptime_seconds' => 7200,
                'comment' => 'Akun contoh status kedaluwarsa',
            ],
            [
                'username' => 'blokir-arsip',
                'password' => 'arsip00',
                'profile' => 'default',
                'time_limit_minutes' => 240,
                'data_limit_mb' => null,
                'expires_at' => now()->addDays(10),
                'is_active' => false,
                'used_uptime_seconds' => 900,
                'comment' => 'Dinonaktifkan sementara oleh admin',
            ],
        ];

        foreach ($samples as $sample) {
            HotspotAccount::query()->firstOrCreate(
                ['username' => $sample['username']],
                array_merge($sample, ['created_by' => $admin->id])
            );
        }
    }
}
