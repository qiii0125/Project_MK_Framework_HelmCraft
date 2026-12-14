<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePesananRequest;
use App\Http\Requests\UpdatePesananRequest;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('cari', ''));
        $status = (string) $request->input('status', '');

        $pesanan = $this->filteredQuery($cari, $status)
            ->paginate(10)
            ->onEachSide(1)
            ->withQueryString();

        $stats = $this->computeStats();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'html'   => view('partials.pesanan-list', compact('pesanan', 'cari', 'status'))->render(),
                'stats'  => $stats,
                'meta'   => [
                    'current_page' => $pesanan->currentPage(),
                    'last_page'    => $pesanan->lastPage(),
                    'total'        => $pesanan->total(),
                    'cari'         => $cari,
                    'status'       => $status,
                ],
            ], 200);
        }

        return view('helmcraft', compact('pesanan', 'stats', 'cari', 'status'));
    }

    public function create()
    {
        return view('create');
    }

    public function store(StorePesananRequest $request)
    {
        $validated = $request->validated();
        $validated['status_pengerjaan'] = 'Antri';
        $validated['foto_helm'] = '';

        if ($request->hasFile('foto_helm')) {
            $validated['foto_helm'] = $this->storeUploadedImage($request->file('foto_helm'));
        }

        $order = Pesanan::create($validated);

        return redirect('/helmcraft')->with('success', "Pesanan {$order->kode_pesanan} berhasil ditambahkan.");
    }

    public function edit(int $id)
    {
        $pesanan = Pesanan::findOrFail($id);

        return view('edit', compact('pesanan'));
    }

    public function update(UpdatePesananRequest $request, int $id)
    {
        $pesanan = Pesanan::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('foto_helm')) {
            $this->deleteUploadedImage($pesanan->foto_helm);
            $validated['foto_helm'] = $this->storeUploadedImage($request->file('foto_helm'));
        } else {
            unset($validated['foto_helm']);
        }

        $pesanan->update($validated);

        return redirect('/helmcraft')->with('success', "Perubahan pesanan {$pesanan->kode_pesanan} berhasil disimpan.");
    }

    public function updateStatus(Request $request, int $id)
    {
        $pesanan = Pesanan::findOrFail($id);
        $validated = $request->validate([
            'status_pengerjaan' => ['required', 'in:Antri,Proses,Selesai'],
        ]);

        $pesanan->update(['status_pengerjaan' => $validated['status_pengerjaan']]);
        $message = "Status {$pesanan->kode_pesanan} diperbarui menjadi {$pesanan->status_pengerjaan}.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => $message,
                'data'    => [
                    'id_pesanan'        => $pesanan->id_pesanan,
                    'kode_pesanan'      => $pesanan->kode_pesanan,
                    'status_pengerjaan' => $pesanan->status_pengerjaan,
                ],
                'stats'   => $this->computeStats(),
            ], 200);
        }

        return redirect()->back()->with('success', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $cari = trim((string) $request->input('cari', ''));
        $status = (string) $request->input('status', '');
        $rows = $this->filteredQuery($cari, $status)->get();

        $filename = 'helmcraft-pesanan-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Kode', 'Nama Pelanggan', 'No HP', 'Merk Helm', 'Permintaan Layanan', 'Tanggal Masuk', 'Biaya (Rp)', 'Status']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->kode_pesanan,
                    $this->neutralizeCsvCell($row->nama_pelanggan),
                    $this->neutralizeCsvCell($row->no_hp),
                    $this->neutralizeCsvCell($row->merk_helm),
                    $this->neutralizeCsvCell($row->request_warna),
                    $row->tanggal_masuk,
                    $row->biaya,
                    $row->status_pengerjaan,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $pesanan = Pesanan::findOrFail($id);
        $kode = $pesanan->kode_pesanan;
        $this->deleteUploadedImage($pesanan->foto_helm);
        $pesanan->delete();

        $message = "Pesanan {$kode} berhasil dihapus.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => $message,
                'stats'   => $this->computeStats(),
            ], 200);
        }

        return redirect('/helmcraft')->with('success', $message);
    }

    private function computeStats(): array
    {
        $summary = Pesanan::query()
            ->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status_pengerjaan = 'Antri' THEN 1 ELSE 0 END), 0) as antri,
                COALESCE(SUM(CASE WHEN status_pengerjaan = 'Proses' THEN 1 ELSE 0 END), 0) as proses,
                COALESCE(SUM(CASE WHEN status_pengerjaan = 'Selesai' THEN 1 ELSE 0 END), 0) as selesai,
                COALESCE(SUM(CASE WHEN status_pengerjaan = 'Selesai' THEN biaya ELSE 0 END), 0) as pendapatan
            ")
            ->first();

        $total = (int) ($summary->total ?? 0);
        $selesai = (int) ($summary->selesai ?? 0);

        return [
            'total'          => $total,
            'antri'          => (int) ($summary->antri ?? 0),
            'proses'         => (int) ($summary->proses ?? 0),
            'selesai'        => $selesai,
            'pendapatan'     => (int) ($summary->pendapatan ?? 0),
            'completion_pct' => $total > 0 ? (int) round(($selesai / $total) * 100) : 0,
        ];
    }

    private function filteredQuery(string $cari, string $status)
    {
        $query = Pesanan::query()->orderBy('id_pesanan', 'desc');

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_pelanggan', 'LIKE', "%{$cari}%")
                    ->orWhere('merk_helm', 'LIKE', "%{$cari}%")
                    ->orWhere('request_warna', 'LIKE', "%{$cari}%");
            });
        }

        if (in_array($status, ['Antri', 'Proses', 'Selesai'], true)) {
            $query->where('status_pengerjaan', $status);
        }

        return $query;
    }

    private function storeUploadedImage(UploadedFile $file): string
    {
        File::ensureDirectoryExists(public_path('uploads'));
        // Derive extension from validated MIME type rather than client filename.
        $ext = strtolower($file->extension() ?: 'jpg');
        $safeName = Str::uuid()->toString() . '.' . $ext;
        $file->move(public_path('uploads'), $safeName);

        return $safeName;
    }

    private function deleteUploadedImage(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = public_path('uploads/' . basename($filename));
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    private function neutralizeCsvCell(?string $value): string
    {
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }

        return $text;
    }
}
