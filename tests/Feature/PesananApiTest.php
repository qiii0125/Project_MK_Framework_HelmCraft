<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PesananApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_list_supports_search_status_filters_and_resource_fields(): void
    {
        $target = Pesanan::factory()->create([
            'nama_pelanggan'    => 'Dimas Pratama',
            'merk_helm'         => 'Shoei X-14',
            'status_pengerjaan' => 'Proses',
        ]);
        Pesanan::factory()->create([
            'nama_pelanggan'    => 'Salsa Putri',
            'merk_helm'         => 'KYT TT-Course',
            'status_pengerjaan' => 'Selesai',
        ]);

        $response = $this->getJson('/api/pesanan?cari=Shoei&status=Proses');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.nama_pelanggan', 'Dimas Pratama')
            ->assertJsonPath('data.data.0.kode_pesanan', $target->kode_pesanan);
    }

    public function test_per_page_is_safely_clamped_for_invalid_bounds(): void
    {
        Pesanan::factory()->count(3)->create();

        $this->getJson('/api/pesanan?per_page=0')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 1);

        $this->getJson('/api/pesanan?per_page=-10')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 1);

        $this->getJson('/api/pesanan?per_page=500')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 100);
    }

    public function test_show_returns_404_for_missing_order(): void
    {
        $this->getJson('/api/pesanan/99999')
            ->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    public function test_write_endpoints_require_sanctum_authentication(): void
    {
        $order = Pesanan::factory()->create();

        $this->postJson('/api/pesanan', [])->assertStatus(401);
        $this->putJson("/api/pesanan/{$order->id_pesanan}", ['biaya' => 500000])->assertStatus(401);
        $this->deleteJson("/api/pesanan/{$order->id_pesanan}")->assertStatus(401);
    }

    public function test_authenticated_crud_lifecycle_and_validation(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/pesanan', [
            'nama_pelanggan' => 'Only Name',
            'no_hp'          => 'bukan-nomor',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['no_hp', 'merk_helm', 'request_warna', 'biaya', 'tanggal_masuk']);

        $create = $this->postJson('/api/pesanan', [
            'nama_pelanggan' => 'Bagas Wijaya',
            'no_hp'          => '081234567890',
            'merk_helm'      => 'Arai RX-7X',
            'request_warna'  => 'Custom Livery',
            'biaya'          => 750000,
            'tanggal_masuk'  => '2026-11-30',
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.status_pengerjaan', 'Antri')
            ->assertJsonPath('data.biaya', 750000);

        $id = $create->json('data.id_pesanan');

        $this->putJson("/api/pesanan/{$id}", [
            'status_pengerjaan' => 'Selesai',
            'biaya'             => 800000,
        ])->assertStatus(200)
          ->assertJsonPath('data.status_pengerjaan', 'Selesai')
          ->assertJsonPath('data.biaya', 800000);

        $this->deleteJson("/api/pesanan/{$id}")->assertStatus(200);
        $this->assertDatabaseMissing('pesanan_helm', ['id_pesanan' => $id]);
    }
}
