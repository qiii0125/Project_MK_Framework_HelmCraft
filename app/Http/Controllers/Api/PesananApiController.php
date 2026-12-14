<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesananRequest;
use App\Http\Requests\UpdatePesananRequest;
use App\Http\Resources\PesananResource;
use App\Models\Pesanan;
use Illuminate\Http\Request;

class PesananApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::query()->orderBy('id_pesanan', 'desc');

        if ($request->filled('cari')) {
            $cari = trim((string) $request->input('cari'));
            $query->where(function ($q) use ($cari) {
                $q->where('nama_pelanggan', 'LIKE', "%{$cari}%")
                    ->orWhere('merk_helm', 'LIKE', "%{$cari}%")
                    ->orWhere('request_warna', 'LIKE', "%{$cari}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['Antri', 'Proses', 'Selesai'], true)) {
            $query->where('status_pengerjaan', $request->input('status'));
        }

        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $paginator = $query->paginate($perPage);
        $paginator->through(static fn (Pesanan $item) => (new PesananResource($item))->resolve($request));

        return response()->json([
            'status' => 'success',
            'data'   => $paginator,
        ], 200);
    }

    public function show(Request $request, int $id)
    {
        $pesanan = Pesanan::find($id);

        if (!$pesanan) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pesanan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => (new PesananResource($pesanan))->resolve($request),
        ], 200);
    }

    public function store(StorePesananRequest $request)
    {
        $validated = $request->validated();
        $validated['status_pengerjaan'] = $validated['status_pengerjaan'] ?? 'Antri';
        $validated['foto_helm'] = '';

        $pesanan = Pesanan::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pesanan helm berhasil dibuat melalui API.',
            'data'    => (new PesananResource($pesanan))->resolve($request),
        ], 201);
    }

    public function update(UpdatePesananRequest $request, int $id)
    {
        $pesanan = Pesanan::find($id);

        if (!$pesanan) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pesanan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validated();
        unset($validated['foto_helm']);

        $pesanan->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pesanan helm berhasil diperbarui melalui API.',
            'data'    => (new PesananResource($pesanan))->resolve($request),
        ], 200);
    }

    public function destroy(int $id)
    {
        $pesanan = Pesanan::find($id);

        if (!$pesanan) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pesanan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $pesanan->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pesanan helm berhasil dihapus melalui API.',
        ], 200);
    }
}
