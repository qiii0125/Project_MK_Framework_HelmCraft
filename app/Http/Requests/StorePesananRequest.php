<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_pelanggan'    => ['required', 'string', 'max:100'],
            'no_hp'             => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s]{8,25}$/'],
            'merk_helm'         => ['required', 'string', 'max:100'],
            'request_warna'     => ['required', 'string', 'max:150'],
            'biaya'             => ['required', 'integer', 'min:0', 'max:100000000'],
            'tanggal_masuk'     => ['required', 'date'],
            'status_pengerjaan' => ['nullable', 'in:Antri,Proses,Selesai'],
            'foto_helm'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'nama_pelanggan.max'      => 'Nama pelanggan maksimal 100 karakter.',
            'no_hp.required'          => 'Nomor HP atau WhatsApp wajib diisi.',
            'no_hp.regex'             => 'Nomor HP harus berisi 8 hingga 25 digit angka.',
            'merk_helm.required'      => 'Merk dan tipe helm wajib diisi.',
            'request_warna.required'  => 'Detail permintaan warna atau layanan wajib diisi.',
            'biaya.required'          => 'Biaya pengerjaan wajib diisi.',
            'biaya.integer'           => 'Biaya harus berupa angka bulat dalam rupiah.',
            'biaya.min'               => 'Biaya tidak boleh bernilai negatif.',
            'tanggal_masuk.required'  => 'Tanggal masuk wajib dipilih.',
            'tanggal_masuk.date'      => 'Format tanggal masuk tidak valid.',
            'status_pengerjaan.in'    => 'Status harus salah satu dari Antri, Proses, atau Selesai.',
            'foto_helm.image'         => 'File yang diunggah harus berupa gambar valid.',
            'foto_helm.mimes'         => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto_helm.max'           => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
