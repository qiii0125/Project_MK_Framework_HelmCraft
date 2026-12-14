@extends('layouts.app')

@section('title', 'Monitoring API | HelmCraft Studio')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
@endpush

@section('content')
    <header class="page-header">
        <div class="page-title-block">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                <h1>Monitoring & Telemetri API</h1>
                <span id="healthBadge" class="status-badge status-selesai" aria-live="polite">
                    <span class="status-mark" aria-hidden="true"></span>
                    Memuat
                </span>
            </div>
            <p class="page-subtitle">Pantau latensi, trafik, rasio error, dan saturasi REST API HelmCraft secara berkala.</p>
        </div>

        <div class="page-actions">
            <div class="segmented" role="group" aria-label="Rentang waktu metrik">
                <button type="button" class="segmented-btn" data-window="15m">15 Menit</button>
                <button type="button" class="segmented-btn" data-window="1h">1 Jam</button>
                <button type="button" class="segmented-btn" data-window="24h">24 Jam</button>
                <button type="button" class="segmented-btn is-active" data-window="all">Semua</button>
            </div>
            <button type="button" id="toggleAutoBtn" class="btn btn-secondary btn-sm" aria-pressed="true">
                Polling: Aktif (3d)
            </button>
        </div>
    </header>

    <div id="telemetryErrorBanner" class="alert alert-danger" role="alert" style="display: none;">
        <span id="telemetryErrorText">Gagal memuat data telemetri.</span>
        <button type="button" id="retryTelemetryBtn" class="btn btn-secondary btn-sm">Coba Muat Ulang</button>
    </div>

    <div id="telemetryNotice" class="alert alert-info" role="status" aria-live="polite" style="display: none;"></div>

    <section class="telemetry-hero-grid" aria-label="Ringkasan Four Golden Signals">
        <article class="latency-hero-card">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span class="swatch-eyebrow">Latensi Respons Rata-rata</span>
                <span class="input-mono" style="font-size: 0.78rem;">satuan ms</span>
            </div>

            <div id="latAvg" class="swatch-figure">0 ms</div>

            <div class="latency-pills">
                <span class="mini-stat-pill">P50: <strong id="latP50">0 ms</strong></span>
                <span class="mini-stat-pill">P95: <strong id="latP95">0 ms</strong></span>
                <span class="mini-stat-pill">P99: <strong id="latP99">0 ms</strong></span>
            </div>
        </article>

        <div class="telemetry-side-stack">
            <article class="traffic-wide-card">
                <div>
                    <div class="swatch-eyebrow">Trafik Request API</div>
                    <div id="trafTotal" class="swatch-figure" style="font-size: 2rem; margin-top: 2px;">0 req</div>
                </div>
                <div style="text-align: right; font-family: var(--font-mono); font-size: 0.82rem;">
                    <div>Laju: <strong id="trafRpm">0 RPM</strong></div>
                    <div style="opacity: 0.85;">Diperbarui: <strong id="lastUpdated">-</strong></div>
                </div>
            </article>

            <div class="telemetry-bottom-pair">
                <article id="errorCard" class="error-swatch-card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="swatch-eyebrow">Rasio Error</span>
                        <span class="input-mono" style="font-size: 0.75rem;">4xx / 5xx</span>
                    </div>
                    <div id="errRate" class="swatch-figure" style="font-size: 1.9rem;">0%</div>
                    <div style="display: flex; justify-content: space-between; font-family: var(--font-mono); font-size: 0.76rem;">
                        <span>4xx: <strong id="err4xx">0</strong></span>
                        <span>5xx: <strong id="err5xx">0</strong></span>
                        <span>Total: <strong id="errTotal">0</strong></span>
                    </div>
                </article>

                <article class="saturation-swatch-card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="swatch-eyebrow">Saturasi & Memori</span>
                        <span class="input-mono" style="font-size: 0.75rem;">kapasitas</span>
                    </div>
                    <div>
                        <div id="satLoad" class="swatch-figure" style="font-size: 1.9rem;">0%</div>
                        <div class="meter-track" style="margin-top: 8px;" aria-hidden="true">
                            <div id="satBar" class="meter-fill" style="width: 0%;"></div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-family: var(--font-mono); font-size: 0.76rem;">
                        <span>RAM: <strong id="satMem">0 MB</strong></span>
                        <span>Puncak: <strong id="satPeak">0 MB</strong></span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="sim-strip" aria-label="Simulator trafik dan gangguan">
        <div style="font-size: 0.86rem;">
            <strong>Simulator uji cepat</strong>
            <span style="color: var(--ink-muted); margin-left: 6px;">Kirim request ke <span class="input-mono">/api/pesanan</span></span>
        </div>

        <div class="page-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-sim="hit1">+1 Request</button>
            <button type="button" class="btn btn-dark btn-sm" data-sim="burst15">Burst 15x</button>
            <button type="button" class="btn btn-secondary btn-sm" data-sim="err404">Simulasi 404</button>
            <button type="button" class="btn btn-secondary btn-sm" data-sim="err401">Simulasi 401</button>

            @if ($isAdmin)
                <button type="button" id="openFlushBtn" class="btn btn-danger-outline btn-sm">Bersihkan Log</button>
            @else
                <a href="/login" class="btn btn-secondary btn-sm">Masuk Admin untuk Bersihkan Log</a>
            @endif
        </div>
    </section>

    <section class="telemetry-split" aria-label="Grafik latensi dan rincian rute">
        <article class="panel">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Latensi 25 request terakhir</h2>
                    <p id="chartSummary" class="panel-caption">Titik persegi marun menandai request gagal (4xx/5xx) atau lambat (&ge; 300 ms).</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-box">
                    <canvas id="latencyChart" aria-label="Grafik latensi 25 request terakhir"></canvas>
                </div>
            </div>
        </article>

        <article class="panel panel-cream">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Endpoint teratas</h2>
                    <p class="panel-caption">Urutan berdasarkan jumlah hit tertinggi</p>
                </div>
            </div>
            <div id="endpointList" class="panel-body" style="display: flex; flex-direction: column; gap: 10px;">
                <p class="field-help">Memuat daftar endpoint...</p>
            </div>
        </article>
    </section>

    <section class="panel" aria-label="Log audit request API">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Log audit request</h2>
                <p class="panel-caption">
                    Basis data: <span class="input-mono">{{ $storageDriver }}</span> (<span class="input-mono">api_logs</span>) &middot; File: <span class="input-mono">storage/logs/api_monitoring.log</span>
                </p>
            </div>

            <div class="page-actions">
                <div class="segmented" role="group" aria-label="Filter status HTTP">
                    <button type="button" class="segmented-btn is-active" data-status-group="">Semua</button>
                    <button type="button" class="segmented-btn" data-status-group="2xx">2xx Sukses</button>
                    <button type="button" class="segmented-btn" data-status-group="4xx">4xx Klien</button>
                    <button type="button" class="segmented-btn" data-status-group="5xx">5xx Server</button>
                </div>
                <label for="logSearchInput" class="sr-only">Cari endpoint atau pesan error</label>
                <input
                    id="logSearchInput"
                    type="search"
                    placeholder="Cari path atau pesan..."
                    class="input"
                    style="width: 220px;"
                >
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Metode</th>
                        <th>Endpoint</th>
                        <th>Status</th>
                        <th class="num">Latensi</th>
                        <th class="num">Memori</th>
                        <th>Pesan</th>
                    </tr>
                </thead>
                <tbody id="logTableBody">
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 28px; color: var(--ink-muted);">Memuat log request...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="logPaginationBar" class="pagination-bar" style="display: none;">
            <span id="logPaginationInfo"></span>
            <div class="pagination-controls">
                <button type="button" id="logPrevBtn" class="page-btn">Sebelumnya</button>
                <span id="logPageIndicator" class="page-btn is-current">1</span>
                <button type="button" id="logNextBtn" class="page-btn">Berikutnya</button>
            </div>
        </div>
    </section>

    @if ($isAdmin)
        <div id="flushModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="flushModalTitle">
            <div class="modal-card">
                <div class="modal-head">
                    <h2 id="flushModalTitle" class="panel-title">Bersihkan seluruh log</h2>
                    <button type="button" class="btn btn-secondary btn-sm" id="closeFlushBtn">Tutup</button>
                </div>
                <div class="modal-body">
                    <p style="margin: 0;">Seluruh catatan di tabel <span class="input-mono">api_logs</span> dan file <span class="input-mono">api_monitoring.log</span> akan dihapus permanen.</p>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" id="cancelFlushBtn">Batal</button>
                    <button type="button" class="btn btn-danger-outline" id="confirmFlushBtn">Ya, Bersihkan Log</button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        let activeWindow = 'all';
        let activeStatusGroup = '';
        let activeSearch = '';
        let currentPage = 1;
        let lastPage = 1;
        let autoRefresh = true;
        let refreshTimer = null;
        let searchDebounce = null;
        let latencyChart = null;

        const healthMap = {
            HEALTHY: { label: 'Sehat', cls: 'status-badge status-selesai' },
            WARNING: { label: 'Peringatan', cls: 'status-badge status-antri' },
            CRITICAL: { label: 'Kritis', cls: 'status-badge status-error' }
        };

        function clearElement(el) {
            while (el.firstChild) {
                el.removeChild(el.firstChild);
            }
        }

        function createStatusBadge(code) {
            const span = document.createElement('span');
            if (code >= 500) {
                span.className = 'status-badge status-error';
            } else if (code >= 400) {
                span.className = 'status-badge status-antri';
            } else {
                span.className = 'status-badge status-selesai';
            }

            const mark = document.createElement('span');
            mark.className = 'status-mark';
            mark.setAttribute('aria-hidden', 'true');
            span.appendChild(mark);
            span.appendChild(document.createTextNode(String(code)));
            return span;
        }

        function showError(message) {
            const banner = document.getElementById('telemetryErrorBanner');
            const text = document.getElementById('telemetryErrorText');
            text.textContent = message;
            banner.style.display = 'flex';
        }

        function hideError() {
            document.getElementById('telemetryErrorBanner').style.display = 'none';
        }

        function showNotice(message) {
            const box = document.getElementById('telemetryNotice');
            box.textContent = message;
            box.style.display = 'flex';
            window.setTimeout(function () {
                box.style.display = 'none';
            }, 3500);
        }

        function ensureChart() {
            if (latencyChart || typeof window.Chart === 'undefined') return;
            const canvas = document.getElementById('latencyChart');
            if (!canvas) return;

            latencyChart = new window.Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Latensi (ms)',
                        data: [],
                        borderColor: '#4F46A5',
                        backgroundColor: 'rgba(233, 228, 248, 0.55)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.28,
                        pointRadius: [],
                        pointStyle: [],
                        pointBackgroundColor: [],
                        pointBorderColor: []
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            ticks: { color: '#575363', font: { family: 'IBM Plex Mono', size: 11 } },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: '#575363', font: { family: 'IBM Plex Mono', size: 11 } },
                            grid: { color: '#EFEBE2' }
                        }
                    }
                }
            });
        }

        async function fetchMetrics() {
            const res = await fetch('/api/monitoring/metrics?window=' + encodeURIComponent(activeWindow), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) {
                throw new Error('Server mengembalikan status ' + res.status);
            }
            const json = await res.json();
            if (json.status !== 'success') return;

            const s = json.signals;
            const badge = document.getElementById('healthBadge');
            const mapped = healthMap[json.health_status] || healthMap.HEALTHY;
            badge.className = mapped.cls;
            clearElement(badge);
            const dot = document.createElement('span');
            dot.className = 'status-mark';
            dot.setAttribute('aria-hidden', 'true');
            badge.appendChild(dot);
            badge.appendChild(document.createTextNode(mapped.label));

            document.getElementById('latAvg').textContent = s.latency.avg_ms + ' ms';
            document.getElementById('latP50').textContent = s.latency.p50_ms + ' ms';
            document.getElementById('latP95').textContent = s.latency.p95_ms + ' ms';
            document.getElementById('latP99').textContent = s.latency.p99_ms + ' ms';

            document.getElementById('trafTotal').textContent = s.traffic.total_requests + ' req';
            document.getElementById('trafRpm').textContent = s.traffic.requests_per_minute + ' RPM';
            document.getElementById('lastUpdated').textContent = new Date().toLocaleTimeString('id-ID');

            document.getElementById('errRate').textContent = s.errors.error_rate_pct + '%';
            document.getElementById('errorCard').classList.toggle('has-errors', s.errors.error_rate_pct > 0);
            document.getElementById('err4xx').textContent = String(s.errors.client_4xx);
            document.getElementById('err5xx').textContent = String(s.errors.server_5xx);
            document.getElementById('errTotal').textContent = String(s.errors.total_errors);

            const loadPct = s.saturation.traffic_load_pct;
            document.getElementById('satLoad').textContent = loadPct + '%';
            document.getElementById('satBar').style.width = Math.min(100, loadPct) + '%';
            document.getElementById('satMem').textContent = s.saturation.avg_memory_mb + ' MB';
            document.getElementById('satPeak').textContent = s.saturation.peak_memory_mb + ' MB';

            const timeline = json.timeline || [];
            ensureChart();
            if (latencyChart) {
                latencyChart.data.labels = timeline.map(function (item) { return '#' + item.id; });
                const ds = latencyChart.data.datasets[0];
                ds.data = timeline.map(function (item) { return item.latency_ms; });
                ds.pointRadius = timeline.map(function (item) { return (item.is_error || item.latency_ms >= 300) ? 5 : 3; });
                ds.pointStyle = timeline.map(function (item) { return (item.is_error || item.latency_ms >= 300) ? 'rect' : 'circle'; });
                ds.pointBackgroundColor = timeline.map(function (item) { return (item.is_error || item.latency_ms >= 300) ? '#881337' : '#4F46A5'; });
                ds.pointBorderColor = ds.pointBackgroundColor;
                latencyChart.update('none');
            }

            // Build endpoint list via DOM nodes to prevent Stored XSS.
            const epContainer = document.getElementById('endpointList');
            clearElement(epContainer);
            const endpoints = s.traffic.by_endpoint || [];
            if (endpoints.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'field-help';
                empty.textContent = 'Belum ada trafik terekam pada rentang waktu ini. Gunakan tombol simulator di atas untuk mengirim request uji.';
                epContainer.appendChild(empty);
            } else {
                const maxHits = Math.max.apply(null, endpoints.map(function (e) { return Number(e.hits) || 0; }).concat([1]));
                endpoints.forEach(function (ep) {
                    const widthPct = Math.round(((Number(ep.hits) || 0) / maxHits) * 100);

                    const item = document.createElement('div');
                    item.className = 'route-bar-item';

                    const fill = document.createElement('div');
                    fill.className = 'route-bar-fill';
                    fill.style.width = widthPct + '%';

                    const content = document.createElement('div');
                    content.className = 'route-bar-content';

                    const left = document.createElement('div');
                    left.style.minWidth = '0';

                    const titleRow = document.createElement('div');
                    titleRow.style.fontFamily = 'var(--font-mono)';
                    titleRow.style.fontSize = '0.8rem';
                    titleRow.style.overflow = 'hidden';
                    titleRow.style.textOverflow = 'ellipsis';
                    titleRow.style.whiteSpace = 'nowrap';

                    const methodSpan = document.createElement('strong');
                    methodSpan.textContent = ep.method + ' ';
                    titleRow.appendChild(methodSpan);
                    titleRow.appendChild(document.createTextNode(ep.endpoint));

                    const metaRow = document.createElement('div');
                    metaRow.className = 'field-help';
                    metaRow.style.fontFamily = 'var(--font-mono)';
                    metaRow.style.fontSize = '0.75rem';
                    metaRow.textContent = 'rata-rata ' + ep.avg_latency_ms + ' ms | error ' + ep.error_count;

                    left.appendChild(titleRow);
                    left.appendChild(metaRow);

                    const hitsSpan = document.createElement('strong');
                    hitsSpan.style.fontFamily = 'var(--font-mono)';
                    hitsSpan.style.flexShrink = '0';
                    hitsSpan.textContent = String(ep.hits);

                    content.appendChild(left);
                    content.appendChild(hitsSpan);

                    item.appendChild(fill);
                    item.appendChild(content);
                    epContainer.appendChild(item);
                });
            }
        }

        async function fetchLogs() {
            const params = new URLSearchParams();
            params.set('page', String(currentPage));
            params.set('per_page', '12');
            if (activeStatusGroup) params.set('status_group', activeStatusGroup);
            if (activeSearch) params.set('search', activeSearch);

            const res = await fetch('/api/monitoring/logs?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) {
                throw new Error('Gagal memuat log audit (HTTP ' + res.status + ')');
            }
            const json = await res.json();
            const pageData = json.data || {};
            const rows = pageData.data || [];
            currentPage = pageData.current_page || 1;
            lastPage = pageData.last_page || 1;

            const tbody = document.getElementById('logTableBody');
            clearElement(tbody);

            if (rows.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.style.textAlign = 'center';
                td.style.padding = '28px';
                td.style.color = 'var(--ink-muted)';
                td.textContent = activeSearch || activeStatusGroup
                    ? 'Tidak ada log yang cocok dengan filter aktif.'
                    : 'Belum ada log request terekam. Jalankan simulator trafik untuk melihat data.';
                tr.appendChild(td);
                tbody.appendChild(tr);
            } else {
                rows.forEach(function (log) {
                    const tr = document.createElement('tr');

                    const tdTime = document.createElement('td');
                    tdTime.style.fontFamily = 'var(--font-mono)';
                    tdTime.style.fontSize = '0.8rem';
                    tdTime.style.whiteSpace = 'nowrap';
                    tdTime.textContent = log.created_at ? new Date(log.created_at).toLocaleTimeString('id-ID') : '-';

                    const tdMethod = document.createElement('td');
                    tdMethod.style.fontFamily = 'var(--font-mono)';
                    tdMethod.style.fontWeight = '600';
                    tdMethod.textContent = log.method;

                    const tdPath = document.createElement('td');
                    tdPath.style.fontFamily = 'var(--font-mono)';
                    tdPath.style.fontSize = '0.82rem';
                    tdPath.style.maxWidth = '280px';
                    tdPath.style.overflow = 'hidden';
                    tdPath.style.textOverflow = 'ellipsis';
                    tdPath.style.whiteSpace = 'nowrap';
                    tdPath.title = log.endpoint;
                    tdPath.textContent = log.endpoint;

                    const tdStatus = document.createElement('td');
                    tdStatus.appendChild(createStatusBadge(log.status_code));

                    const tdLat = document.createElement('td');
                    tdLat.className = 'num';
                    tdLat.textContent = log.latency_ms + ' ms';

                    const tdMem = document.createElement('td');
                    tdMem.className = 'num';
                    tdMem.textContent = log.memory_mb + ' MB';

                    const tdMsg = document.createElement('td');
                    tdMsg.style.maxWidth = '280px';
                    tdMsg.style.overflow = 'hidden';
                    tdMsg.style.textOverflow = 'ellipsis';
                    tdMsg.style.whiteSpace = 'nowrap';
                    tdMsg.title = log.error_message || '';
                    tdMsg.textContent = log.error_message || '-';

                    tr.appendChild(tdTime);
                    tr.appendChild(tdMethod);
                    tr.appendChild(tdPath);
                    tr.appendChild(tdStatus);
                    tr.appendChild(tdLat);
                    tr.appendChild(tdMem);
                    tr.appendChild(tdMsg);
                    tbody.appendChild(tr);
                });
            }

            const bar = document.getElementById('logPaginationBar');
            if ((pageData.total || 0) > 0) {
                bar.style.display = 'flex';
                document.getElementById('logPaginationInfo').textContent =
                    'Menampilkan ' + (pageData.from || 0) + ' sampai ' + (pageData.to || 0) + ' dari ' + pageData.total + ' log';
                document.getElementById('logPageIndicator').textContent = currentPage + ' / ' + lastPage;
                document.getElementById('logPrevBtn').disabled = currentPage <= 1;
                document.getElementById('logNextBtn').disabled = currentPage >= lastPage;
            } else {
                bar.style.display = 'none';
            }
        }

        async function refreshAll() {
            try {
                await Promise.all([fetchMetrics(), fetchLogs()]);
                hideError();
            } catch (err) {
                showError('Tidak dapat memuat data telemetri: ' + (err && err.message ? err.message : 'kesalahan jaringan'));
            }
        }

        function startPolling() {
            if (refreshTimer) window.clearInterval(refreshTimer);
            refreshTimer = window.setInterval(refreshAll, 3000);
        }

        function stopPolling() {
            if (refreshTimer) {
                window.clearInterval(refreshTimer);
                refreshTimer = null;
            }
        }

        document.getElementById('toggleAutoBtn').addEventListener('click', function () {
            autoRefresh = !autoRefresh;
            this.textContent = autoRefresh ? 'Polling: Aktif (3d)' : 'Polling: Dijeda';
            this.setAttribute('aria-pressed', autoRefresh ? 'true' : 'false');
            if (autoRefresh) {
                refreshAll();
                startPolling();
            } else {
                stopPolling();
            }
        });

        document.getElementById('retryTelemetryBtn').addEventListener('click', refreshAll);

        document.querySelectorAll('[data-window]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeWindow = btn.getAttribute('data-window');
                document.querySelectorAll('[data-window]').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                refreshAll();
            });
        });

        document.querySelectorAll('[data-status-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeStatusGroup = btn.getAttribute('data-status-group');
                currentPage = 1;
                document.querySelectorAll('[data-status-group]').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                fetchLogs();
            });
        });

        document.getElementById('logSearchInput').addEventListener('input', function (event) {
            activeSearch = event.target.value.trim();
            currentPage = 1;
            window.clearTimeout(searchDebounce);
            searchDebounce = window.setTimeout(fetchLogs, 250);
        });

        document.getElementById('logPrevBtn').addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage -= 1;
                fetchLogs();
            }
        });

        document.getElementById('logNextBtn').addEventListener('click', function () {
            if (currentPage < lastPage) {
                currentPage += 1;
                fetchLogs();
            }
        });

        document.querySelectorAll('[data-sim]').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                const action = btn.getAttribute('data-sim');
                const originalText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Mengirim...';
                try {
                    if (action === 'hit1') {
                        await fetch('/api/pesanan?per_page=10');
                    } else if (action === 'burst15') {
                        const reqs = [];
                        for (let i = 0; i < 15; i += 1) {
                            reqs.push(fetch('/api/pesanan?per_page=10'));
                        }
                        await Promise.all(reqs);
                    } else if (action === 'err404') {
                        await fetch('/api/pesanan/999999');
                    } else if (action === 'err401') {
                        await fetch('/api/pesanan', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({})
                        });
                    }
                    await refreshAll();
                } finally {
                    btn.disabled = false;
                    btn.textContent = originalText;
                }
            });
        });

        const flushModal = document.getElementById('flushModal');
        const openFlushBtn = document.getElementById('openFlushBtn');
        const closeFlushBtn = document.getElementById('closeFlushBtn');
        const cancelFlushBtn = document.getElementById('cancelFlushBtn');
        const confirmFlushBtn = document.getElementById('confirmFlushBtn');

        function closeFlushModal() {
            if (!flushModal) return;
            flushModal.classList.remove('is-open');
            if (openFlushBtn) openFlushBtn.focus();
        }

        if (openFlushBtn && flushModal) {
            openFlushBtn.addEventListener('click', function () {
                flushModal.classList.add('is-open');
                if (confirmFlushBtn) confirmFlushBtn.focus();
            });
            closeFlushBtn.addEventListener('click', closeFlushModal);
            cancelFlushBtn.addEventListener('click', closeFlushModal);
            flushModal.addEventListener('click', function (e) {
                if (e.target === flushModal) closeFlushModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && flushModal.classList.contains('is-open')) {
                    closeFlushModal();
                }
            });
            confirmFlushBtn.addEventListener('click', async function () {
                confirmFlushBtn.disabled = true;
                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const res = await fetch('/monitoring/logs', {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    closeFlushModal();
                    currentPage = 1;
                    await refreshAll();
                    showNotice('Seluruh log monitoring berhasil dibersihkan.');
                } catch (err) {
                    closeFlushModal();
                    showError('Gagal membersihkan log: ' + (err && err.message ? err.message : 'akses ditolak'));
                } finally {
                    confirmFlushBtn.disabled = false;
                }
            });
        }

        window.addEventListener('load', function () {
            ensureChart();
            refreshAll();
            startPolling();
        });
    })();
</script>
@endpush
