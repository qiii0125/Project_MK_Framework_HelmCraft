<?php

namespace Database\Factories;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    protected $model = Pesanan::class;

    public function definition(): array
    {
        return [
            'nama_pelanggan'    => fake()->name(),
            'no_hp'             => '08' . fake()->numerify('##########'),
            'merk_helm'         => fake()->randomElement(['KYT TT-Course', 'Shoei X-14', 'Arai RX-7X', 'AGV K1S']),
            'request_warna'     => fake()->randomElement(['Nardo Grey Glossy', 'Candy Red Clear Coat', 'Carbon Kevlar Look']),
            'biaya'             => fake()->numberBetween(3, 20) * 50000,
            'tanggal_masuk'     => fake()->date(),
            'status_pengerjaan' => fake()->randomElement(['Antri', 'Proses', 'Selesai']),
            'foto_helm'         => '',
        ];
    }
}
