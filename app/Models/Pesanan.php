<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    use HasFactory;

    protected $table = 'pesanan_helm';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    protected $fillable = [
        'nama_pelanggan',
        'no_hp',
        'merk_helm',
        'request_warna',
        'biaya',
        'tanggal_masuk',
        'status_pengerjaan',
        'foto_helm',
    ];

    protected $casts = [
        'biaya' => 'integer',
    ];

    public function getKodePesananAttribute(): string
    {
        return 'HC-' . str_pad((string) $this->id_pesanan, 4, '0', STR_PAD_LEFT);
    }

    public function nextStatus(): ?string
    {
        return match ($this->status_pengerjaan) {
            'Antri'  => 'Proses',
            'Proses' => 'Selesai',
            default  => null,
        };
    }
}
