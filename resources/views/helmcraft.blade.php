@extends('layouts.app')

@section('title', 'Daftar Pesanan | HelmCraft Studio')

@section('content')
    @php
        $completionPct = $stats['completion_pct'] ?? ($stats['total'] > 0 ? round(($stats['selesai'] / $stats['total']) * 100) : 0);
    @endphp

    <header class="page-header">
        <div class="page-title-block">
            <h1>Daftar Pesanan Studio</h1>
            <p class="page-subtitle">Pantau antrean helm, perbarui tahap pengerjaan, dan ekspor laporan pesanan.</p>
        </div>

        <div class="page-actions">
            <a
                id="exportCsvBtn"
                href="{{ route('helmcraft.export', array_filter(['cari' => $cari, 'status' => $status])) }}"
                class="btn btn-secondary"
            >
                Unduh CSV
            </a>
        </div>
    </header>

    @if (session('success'))
        <div id="ajaxSuccessAlert" class="alert alert-success" role="status" aria-live="polite">
            <span id="ajaxSuccessText">{{ session('success') }}</span>
        </div>
    @else
        <div id="ajaxSuccessAlert" class="alert alert-success" role="status" aria-live="polite" style="display: none;">
            <span id="ajaxSuccessText"></span>
        </div>
    @endif

    <div id="ajaxErrorAlert" class="alert alert-danger" role="alert" style="display: none;">
        <span id="ajaxErrorText">Gagal memuat daftar pesanan.</span>
        <button type="button" id="retryOrdersBtn" class="btn btn-secondary btn-sm">Coba Muat Ulang</button>
    </div>

    <section class="orders-mosaic" aria-label="Ringkasan operasional studio">
        <article class="card-revenue">
            <div>
                <div class="swatch-eyebrow">Omzet Pesanan Selesai</div>
                <div id="statPendapatan" class="swatch-figure" style="margin-top: 6px;">Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600;">
                    <span id="statCompletionLabel">{{ number_format($stats['selesai'], 0, ',', '.') }} dari {{ number_format($stats['total'], 0, ',', '.') }} helm selesai</span>
                    <span id="statCompletionPct">{{ $completionPct }}%</span>
                </div>
                <div class="progress-strip" aria-hidden="true">
                    <div id="statCompletionBar" class="progress-strip-fill" style="width: {{ $completionPct }}%;"></div>
                </div>
            </div>
        </article>

        <div class="stage-stack">
            <a href="/helmcraft?status=Antri" data-stage-filter="Antri" class="stage-pill-card swatch-peach {{ $status === 'Antri' ? 'is-selected' : '' }}">
                <div>
                    <div class="swatch-eyebrow">Antri Pengerjaan</div>
                    <div style="font-size: 0.8rem; opacity: 0.85;">Menunggu masuk bilik cat</div>
                </div>
                <span id="statAntri" class="stage-count">{{ number_format($stats['antri'], 0, ',', '.') }}</span>
            </a>

            <a href="/helmcraft?status=Proses" data-stage-filter="Proses" class="stage-pill-card swatch-sky {{ $status === 'Proses' ? 'is-selected' : '' }}">
                <div>
                    <div class="swatch-eyebrow">Sedang Diproses</div>
                    <div style="font-size: 0.8rem; opacity: 0.85;">Tahap cat & clear coat</div>
                </div>
                <span id="statProses" class="stage-count">{{ number_format($stats['proses'], 0, ',', '.') }}</span>
            </a>
        </div>

        <article class="card-queue-cta">
            <div class="card-queue-meta">
                <div>
                    <div class="swatch-eyebrow">Total Tercatat</div>
                    <div id="statTotal" class="swatch-figure" style="margin-top: 4px;">{{ number_format($stats['total'], 0, ',', '.') }}</div>
                </div>
                <a href="/helmcraft?status=Selesai" data-stage-filter="Selesai" class="btn btn-soft-sage btn-sm">
                    Selesai: <span id="statSelesai">{{ number_format($stats['selesai'], 0, ',', '.') }}</span>
                </a>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <a href="/helmcraft/create" class="btn btn-primary" style="flex: 1;">+ Tambah Pesanan</a>
                <a
                    id="showAllStageBtn"
                    href="/helmcraft"
                    data-stage-filter=""
                    class="btn btn-secondary btn-sm"
                    style="{{ $status === '' ? 'display: none;' : '' }}"
                >
                    Semua
                </a>
            </div>
        </article>
    </section>

    <section class="filter-bar" aria-label="Pencarian dan filter pesanan">
        <form id="orderFilterForm" action="/helmcraft" method="GET" class="filter-form">
            <div class="filter-search">
                <label for="filterCari" class="sr-only">Cari pelanggan, merk helm, atau layanan</label>
                <input
                    id="filterCari"
                    type="search"
                    name="cari"
                    value="{{ $cari }}"
                    placeholder="Cari nama pelanggan, merk helm, atau warna..."
                    class="input"
                >
            </div>

            <div class="filter-status">
                <label for="filterStatus" class="sr-only">Filter status pengerjaan</label>
                <select id="filterStatus" name="status" class="select">
                    <option value="">Semua Status</option>
                    <option value="Antri" {{ $status === 'Antri' ? 'selected' : '' }}>Antri</option>
                    <option value="Proses" {{ $status === 'Proses' ? 'selected' : '' }}>Proses</option>
                    <option value="Selesai" {{ $status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>

            <button type="submit" class="btn btn-dark">Terapkan Filter</button>

            <a
                id="resetFilterBtn"
                href="/helmcraft"
                class="btn btn-secondary js-reset-filter"
                style="{{ ($cari !== '' || $status !== '') ? '' : 'display: none;' }}"
            >
                Reset
            </a>
        </form>

        <span id="ajaxLoadingBadge" class="field-help" role="status" aria-live="polite" style="display: none; font-weight: 600;">
            Memuat data pesanan...
        </span>
    </section>

    <section id="ordersPanel" class="panel" aria-label="Daftar pesanan helm" aria-busy="false">
        <div id="ordersListContainer">
            @include('partials.pesanan-list', compact('pesanan', 'cari', 'status'))
        </div>
    </section>

    <div id="deleteModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="modal-card">
            <div class="modal-head">
                <h2 id="deleteModalTitle" class="panel-title">Konfirmasi hapus pesanan</h2>
                <button type="button" class="btn btn-secondary btn-sm" data-close-modal="deleteModal" aria-label="Tutup dialog">Tutup</button>
            </div>
            <div class="modal-body">
                <p style="margin: 0;">Anda akan menghapus pesanan <strong id="deleteModalLabel"></strong>. Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal="deleteModal">Batal</button>
                <form id="deleteModalForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" id="confirmDeleteBtn" class="btn btn-danger-outline">Ya, Hapus Pesanan</button>
                </form>
            </div>
        </div>
    </div>

    <div id="photoModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="photoModalTitle">
        <div class="modal-card" style="max-width: 600px;">
            <div class="modal-head">
                <h2 id="photoModalTitle" class="panel-title">Foto Helm</h2>
                <button type="button" class="btn btn-secondary btn-sm" data-close-modal="photoModal" aria-label="Tutup pratinjau foto">Tutup</button>
            </div>
            <div class="modal-body" style="display: flex; justify-content: center; background: var(--canvas);">
                <img id="photoModalImg" src="" alt="Pratinjau foto helm" width="480" height="360" style="max-height: 65vh; width: auto; height: auto; border-radius: 12px;">
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.addEventListener('DOMContentLoaded', function () {
        let lastTrigger = null;
        let currentPage = {{ $pesanan->currentPage() }};
        let searchTimer = null;
        let activeRequest = null;

        function openModal(id, trigger) {
            const modal = document.getElementById(id);
            if (!modal) return;
            lastTrigger = trigger || document.activeElement;
            modal.classList.add('is-open');
            const firstBtn = modal.querySelector('button');
            if (firstBtn) firstBtn.focus();
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('is-open');
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        document.addEventListener('click', function (event) {
            const delBtn = event.target.closest('[data-delete-action]');
            if (delBtn) {
                document.getElementById('deleteModalForm').action = delBtn.getAttribute('data-delete-action');
                document.getElementById('deleteModalLabel').textContent = delBtn.getAttribute('data-delete-label');
                openModal('deleteModal', delBtn);
                return;
            }

            const prevBtn = event.target.closest('[data-preview-src]');
            if (prevBtn) {
                document.getElementById('photoModalImg').src = prevBtn.getAttribute('data-preview-src');
                document.getElementById('photoModalTitle').textContent = prevBtn.getAttribute('data-preview-title');
                openModal('photoModal', prevBtn);
                return;
            }

            const closeBtn = event.target.closest('[data-close-modal]');
            if (closeBtn) {
                closeModal(closeBtn.getAttribute('data-close-modal'));
                return;
            }

            if (event.target.classList && event.target.classList.contains('modal-backdrop')) {
                closeModal(event.target.id);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            document.querySelectorAll('.modal-backdrop.is-open').forEach(function (modal) {
                closeModal(modal.id);
            });
        });

        // Progressive enhancement: wire jQuery AJAX when jQuery is loaded.
        if (typeof window.jQuery === 'undefined') {
            return;
        }

        const $ = window.jQuery;
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });

        function formatNumber(n) {
            return Number(n || 0).toLocaleString('id-ID');
        }

        function formatRupiah(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        function updateStatsUI(stats) {
            if (!stats) return;
            const pct = typeof stats.completion_pct === 'number'
                ? stats.completion_pct
                : (stats.total > 0 ? Math.round((stats.selesai / stats.total) * 100) : 0);

            $('#statPendapatan').text(formatRupiah(stats.pendapatan));
            $('#statTotal').text(formatNumber(stats.total));
            $('#statAntri').text(formatNumber(stats.antri));
            $('#statProses').text(formatNumber(stats.proses));
            $('#statSelesai').text(formatNumber(stats.selesai));
            $('#statCompletionLabel').text(formatNumber(stats.selesai) + ' dari ' + formatNumber(stats.total) + ' helm selesai');
            $('#statCompletionPct').text(pct + '%');
            $('#statCompletionBar').css('width', pct + '%');
        }

        function syncFilterChrome(cari, status) {
            $('#filterCari').val(cari);
            $('#filterStatus').val(status);

            const hasFilter = cari !== '' || status !== '';
            $('#resetFilterBtn').toggle(hasFilter);
            $('#showAllStageBtn').toggle(status !== '');

            $('[data-stage-filter]').removeClass('is-selected');
            if (status !== '') {
                $('[data-stage-filter="' + status + '"].stage-pill-card').addClass('is-selected');
            }

            const exportParams = new URLSearchParams();
            if (cari !== '') exportParams.set('cari', cari);
            if (status !== '') exportParams.set('status', status);
            const qs = exportParams.toString();
            $('#exportCsvBtn').attr('href', '{{ route('helmcraft.export') }}' + (qs ? '?' + qs : ''));
        }

        function showSuccess(message) {
            $('#ajaxErrorAlert').hide();
            $('#ajaxSuccessText').text(message);
            $('#ajaxSuccessAlert').show();
        }

        function showError(message) {
            $('#ajaxErrorText').text(message);
            $('#ajaxErrorAlert').show();
        }

        function fetchOrders(page, scrollToTable) {
            const cari = ($('#filterCari').val() || '').trim();
            const status = $('#filterStatus').val() || '';
            const targetPage = page || 1;

            if (activeRequest && activeRequest.readyState !== 4) {
                activeRequest.abort();
            }

            $('#ajaxLoadingBadge').show();
            $('#ordersPanel').attr('aria-busy', 'true').css('opacity', '0.68');
            $('#ajaxErrorAlert').hide();

            const queryData = { page: targetPage };
            if (cari !== '') queryData.cari = cari;
            if (status !== '') queryData.status = status;

            activeRequest = $.ajax({
                url: '/helmcraft',
                method: 'GET',
                data: queryData,
                dataType: 'json'
            }).done(function (res) {
                if (res.status !== 'success') return;
                $('#ordersListContainer').html(res.html);
                updateStatsUI(res.stats);
                currentPage = (res.meta && res.meta.current_page) ? res.meta.current_page : 1;
                syncFilterChrome(cari, status);

                const urlParams = new URLSearchParams();
                if (cari !== '') urlParams.set('cari', cari);
                if (status !== '') urlParams.set('status', status);
                if (currentPage > 1) urlParams.set('page', String(currentPage));
                const nextUrl = '/helmcraft' + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', nextUrl);

                if (scrollToTable) {
                    const panelTop = $('#ordersPanel').offset().top - 84;
                    $('html, body').animate({ scrollTop: Math.max(0, panelTop) }, 160);
                }
            }).fail(function (xhr, textStatus) {
                if (textStatus === 'abort') return;
                showError('Gagal memuat data pesanan (HTTP ' + (xhr.status || 'jaringan') + ').');
            }).always(function () {
                $('#ajaxLoadingBadge').hide();
                $('#ordersPanel').attr('aria-busy', 'false').css('opacity', '1');
            });
        }

        $('#orderFilterForm').on('submit', function (event) {
            event.preventDefault();
            fetchOrders(1, false);
        });

        $('#filterCari').on('input', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                fetchOrders(1, false);
            }, 280);
        });

        $('#filterStatus').on('change', function () {
            fetchOrders(1, false);
        });

        $(document).on('click', '[data-stage-filter]', function (event) {
            event.preventDefault();
            const chosen = $(this).attr('data-stage-filter') || '';
            $('#filterStatus').val(chosen);
            fetchOrders(1, false);
        });

        $(document).on('click', '.js-reset-filter', function (event) {
            event.preventDefault();
            $('#filterCari').val('');
            $('#filterStatus').val('');
            fetchOrders(1, false);
        });

        $(document).on('click', '#ordersListContainer .pagination-controls a.page-btn', function (event) {
            event.preventDefault();
            const href = $(this).attr('href');
            if (!href) return;
            const parsed = new URL(href, window.location.origin);
            const nextPage = parseInt(parsed.searchParams.get('page') || '1', 10);
            fetchOrders(nextPage, true);
        });

        $(document).on('submit', '.js-status-form', function (event) {
            event.preventDefault();
            const $form = $(this);
            const $btn = $form.find('button[type="submit"]');
            const originalLabel = $btn.text();
            $btn.prop('disabled', true).text('Menyimpan...');

            $.ajax({
                url: $form.attr('action'),
                method: 'PATCH',
                data: { status_pengerjaan: $form.find('input[name="status_pengerjaan"]').val() },
                dataType: 'json'
            }).done(function (res) {
                if (res.message) showSuccess(res.message);
                updateStatsUI(res.stats);
                fetchOrders(currentPage, false);
            }).fail(function () {
                showError('Gagal memperbarui status pesanan.');
                $btn.prop('disabled', false).text(originalLabel);
            });
        });

        $('#deleteModalForm').on('submit', function (event) {
            event.preventDefault();
            const $form = $(this);
            const $btn = $('#confirmDeleteBtn');
            $btn.prop('disabled', true).text('Menghapus...');

            $.ajax({
                url: $form.attr('action'),
                method: 'DELETE',
                dataType: 'json'
            }).done(function (res) {
                closeModal('deleteModal');
                if (res.message) showSuccess(res.message);
                updateStatsUI(res.stats);
                fetchOrders(currentPage, false);
            }).fail(function () {
                closeModal('deleteModal');
                showError('Gagal menghapus pesanan.');
            }).always(function () {
                $btn.prop('disabled', false).text('Ya, Hapus Pesanan');
            });
        });

        $('#retryOrdersBtn').on('click', function () {
            fetchOrders(currentPage, false);
        });
    });
</script>
@endpush
