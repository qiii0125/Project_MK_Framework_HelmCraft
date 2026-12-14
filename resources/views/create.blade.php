@extends('layouts.app')

@section('title', 'Tambah Pesanan | HelmCraft Studio')

@section('content')
    <header class="page-header">
        <div class="page-title-block">
            <h1>Tambah Pesanan Helm</h1>
            <p class="page-subtitle">Catat detail pelanggan, tipe helm, permintaan warna, dan estimasi biaya pengerjaan.</p>
        </div>
        <div class="page-actions">
            <a href="/helmcraft" class="btn btn-secondary">Kembali ke Daftar</a>
        </div>
    </header>

    <section class="panel" style="max-width: 780px; border-radius: var(--radius-hero); overflow: hidden;">
        <div style="background: var(--pastel-peach); color: var(--pastel-peach-ink); padding: 14px 22px; border-bottom: 1px solid var(--pastel-peach-line); font-weight: 600; font-size: 0.86rem;">
            Pesanan baru otomatis masuk ke tahap Antri.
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

            <form action="/helmcraft" method="POST" enctype="multipart/form-data" class="form-grid">
                @csrf

                <div class="form-grid form-grid-2">
                    <div class="field">
                        <label for="nama_pelanggan" class="field-label">Nama Pelanggan <span class="field-required">*</span></label>
                        <input
                            id="nama_pelanggan"
                            type="text"
                            name="nama_pelanggan"
                            value="{{ old('nama_pelanggan') }}"
                            placeholder="Masukkan nama lengkap pelanggan"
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
                            value="{{ old('no_hp') }}"
                            placeholder="0812xxxxxxxx"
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
                            value="{{ old('merk_helm') }}"
                            placeholder="Contoh: KYT TT-Course, Shoei X-14"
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
                            value="{{ old('tanggal_masuk', date('Y-m-d')) }}"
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
                        value="{{ old('request_warna') }}"
                        placeholder="Contoh: Repaint Nardo Grey Glossy + Clear Coat"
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
                            value="{{ old('biaya') }}"
                            min="0"
                            step="1000"
                            placeholder="350000"
                            required
                            class="input input-mono @error('biaya') is-invalid @enderror"
                        >
                        <span class="field-help">Isi nominal angka bulat tanpa titik atau koma.</span>
                        @error('biaya')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="foto_helm" class="field-label">Foto Kondisi Awal Helm (Opsional)</label>
                        <input
                            id="foto_helm"
                            type="file"
                            name="foto_helm"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="file-input @error('foto_helm') is-invalid @enderror"
                        >
                        <span class="field-help">Format JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</span>
                        @error('foto_helm')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div id="previewBox" style="display: none; align-items: center; gap: 12px; padding: 12px; background: var(--pastel-cream); border-radius: 12px; border: 1px solid var(--border);">
                    <img id="previewImg" src="" alt="Pratinjau foto helm" width="64" height="64" style="width: 64px; height: 64px; object-fit: cover; border-radius: 10px;">
                    <span id="previewName" class="field-help" style="font-family: var(--font-mono);"></span>
                </div>

                <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; padding-top: 10px; border-top: 1px solid var(--border);">
                    <a href="/helmcraft" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Pesanan</button>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('foto_helm');
        const box = document.getElementById('previewBox');
        const img = document.getElementById('previewImg');
        const nameEl = document.getElementById('previewName');

        if (!input) return;
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) {
                box.style.display = 'none';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                nameEl.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                box.style.display = 'flex';
            };
            reader.readAsDataURL(file);
        });
    })();
</script>
@endpush
