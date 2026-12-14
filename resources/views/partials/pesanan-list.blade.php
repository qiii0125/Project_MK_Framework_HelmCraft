@if ($pesanan->isEmpty())
    <div class="state-box">
        @if ($cari !== '' || $status !== '')
            <h2 class="state-title">Pesanan tidak ditemukan</h2>
            <p class="state-desc">Tidak ada pesanan yang cocok dengan kata kunci atau filter status saat ini.</p>
            <a href="/helmcraft" class="btn btn-secondary js-reset-filter">Reset Filter</a>
        @else
            <h2 class="state-title">Belum ada pesanan tercatat</h2>
            <p class="state-desc">Tambahkan pesanan helm pertama untuk mulai mencatat antrean dan omzet studio.</p>
            <a href="/helmcraft/create" class="btn btn-primary">+ Tambah Pesanan Pertama</a>
        @endif
    </div>
@else
    <div class="desktop-table-only table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Foto</th>
                    <th>Pelanggan & Helm</th>
                    <th>Permintaan Layanan</th>
                    <th>Masuk</th>
                    <th class="num">Biaya</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pesanan as $row)
                    @php
                        $statusClass = match ($row->status_pengerjaan) {
                            'Selesai' => 'status-selesai',
                            'Proses'  => 'status-proses',
                            default   => 'status-antri',
                        };
                        $next = $row->nextStatus();
                    @endphp
                    <tr>
                        <td><span class="ticket-code">{{ $row->kode_pesanan }}</span></td>
                        <td>
                            @if ($row->foto_helm)
                                <button
                                    type="button"
                                    class="thumb-btn"
                                    data-preview-src="{{ asset('uploads/' . basename($row->foto_helm)) }}"
                                    data-preview-title="{{ $row->kode_pesanan }} ({{ $row->merk_helm }})"
                                    aria-label="Lihat foto helm {{ $row->kode_pesanan }}"
                                >
                                    <img
                                        src="{{ asset('uploads/' . basename($row->foto_helm)) }}"
                                        alt="Foto helm {{ $row->merk_helm }}"
                                        width="46"
                                        height="46"
                                        loading="lazy"
                                    >
                                </button>
                            @else
                                <span class="thumb-placeholder">Tanpa Foto</span>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $row->nama_pelanggan }}</div>
                            <div class="field-help" style="font-family: var(--font-mono); font-size: 0.78rem;">
                                {{ $row->no_hp }} &middot; {{ $row->merk_helm }}
                            </div>
                        </td>
                        <td style="max-width: 240px;">{{ $row->request_warna }}</td>
                        <td style="font-family: var(--font-mono); font-size: 0.8rem; white-space: nowrap;">{{ $row->tanggal_masuk }}</td>
                        <td class="num" style="font-weight: 600;">Rp {{ number_format($row->biaya, 0, ',', '.') }}</td>
                        <td>
                            <span class="status-badge {{ $statusClass }}">
                                <span class="status-mark" aria-hidden="true"></span>
                                {{ $row->status_pengerjaan }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                @if ($next)
                                    <form action="{{ route('helmcraft.status', $row->id_pesanan) }}" method="POST" class="js-status-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_pengerjaan" value="{{ $next }}">
                                        <button type="submit" class="btn btn-soft-sage btn-sm">
                                            Ke {{ $next }}
                                        </button>
                                    </form>
                                @endif
                                <a href="/helmcraft/{{ $row->id_pesanan }}/edit" class="btn btn-secondary btn-sm">Ubah</a>
                                <button
                                    type="button"
                                    class="btn btn-danger-outline btn-sm"
                                    data-delete-action="/helmcraft/{{ $row->id_pesanan }}"
                                    data-delete-label="{{ $row->kode_pesanan }} atas nama {{ $row->nama_pelanggan }}"
                                >
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mobile-cards-only">
        @foreach ($pesanan as $row)
            @php
                $statusClass = match ($row->status_pengerjaan) {
                    'Selesai' => 'status-selesai',
                    'Proses'  => 'status-proses',
                    default   => 'status-antri',
                };
                $next = $row->nextStatus();
            @endphp
            <article class="order-card">
                <div class="order-card-head">
                    <span class="ticket-code">{{ $row->kode_pesanan }}</span>
                    <span class="status-badge {{ $statusClass }}">
                        <span class="status-mark" aria-hidden="true"></span>
                        {{ $row->status_pengerjaan }}
                    </span>
                </div>

                <div class="order-card-body">
                    @if ($row->foto_helm)
                        <button
                            type="button"
                            class="thumb-btn"
                            data-preview-src="{{ asset('uploads/' . basename($row->foto_helm)) }}"
                            data-preview-title="{{ $row->kode_pesanan }} ({{ $row->merk_helm }})"
                            aria-label="Lihat foto helm {{ $row->kode_pesanan }}"
                        >
                            <img
                                src="{{ asset('uploads/' . basename($row->foto_helm)) }}"
                                alt="Foto helm {{ $row->merk_helm }}"
                                width="46"
                                height="46"
                                loading="lazy"
                            >
                        </button>
                    @else
                        <span class="thumb-placeholder">Tanpa Foto</span>
                    @endif

                    <div style="min-width: 0; flex: 1;">
                        <div style="font-weight: 600;">{{ $row->nama_pelanggan }}</div>
                        <div class="field-help">{{ $row->merk_helm }}</div>
                        <div style="font-size: 0.875rem; margin-top: 4px;">{{ $row->request_warna }}</div>
                    </div>
                </div>

                <div class="order-card-meta">
                    <div>
                        <div class="field-help">No. HP</div>
                        <div style="font-family: var(--font-mono);">{{ $row->no_hp }}</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="field-help">Biaya ({{ $row->tanggal_masuk }})</div>
                        <div style="font-family: var(--font-mono); font-weight: 600;">Rp {{ number_format($row->biaya, 0, ',', '.') }}</div>
                    </div>
                </div>

                <div class="order-card-actions">
                    @if ($next)
                        <form action="{{ route('helmcraft.status', $row->id_pesanan) }}" method="POST" class="js-status-form">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status_pengerjaan" value="{{ $next }}">
                            <button type="submit" class="btn btn-soft-sage btn-sm">Lanjut ke {{ $next }}</button>
                        </form>
                    @endif
                    <a href="/helmcraft/{{ $row->id_pesanan }}/edit" class="btn btn-secondary btn-sm">Ubah</a>
                    <button
                        type="button"
                        class="btn btn-danger-outline btn-sm"
                        data-delete-action="/helmcraft/{{ $row->id_pesanan }}"
                        data-delete-label="{{ $row->kode_pesanan }} atas nama {{ $row->nama_pelanggan }}"
                    >
                        Hapus
                    </button>
                </div>
            </article>
        @endforeach
    </div>

    {{ $pesanan->links('vendor.pagination.helmcraft') }}
@endif
