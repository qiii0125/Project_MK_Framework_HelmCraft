<?php

namespace Tests\Feature;

use App\Models\ApiLog;
use App\Models\Pesanan;
use App\Models\User;
use Database\Seeders\HelmcraftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private array $createdUploads = [];

    protected function tearDown(): void
    {
        foreach ($this->createdUploads as $filename) {
            $path = public_path('uploads/' . basename($filename));
            if (File::exists($path)) {
                File::delete($path);
            }
        }
        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login_and_monitoring_page_loads(): void
    {
        $this->get('/helmcraft')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200);
        $this->get('/monitoring')->assertStatus(200);
        $this->delete('/monitoring/logs')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_manage_orders_and_advance_status(): void
    {
        $user = User::factory()->create([
            'email'    => 'admin@helmcraft.test',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/helmcraft');

        $this->actingAs($user)
            ->post('/helmcraft', [
                'nama_pelanggan' => 'Fajar Nugroho',
                'no_hp'          => '081299998888',
                'merk_helm'      => 'NHK Mark-1',
                'request_warna'  => 'Matte Black',
                'biaya'          => 350000,
                'tanggal_masuk'  => '2026-11-30',
            ])
            ->assertRedirect('/helmcraft');

        $order = Pesanan::firstOrFail();
        $this->assertSame('Antri', $order->status_pengerjaan);

        $this->actingAs($user)
            ->from('/helmcraft')
            ->patch("/helmcraft/{$order->id_pesanan}/status", [
                'status_pengerjaan' => 'Proses',
            ])
            ->assertRedirect('/helmcraft');

        $this->assertSame('Proses', $order->fresh()->status_pengerjaan);

        $this->actingAs($user)
            ->delete("/helmcraft/{$order->id_pesanan}")
            ->assertRedirect('/helmcraft');

        $this->assertDatabaseCount('pesanan_helm', 0);
    }

    public function test_image_upload_replacement_and_cleanup_work_safely(): void
    {
        $user = User::factory()->create();

        // Reject non-image uploads disguised with .php extension
        $fakeScript = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->actingAs($user)
            ->post('/helmcraft', [
                'nama_pelanggan' => 'Rizky',
                'no_hp'          => '081211112222',
                'merk_helm'      => 'KYT TT-Course',
                'request_warna'  => 'Candy Red',
                'biaya'          => 400000,
                'tanggal_masuk'  => '2026-11-30',
                'foto_helm'      => $fakeScript,
            ])
            ->assertSessionHasErrors(['foto_helm']);

        // Valid 1x1 PNG bytes so upload tests run even without the PHP GD extension.
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $firstImage = UploadedFile::fake()->createWithContent('helm-awal.png', $pngBytes);
        $this->actingAs($user)
            ->post('/helmcraft', [
                'nama_pelanggan' => 'Rizky',
                'no_hp'          => '081211112222',
                'merk_helm'      => 'KYT TT-Course',
                'request_warna'  => 'Candy Red',
                'biaya'          => 400000,
                'tanggal_masuk'  => '2026-11-30',
                'foto_helm'      => $firstImage,
            ])
            ->assertRedirect('/helmcraft');

        $order = Pesanan::firstOrFail();
        $firstFile = $order->foto_helm;
        $this->createdUploads[] = $firstFile;
        $this->assertFileExists(public_path('uploads/' . $firstFile));

        $secondImage = UploadedFile::fake()->createWithContent('helm-baru.png', $pngBytes);
        $this->actingAs($user)
            ->put("/helmcraft/{$order->id_pesanan}", [
                'nama_pelanggan'    => 'Rizky',
                'no_hp'             => '081211112222',
                'merk_helm'         => 'KYT TT-Course',
                'request_warna'     => 'Candy Red Glossy',
                'biaya'             => 450000,
                'tanggal_masuk'     => '2026-11-30',
                'status_pengerjaan' => 'Proses',
                'foto_helm'         => $secondImage,
            ])
            ->assertRedirect('/helmcraft');

        $secondFile = $order->fresh()->foto_helm;
        $this->createdUploads[] = $secondFile;
        $this->assertNotSame($firstFile, $secondFile);
        $this->assertFileDoesNotExist(public_path('uploads/' . $firstFile));
        $this->assertFileExists(public_path('uploads/' . $secondFile));

        $this->actingAs($user)->delete("/helmcraft/{$order->id_pesanan}")->assertRedirect('/helmcraft');
        $this->assertFileDoesNotExist(public_path('uploads/' . $secondFile));
    }

    public function test_csv_export_neutralizes_formula_injection_and_respects_filters(): void
    {
        $user = User::factory()->create();

        Pesanan::factory()->create([
            'nama_pelanggan'    => '=CMD() Dangerous',
            'merk_helm'         => 'Shoei X-14',
            'status_pengerjaan' => 'Selesai',
        ]);
        Pesanan::factory()->create([
            'nama_pelanggan'    => 'Normal User',
            'merk_helm'         => 'KYT',
            'status_pengerjaan' => 'Antri',
        ]);

        $response = $this->actingAs($user)->get('/helmcraft/export?status=Selesai');
        $response->assertStatus(200);
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=CMD() Dangerous", $csv);
        $this->assertStringNotContainsString('Normal User', $csv);
    }

    public function test_authenticated_web_admin_can_clear_monitoring_logs(): void
    {
        $user = User::factory()->create();
        $this->getJson('/api/pesanan')->assertStatus(200);
        $this->assertSame(1, ApiLog::count());

        $this->actingAs($user)
            ->deleteJson('/monitoring/logs')
            ->assertStatus(200);

        $this->assertSame(0, ApiLog::count());
    }

    public function test_web_orders_ajax_search_pagination_status_and_delete(): void
    {
        $user = User::factory()->create();
        $orders = Pesanan::factory()->count(12)->create([
            'merk_helm'         => 'Shoei X-14',
            'status_pengerjaan' => 'Antri',
        ]);
        $target = $orders->first();

        $ajaxList = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/helmcraft?cari=Shoei&status=Antri&page=2');

        $ajaxList->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonStructure(['html', 'stats' => ['total', 'antri', 'proses', 'selesai', 'pendapatan', 'completion_pct']]);

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->patchJson("/helmcraft/{$target->id_pesanan}/status", [
                'status_pengerjaan' => 'Selesai',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status_pengerjaan', 'Selesai')
            ->assertJsonPath('stats.selesai', 1);

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->deleteJson("/helmcraft/{$target->id_pesanan}")
            ->assertStatus(200)
            ->assertJsonPath('stats.total', 11);

        $this->assertDatabaseMissing('pesanan_helm', ['id_pesanan' => $target->id_pesanan]);
    }

    public function test_seeder_generates_1000_dummy_orders_and_admin_account(): void
    {
        $this->seed(HelmcraftSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@helmcraft.test']);
        $this->assertSame(1000, Pesanan::count());
    }
}
