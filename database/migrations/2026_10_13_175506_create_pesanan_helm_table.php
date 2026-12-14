<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pesanan_helm')) {
            Schema::create('pesanan_helm', function (Blueprint $table) {
                $table->id('id_pesanan');
                $table->string('nama_pelanggan', 100);
                $table->string('no_hp', 25);
                $table->string('merk_helm', 100);
                $table->string('request_warna', 150);
                $table->integer('biaya')->default(0);
                $table->date('tanggal_masuk');
                $table->string('status_pengerjaan', 20)->default('Antri')->index();
                $table->string('foto_helm')->default('');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_helm');
    }
};
