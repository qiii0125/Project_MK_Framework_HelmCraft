@extends('layouts.app')

@section('title', 'Ubah Pesanan ' . $pesanan->kode_pesanan . ' | HelmCraft Studio')

@section('content')
    <header class="page-header">
        <div class="page-title-block">
            <h1>Ubah Pesanan {{ $pesanan->kode_pesanan }}</h1>
            <p class="page-subtitle">Perbarui detail pesanan, tahap pengerjaan, atau ganti foto helm.</p>
        </div>
        <div class="page-actions">
            <a href="/helmcraft" class="btn btn-secondary">Kembali ke Daftar</a>
        </div>
    </header>

    <section class="panel" style="max-width: 780px; border-radius: var(--radius-hero); overflow: hidden;">
        <div style="background: var(--pastel-sky); color: var(--pastel-sky-ink); padding: 14px 22px; border-bottom: 1px solid var(--pastel-sky-line); font-weight: 600; font-size: 0.86rem;">
            Kode tiket aktif: <span class="input-mono">{{ $pesanan->kode_pesanan }}</span>
        </div>

        <div class="panel-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert" style="margin-bottom: 18px; flex-direction: column; align-items: flex-start; gap: 4px;">
                    <strong>Periksa kembali kolom berikut:</strong>
                    <ul style="margin: 4px 0 0; padding-left: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="/helmcraft/{{ $pesanan->id_pesanan }}" method="POST" enctype="multipart/form-data" class="form-grid">
                @csrf
                @method('PUT')

                <div class="form-grid form-grid-2">
                    <div class="field">
                        <label for="nama_pelanggan" class="field-label">Nama Pelanggan <span class="field-required">*</span></label>
                        <input
                            id="nama_pelanggan"
                            type="text"
                            name="nama_pelanggan"
                            value="{{ old('nama_pelanggan', $pesanan->nama_pelanggan) }}"
                            required
                            class="input @error('nama_pelanggan') is-invalid @enderror"
                        >
                        @error('nama_pelanggan')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="no_hp" class="field-label">Nomor HP / WhatsApp <span class="field-required">*</span></label>
                        <input
                            id="no_hp"
                            type="tel"
                            name="no_hp"
                            value="{{ old('no_hp', $pesanan->no_hp) }}"
                            required
                            class="input input-mono @error('no_hp') is-invalid @enderror"
                        >
                        @error('no_hp')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-grid form-grid-2">
                    <div class="field">
                        <label for="merk_helm" class="field-label">Merk & Tipe Helm <span class="field-required">*</span></label>
                        <input
                            id="merk_helm"
                            type="text"
                            name="merk_helm"
                            value="{{ old('merk_helm', $pesanan->merk_helm) }}"
                            required
                            class="input @error('merk_helm') is-invalid @enderror"
                        >
                        @error('merk_helm')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="tanggal_masuk" class="field-label">Tanggal Masuk <span class="field-required">*</span></label>
                        <input
                            id="tanggal_masuk"
                            type="date"
                            name="tanggal_masuk"
                            value="{{ old('tanggal_masuk', $pesanan->tanggal_masuk) }}"
                            required
                            class="input input-mono @error('tanggal_masuk') is-invalid @enderror"
                        >
                        @error('tanggal_masuk')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="request_warna" class="field-label">Permintaan Warna / Layanan <span class="field-required">*</span></label>
                    <input
                        id="request_warna"
                        type="text"
                        name="request_warna"
                        value="{{ old('request_warna', $pesanan->request_warna) }}"
                        required
                        class="input @error('request_warna') is-invalid @enderror"
                    >
                    @error('request_warna')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-grid form-grid-2">
                    <div class="field">
                        <label for="biaya" class="field-label">Biaya Pengerjaan (Rp) <span class="field-required">*</span></label>
                        <input
                            id="biaya"
                            type="number"
                            name="biaya"
                            value="{{ old('biaya', $pesanan->biaya) }}"
                            min="0"
                            step="1000"
                            required
                            class="input input-mono @error('biaya') is-invalid @enderror"
                        >
                        @error('biaya')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="status_pengerjaan" class="field-label">Status Pengerjaan <span class="field-required">*</span></label>
                        @php $currentStatus = old('status_pengerjaan', $pesanan->status_pengerjaan); @endphp
                        <select id="status_pengerjaan" name="status_pengerjaan" required class="select @error('status_pengerjaan') is-invalid @enderror">
                            <option value="Antri" {{ $currentStatus === 'Antri' ? 'selected' : '' }}>Antri</option>
                            <option value="Proses" {{ $currentStatus === 'Proses' ? 'selected' : '' }}>Proses</option>
                            <option value="Selesai" {{ $currentStatus === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        @error('status_pengerjaan')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="foto_helm" class="field-label">Ganti Foto Helm (Opsional)</label>
                    <input
                        id="foto_helm"
                        type="file"
                        name="foto_helm"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="file-input @error('foto_helm') is-invalid @enderror"
                    >
                    <span class="field-help">Biarkan kosong jika tidak ingin mengganti foto saat ini.</span>
                    @error('foto_helm')
                        <span class="field-error">{{ $message }}</span>
                    @enderror

                    @if ($pesanan->foto_helm)
                        <div style="margin-top: 8px; display: flex; align-items: center; gap: 12px; padding: 10px; background: var(--pastel-cream); border-radius: 12px; border: 1px solid var(--border);">
                            <img
                                src="{{ asset('uploads/' . basename($pesanan->foto_helm)) }}"
                                alt="Foto tersimpan {{ $pesanan->kode_pesanan }}"
                                width="56"
                                height="56"
                                style="width: 56px; height: 56px; object-fit: cover; border-radius: 10px;"
                            >
                            <span class="field-help" style="font-family: var(--font-mono);">Foto saat ini tersimpan</span>
                        </div>
                    @endif
                </div>

                <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; padding-top: 10px; border-top: 1px solid var(--border);">
                    <a href="/helmcraft" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
