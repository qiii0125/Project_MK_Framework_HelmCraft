<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pesanan'        => $this->id_pesanan,
            'kode_pesanan'      => $this->kode_pesanan,
            'nama_pelanggan'    => $this->nama_pelanggan,
            'no_hp'             => $this->no_hp,
            'merk_helm'         => $this->merk_helm,
            'request_warna'     => $this->request_warna,
            'biaya'             => (int) $this->biaya,
            'tanggal_masuk'     => $this->tanggal_masuk,
            'status_pengerjaan' => $this->status_pengerjaan,
            'foto_helm'         => $this->foto_helm,
            'foto_url'          => $this->foto_helm ? asset('uploads/' . basename($this->foto_helm)) : null,
        ];
    }
}
