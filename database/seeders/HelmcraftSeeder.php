<?php

namespace Database\Seeders;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HelmcraftSeeder extends Seeder
{
    public const DUMMY_ORDER_COUNT = 1000;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@helmcraft.test'],
            [
                'name'     => 'Admin HelmCraft',
                'password' => Hash::make('password123'),
            ]
        );

        $depan = [
            'Rizky', 'Dimas', 'Bagas', 'Fajar', 'Arif', 'Nanda', 'Gilang', 'Bayu', 'Galih', 'Ilham',
            'Putra', 'Reza', 'Taufik', 'Wahyu', 'Yoga', 'Salsa', 'Nadia', 'Dina', 'Aulia', 'Citra',
            'Bima', 'Raka', 'Farhan', 'Daffa', 'Rendy', 'Tiara', 'Intan', 'Rani', 'Laras', 'Fikri',
        ];
        $belakang = [
            'Pratama', 'Saputra', 'Wijaya', 'Kusuma', 'Ramadhan', 'Hidayat', 'Nugroho', 'Santoso',
            'Permana', 'Setiawan', 'Firmansyah', 'Maulana', 'Putri', 'Rahmawati', 'Lestari',
            'Mahendra', 'Kurniawan', 'Wibowo', 'Syahputra', 'Anggraini',
        ];
        $merkList = [
            'KYT TT-Course', 'KYT NZ-Race', 'NHK Mark-1', 'NHK GP R-Tech', 'AGV K1S', 'AGV Pista GP RR',
            'Shoei X-14', 'Shoei Z-8', 'Zeus ZS-811', 'Arai RX-7X', 'INK Dynamic', 'GM Race Pro',
            'Nolan N60-6', 'RSV FF500', 'HJC RPHA 11', 'LS2 FF800 Storm',
        ];
        $warnaList = [
            'Repaint Nardo Grey Glossy',
            'Custom Motif Red Bull Racing',
            'Repaint Bunglon Xirallic Ungu',
            'Restorasi Original Hitam Doff',
            'Custom Livery VR46 Winter Test',
            'Repaint Candy Red + Clear Coat',
            'Airbrush Grafis Minimalis Putih',
            'Repaint Pearl White Metallic',
            'Custom Carbon Kevlar Look',
            'Coating & Polishing Full Body',
            'Repaint Pastel Sage Matte',
            'Custom Retro Stripe Cream & Navy',
            'Repaint Midnight Blue Metallic',
            'Airbrush Helm Racing Replica',
        ];
        $statusList = ['Antri', 'Proses', 'Selesai'];

        $batch = [];
        for ($i = 1; $i <= self::DUMMY_ORDER_COUNT; $i++) {
            $nama = $depan[array_rand($depan)] . ' ' . $belakang[array_rand($belakang)];
            $hp = '08' . rand(11, 99) . rand(1000000, 9999999);
            $biaya = rand(3, 30) * 50000;
            $tanggal = now()->subDays(rand(0, 365))->format('Y-m-d');

            $batch[] = [
                'nama_pelanggan'    => $nama,
                'no_hp'             => $hp,
                'merk_helm'         => $merkList[array_rand($merkList)],
                'request_warna'     => $warnaList[array_rand($warnaList)],
                'biaya'             => $biaya,
                'tanggal_masuk'     => $tanggal,
                'status_pengerjaan' => $statusList[array_rand($statusList)],
                'foto_helm'         => '',
            ];
        }

        // Chunk inserts to stay well below SQLite's bound-parameter limit.
        foreach (array_chunk($batch, 200) as $chunk) {
            Pesanan::insert($chunk);
        }

        if ($this->command) {
            $this->command->info('Berhasil menambahkan akun admin@helmcraft.test & ' . self::DUMMY_ORDER_COUNT . ' data dummy pesanan helm.');
        }
    }
}
