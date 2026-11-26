@extends('dashboard.template')

@section('title', 'Tren Harga Pangan & Pupuk 5 Tahun (SISKAPERBAPO)')

@section('content')
<style>
    .price-hero-banner {
        background: linear-gradient(135deg, #064e3b 0%, #047857 52%, #0f766e 100%);
        border-radius: 16px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(6, 78, 59, 0.32);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .price-hero-banner::after {
        content: '';
        position: absolute;
        top: -55px;
        right: -55px;
        width: 240px;
        height: 240px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        pointer-events: none;
    }
    .highlight-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 16px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        height: 100%;
    }
    .highlight-card:hover {
        transform: translateY(-2px);
        border-color: #10b981;
        box-shadow: 0 8px 18px -4px rgba(16, 185, 129, 0.16);
    }
    .highlight-card.active-card {
        border-color: #059669;
        background: #f0fdf4;
    }
    .metric-pill-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
    }
    .delta-up { color: #dc2626; font-weight: 700; }
    .delta-down { color: #059669; font-weight: 700; }
    .delta-flat { color: #64748b; font-weight: 600; }
    .range-btn {
        border-radius: 8px;
        font-weight: 600;
        font-size: 12px;
        padding: 5px 12px;
    }
    .range-btn.active {
        background-color: #059669 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
    }
</style>

<div class="main-content-container container-fluid px-4 pt-3 pb-5">
    <!-- Hero Banner -->
    <div class="price-hero-banner">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center mb-2 flex-wrap" style="gap: 8px;">
                    <span class="badge badge-light text-success font-weight-bold px-2 py-1">
                        <i class="fas fa-chart-line mr-1"></i> SISKAPERBAPO JATIM
                    </span>
                    <span class="badge px-2 py-1" style="background: rgba(255,255,255,0.18); color: #fff;">
                        Kabupaten Banyuwangi (Rata-rata Kab. + 5 Pasar Utama)
                    </span>
                    @if(!empty($meta['min_date']) && !empty($meta['max_date']))
                    <span id="badge-date-range" class="badge px-2 py-1" style="background: rgba(251,191,36,0.22); color: #fef3c7;">
                        <i class="far fa-calendar-alt mr-1"></i> {{ $meta['min_date'] }} s/d {{ $meta['max_date'] }}
                    </span>
                    @endif
                </div>
                <h3 class="mb-1 font-weight-bold text-white">Analisis Tren Harga Komoditas Pangan &amp; Pupuk (5 Tahun)</h3>
                <p class="mb-0" style="color: #d1fae5; font-size: 0.92rem;">
                    Pemantauan deret waktu harian &amp; bulanan komoditas pertanian, hortikultura, bahan pokok, dan pupuk non-subsidi di Banyuwangi
                    (<span id="hero-total-rows">{{ number_format($meta['total_rows'] ?? 0) }}</span> rekaman harga terverifikasi).
                </p>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0 d-flex justify-content-lg-end flex-wrap" style="gap: 8px;">
                <button type="button" id="btn-sync-siskaperbapo" class="btn btn-warning font-weight-bold shadow-sm text-dark">
                    <i class="fas fa-sync-alt mr-1"></i> Tarik Data Baru
                </button>
                <a id="btn-export-csv" href="{{ route('dashboard.commodity-prices.export') }}" class="btn btn-light font-weight-bold shadow-sm">
                    <i class="fas fa-file-csv text-success mr-1"></i> Unduh CSV Terfilter
                </a>
            </div>
        </div>
    </div>

    <!-- Strategic Highlights Strip -->
    <div class="row mb-3" id="highlights-row">
        <div class="col-12">
            <div class="card-modern p-3 text-center text-muted small">
                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat ringkasan harga komoditas strategis...
            </div>
        </div>
    </div>

    <!-- Sektor Switcher (Opsi 1: Fokus Pertanian & Pupuk vs Bapokting/Industri) -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 8px;">
        <div class="btn-group btn-group-sm" role="group" id="sektor-tabs">
            <button type="button" class="btn btn-success font-weight-bold sektor-btn active" data-sektor="pertanian">
                <i class="fas fa-seedling mr-1"></i> Pertanian, Peternakan &amp; Pupuk (27)
            </button>
            <button type="button" class="btn btn-outline-secondary font-weight-bold sektor-btn" data-sektor="bapokting">
                <i class="fas fa-shopping-basket mr-1"></i> Bapokting Olahan, Perikanan &amp; Garam/Industri (19)
            </button>
            <button type="button" class="btn btn-outline-secondary font-weight-bold sektor-btn" data-sektor="">
                <i class="fas fa-layer-group mr-1"></i> Semua Komoditas (46)
            </button>
        </div>
        <small class="text-muted">Pemisahan kelompok agar analisis sektor pertanian &amp; pupuk tidak tercampur produk pabrikan/garam.</small>
    </div>

    <!-- Filter Controls -->
    <div class="card-modern p-3 mb-4">
        <div class="row align-items-end">
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">Kelompok Komoditas</label>
                <select id="filter-group" class="form-control form-control-sm">
                    <option value="">Semua Kelompok di Sektor Ini</option>
                    @foreach($meta['groups'] as $grp)
                        @php $grpSektor = in_array($grp, $meta['sektor_groups']['pertanian'] ?? [], true) ? 'pertanian' : 'bapokting'; @endphp
                        <option value="{{ $grp }}" data-sektor="{{ $grpSektor }}">{{ $grp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">Komoditas Fokus</label>
                <select id="filter-commodity" class="form-control form-control-sm">
                    @foreach($meta['commodities'] as $c)
                        <option value="{{ $c->komoditas }}"
                                data-group="{{ $c->kelompok }}"
                                data-sektor="{{ $c->sektor }}"
                                data-unit="{{ $c->satuan }}"
                                {{ $c->komoditas === 'Beras Medium' ? 'selected' : '' }}>
                            {{ $c->komoditas }} ({{ $c->satuan }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">Area / Pasar</label>
                <select id="filter-market" class="form-control form-control-sm">
                    @foreach($meta['markets'] as $m)
                        <option value="{{ $m->pasar_kode }}" {{ $m->pasar_kode === '0' ? 'selected' : '' }}>
                            {{ $m->pasar_nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">Mode Visualisasi</label>
                <select id="filter-mode" class="form-control form-control-sm">
                    <option value="markets" selected>Bandingkan 5 Pasar + Kab.</option>
                    <option value="single">Pasar Terpilih + Tren Linear</option>
                    <option value="group">Bandingkan 1 Kelompok (mis. Pupuk)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="small font-weight-bold text-muted mb-1">Granularitas</label>
                <select id="filter-granularity" class="form-control form-control-sm">
                    <option value="monthly" selected>Bulanan (Rata-rata)</option>
                    <option value="weekly">Mingguan (Rata-rata)</option>
                    <option value="daily">Harian (Detail)</option>
                    <option value="yearly">Tahunan</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Main Trend Chart + Summary Metrics -->
    <div class="card-modern p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
            <div>
                <h5 class="mb-0 font-weight-bold text-dark" id="chart-title">Tren Harga: Beras Medium</h5>
                <small class="text-muted" id="chart-subtitle">Memuat deret waktu historis...</small>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Rentang Waktu">
                <button type="button" class="btn btn-outline-secondary range-btn" data-range="1w">1 Mgg</button>
                <button type="button" class="btn btn-outline-secondary range-btn" data-range="1m">1 Bln</button>
                <button type="button" class="btn btn-outline-secondary range-btn" data-range="6m">6 Bln</button>
                <button type="button" class="btn btn-outline-secondary range-btn" data-range="1y">1 Thn</button>
                <button type="button" class="btn btn-outline-secondary range-btn" data-range="3y">3 Thn</button>
                <button type="button" class="btn btn-outline-secondary range-btn active" data-range="5y">5 Thn</button>
            </div>
        </div>

        <!-- Metric Strip -->
        <div class="row mb-3" id="series-metrics-row">
            <div class="col-6 col-md-2 mb-2">
                <div class="metric-pill-card">
                    <div class="small text-muted">Harga Terkini</div>
                    <div class="h6 mb-0 font-weight-bold text-dark" id="m-latest">-</div>
                </div>
            </div>
            <div class="col-6 col-md-2 mb-2">
                <div class="metric-pill-card">
                    <div class="small text-muted">Rata-rata Periode</div>
                    <div class="h6 mb-0 font-weight-bold text-dark" id="m-avg">-</div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="metric-pill-card">
                    <div class="small text-muted">Rentang Min – Max</div>
                    <div class="h6 mb-0 font-weight-bold text-dark" id="m-minmax">-</div>
                </div>
            </div>
            <div class="col-6 col-md-2 mb-2">
                <div class="metric-pill-card">
                    <div class="small text-muted">Perubahan Periode</div>
                    <div class="h6 mb-0 font-weight-bold" id="m-growth">-</div>
                </div>
            </div>
            <div class="col-12 col-md-3 mb-2">
                <div class="metric-pill-card">
                    <div class="small text-muted">Cakupan (Bln / Mgg) &amp; Volatilitas</div>
                    <div class="h6 mb-0 font-weight-bold text-dark" id="m-cv">-</div>
                </div>
            </div>
        </div>

        <div style="position: relative; height: 360px;">
            <canvas id="mainTrendChart"></canvas>
        </div>
    </div>

    <!-- Seasonality & Market Disparity -->
    <div class="row mb-4">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <div class="card-modern p-4 h-100">
                <h6 class="font-weight-bold text-dark mb-1">Pola Musiman 5 Tahun (Rata-rata Jan – Des)</h6>
                <small class="text-muted d-block mb-3">Mengidentifikasi bulan panen raya (harga turun) vs bulan puncak harga</small>
                <div style="position: relative; height: 270px;">
                    <canvas id="seasonalityChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-modern p-4 h-100">
                <h6 class="font-weight-bold text-dark mb-1">Disparitas Harga Antar 5 Pasar Banyuwangi</h6>
                <small class="text-muted d-block mb-3" id="market-comp-subtitle">Perbandingan bulan terakhir vs rata-rata 5 tahun</small>
                <div style="position: relative; height: 270px;">
                    <canvas id="marketComparisonChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Full Analytical Summary Table -->
    <div class="card-modern p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0 font-weight-bold text-dark">Ringkasan Statistik &amp; Volatilitas Seluruh Komoditas (5 Tahun)</h5>
                <small class="text-muted">Klik baris komoditas mana saja untuk memuat grafik tren dan pola musimannya di atas.</small>
            </div>
        </div>
        <div class="table-responsive-modern">
            <table id="commodity-summary-table" class="table table-hover table-modern w-100">
                <thead>
                    <tr>
                        <th>Kelompok</th>
                        <th>Komoditas</th>
                        <th>Satuan</th>
                        <th>Cakupan (Bln / Mgg)</th>
                        <th class="text-right">Harga Terkini</th>
                        <th class="text-right">MoM (%)</th>
                        <th class="text-right">YoY (%)</th>
                        <th class="text-right">Rata-rata 5 Thn</th>
                        <th class="text-right">Min 5 Thn</th>
                        <th class="text-right">Max 5 Thn</th>
                        <th class="text-right">Volatilitas (CV%)</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    let mainChart = null;
    let seasonChart = null;
    let marketChart = null;
    let dataTable = null;
    let currentRange = '5y';
    let currentSektor = 'pertanian';

    const allGroupOptions = $('#filter-group option').filter(function() {
        return $(this).val() !== '';
    }).map(function() {
        return {
            value: $(this).val(),
            text: $(this).text(),
            sektor: $(this).data('sektor')
        };
    }).get();

    const allCommodityOptions = $('#filter-commodity option').map(function() {
        return {
            value: $(this).val(),
            text: $(this).text(),
            group: $(this).data('group'),
            sektor: $(this).data('sektor')
        };
    }).get();

    function fmtRp(val) {
        if (val === null || val === undefined || isNaN(val)) return '-';
        return 'Rp ' + Math.round(Number(val)).toLocaleString('id-ID');
    }

    function fmtDelta(val) {
        if (val === null || val === undefined || isNaN(val)) return '<span class="delta-flat">-</span>';
        const num = Number(val);
        const sign = num > 0 ? '+' : '';
        const cls = num > 0.5 ? 'delta-up' : (num < -0.5 ? 'delta-down' : 'delta-flat');
        return `<span class="${cls}">${sign}${num.toFixed(2)}%</span>`;
    }

    function updateExportLink() {
        const gran = $('#filter-granularity').val();
        const params = new URLSearchParams({
            komoditas: $('#filter-mode').val() === 'group' ? '' : $('#filter-commodity').val(),
            sektor: currentSektor,
            kelompok: $('#filter-group').val(),
            pasar_kode: $('#filter-market').val(),
            granularity: (gran === 'daily' || gran === 'weekly') ? gran : 'monthly'
        });
        $('#btn-export-csv').attr('href', `{{ route('dashboard.commodity-prices.export') }}?${params.toString()}`);
    }

    function loadOverview() {
        const pasarKode = $('#filter-market').val();
        $.getJSON(`{{ route('dashboard.commodity-prices.overview') }}`, { pasar_kode: pasarKode }, function(res) {
            if (!res.highlights || res.highlights.length === 0) {
                $('#highlights-row').html('<div class="col-12"><div class="alert alert-warning mb-0">Belum ada data harga tersinkron. Jalankan <code>php artisan sinorma:sync-siskaperbapo --from-cache</code>.</div></div>');
                return;
            }
            const selectedKom = $('#filter-commodity').val();
            let html = '';
            res.highlights.forEach(item => {
                const activeCls = item.komoditas === selectedKom ? 'active-card' : '';
                html += `
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <div class="highlight-card ${activeCls}" data-kom="${item.komoditas}">
                            <div class="small text-muted text-truncate" title="${item.komoditas}">${item.komoditas}</div>
                            <div class="h6 font-weight-bold text-dark mt-1 mb-1">${fmtRp(item.harga_rp)}<span class="small font-weight-normal text-muted">/${item.satuan}</span></div>
                            <div class="d-flex justify-content-between small">
                                <span>YoY: ${fmtDelta(item.yoy_pct)}</span>
                                <span class="text-muted">${item.tanggal.slice(0, 7)}</span>
                            </div>
                        </div>
                    </div>
                `;
            });
            $('#highlights-row').html(html);
        });
    }

    function loadMainTrend() {
        const komoditas = $('#filter-commodity').val();
        const kelompok = $('#filter-group').val();
        const pasarKode = $('#filter-market').val();
        const granularity = $('#filter-granularity').val();
        let compareMode = $('#filter-mode').val();

        if (compareMode === 'group' && !kelompok) {
            // Default to Pupuk Non-Subsidi if "Semua Kelompok" is selected in group mode
            $('#filter-group').val('Pupuk Non-Subsidi');
        }
        const effectiveGroup = $('#filter-group').val();

        updateExportLink();

        $.getJSON(`{{ route('dashboard.commodity-prices.trend') }}`, {
            komoditas: komoditas,
            kelompok: effectiveGroup,
            pasar_kode: pasarKode,
            granularity: granularity,
            range: currentRange,
            compare_mode: compareMode
        }, function(res) {
            if (compareMode === 'group') {
                $('#chart-title').text(`Perbandingan Kelompok: ${effectiveGroup}`);
            } else {
                $('#chart-title').text(`Tren Harga: ${res.komoditas}`);
            }
            const granNames = { monthly: 'Bulanan', weekly: 'Mingguan', daily: 'Harian', yearly: 'Tahunan' };
            $('#chart-subtitle').text(`Periode ${res.start_date} s/d ${res.end_date} • Granularitas: ${granNames[granularity] || granularity}`);

            const m = res.metrics || {};
            $('#m-latest').text(m.latest_rp ? `${fmtRp(m.latest_rp)} / ${m.satuan}` : '-');
            $('#m-avg').text(m.avg_rp ? fmtRp(m.avg_rp) : '-');
            $('#m-minmax').text((m.min_rp && m.max_rp) ? `${fmtRp(m.min_rp)} – ${fmtRp(m.max_rp)}` : '-');
            $('#m-growth').html(fmtDelta(m.growth_pct));
            if (m.cv_pct !== null && m.cv_pct !== undefined) {
                $('#m-cv').text(`${m.months_count || 0} bln · ${m.weeks_count || 0} mgg (CV ${m.cv_pct}%)`);
            } else {
                $('#m-cv').text('-');
            }

            const ctx = document.getElementById('mainTrendChart').getContext('2d');
            if (mainChart) mainChart.destroy();
            mainChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: res.labels,
                    datasets: res.datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    tooltips: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(tooltipItem, data) {
                                const label = data.datasets[tooltipItem.datasetIndex].label || '';
                                return label + ': ' + fmtRp(tooltipItem.yLabel);
                            }
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, fontSize: 11 }
                    },
                    scales: {
                        xAxes: [{
                            gridLines: { display: false },
                            ticks: { maxTicksLimit: 12, fontSize: 10 }
                        }],
                        yAxes: [{
                            ticks: {
                                fontSize: 11,
                                callback: function(v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); }
                            }
                        }]
                    }
                }
            });
        });
    }

    function loadSeasonality() {
        const komoditas = $('#filter-commodity').val();
        const pasarKode = $('#filter-market').val();
        $.getJSON(`{{ route('dashboard.commodity-prices.seasonality') }}`, {
            komoditas: komoditas,
            pasar_kode: pasarKode
        }, function(res) {
            const ctx = document.getElementById('seasonalityChart').getContext('2d');
            if (seasonChart) seasonChart.destroy();
            seasonChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: res.labels,
                    datasets: [
                        {
                            label: 'Rata-rata 5 Thn',
                            data: res.avg,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            borderWidth: 2.5,
                            fill: true
                        },
                        {
                            label: 'Maksimum Historis',
                            data: res.max,
                            borderColor: '#ef4444',
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            fill: false
                        },
                        {
                            label: 'Minimum Historis',
                            data: res.min,
                            borderColor: '#3b82f6',
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { position: 'bottom', labels: { boxWidth: 12, fontSize: 11 } },
                    tooltips: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: (t, d) => `${d.datasets[t.datasetIndex].label}: ${fmtRp(t.yLabel)}`
                        }
                    },
                    scales: {
                        xAxes: [{ gridLines: { display: false } }],
                        yAxes: [{ ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } }]
                    }
                }
            });
        });
    }

    function loadMarketComparison() {
        const komoditas = $('#filter-commodity').val();
        $.getJSON(`{{ route('dashboard.commodity-prices.market-comparison') }}`, { komoditas: komoditas }, function(res) {
            $('#market-comp-subtitle').text(`Periode terkini (${res.latest_month || '-'}) vs rata-rata 5 tahun • ${komoditas}`);
            const labels = (res.markets || []).map(m => m.pasar_nama.replace('Rata-rata Kabupaten Banyuwangi', 'Rata-rata Kab.'));
            const latest = (res.markets || []).map(m => m.latest_month_rp);
            const avg5y = (res.markets || []).map(m => m.avg_5y_rp);

            const ctx = document.getElementById('marketComparisonChart').getContext('2d');
            if (marketChart) marketChart.destroy();
            marketChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: `Bulan Terkini (${res.latest_month || '-'})`,
                            data: latest,
                            backgroundColor: '#059669'
                        },
                        {
                            label: 'Rata-rata 5 Tahun',
                            data: avg5y,
                            backgroundColor: '#94a3b8'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { position: 'bottom', labels: { boxWidth: 12, fontSize: 11 } },
                    tooltips: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: (t, d) => `${d.datasets[t.datasetIndex].label}: ${fmtRp(t.yLabel)}`
                        }
                    },
                    scales: {
                        xAxes: [{ gridLines: { display: false }, ticks: { fontSize: 10 } }],
                        yAxes: [{ ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } }]
                    }
                }
            });
        });
    }

    function loadSummaryTable() {
        const pasarKode = $('#filter-market').val();
        const kelompok = $('#filter-group').val();

        $.getJSON(`{{ route('dashboard.commodity-prices.table') }}`, {
            pasar_kode: pasarKode,
            sektor: currentSektor,
            kelompok: kelompok
        }, function(res) {
            if (dataTable) {
                dataTable.destroy();
                $('#commodity-summary-table tbody').empty();
            }
            const rows = (res.data || []).map(r => {
                const fullCov = (r.months_count || 0) >= 60;
                const covBadge = fullCov
                    ? `<span class="badge badge-success">${r.months_count} bln / ${r.weeks_count} mgg</span>`
                    : `<span class="badge badge-warning text-dark" title="Periode tersedia: ${r.period_span}">${r.months_count} bln / ${r.weeks_count} mgg</span>`;
                return [
                    `<span class="badge badge-light border">${r.kelompok}</span>`,
                    `<a href="javascript:void(0)" class="font-weight-bold text-success pick-commodity" data-kom="${r.komoditas}" data-grp="${r.kelompok}">${r.komoditas}</a>`,
                    r.satuan,
                    covBadge,
                    `<div class="text-right font-weight-bold">${fmtRp(r.latest_rp)}</div>`,
                    `<div class="text-right">${fmtDelta(r.mom_pct)}</div>`,
                    `<div class="text-right">${fmtDelta(r.yoy_pct)}</div>`,
                    `<div class="text-right">${fmtRp(r.avg_5y)}</div>`,
                    `<div class="text-right text-muted">${fmtRp(r.min_5y)}</div>`,
                    `<div class="text-right text-muted">${fmtRp(r.max_5y)}</div>`,
                    `<div class="text-right">${r.cv_pct !== null ? r.cv_pct + '%' : '-'}</div>`
                ];
            });

            dataTable = $('#commodity-summary-table').DataTable({
                data: rows,
                pageLength: 15,
                order: [[0, 'asc'], [1, 'asc']],
                language: {
                    search: 'Cari Komoditas:',
                    lengthMenu: 'Tampilkan _MENU_ baris',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ komoditas'
                }
            });
        });
    }

    function applySektorAndGroupFilters(preserveCommodity) {
        const $grpSel = $('#filter-group');
        const prevGrp = $grpSel.val();
        $grpSel.empty().append('<option value="">Semua Kelompok di Sektor Ini</option>');
        let grpStillValid = false;
        allGroupOptions.forEach(g => {
            if (!currentSektor || g.sektor === currentSektor) {
                const sel = (g.value === prevGrp) ? 'selected' : '';
                if (sel) grpStillValid = true;
                $grpSel.append(`<option value="${g.value}" data-sektor="${g.sektor}" ${sel}>${g.text}</option>`);
            }
        });
        const activeGrp = grpStillValid ? prevGrp : '';

        const $komSel = $('#filter-commodity');
        const prevKom = preserveCommodity ? $komSel.val() : '';
        $komSel.empty();
        let komKept = false;
        allCommodityOptions.forEach(opt => {
            const matchSektor = !currentSektor || opt.sektor === currentSektor;
            const matchGrp = !activeGrp || opt.group === activeGrp;
            if (matchSektor && matchGrp) {
                const sel = (opt.value === prevKom) ? 'selected' : '';
                if (sel) komKept = true;
                $komSel.append(`<option value="${opt.value}" data-group="${opt.group}" data-sektor="${opt.sektor}" ${sel}>${opt.text}</option>`);
            }
        });
        if (!komKept && $komSel.find('option').length > 0) {
            $komSel.find('option:first').prop('selected', true);
        }
    }

    function reloadAll() {
        loadOverview();
        loadMainTrend();
        loadSeasonality();
        loadMarketComparison();
        loadSummaryTable();
    }

    $('.sektor-btn').on('click', function() {
        $('.sektor-btn').removeClass('active btn-success').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('active btn-success');
        currentSektor = $(this).data('sektor');
        $('#filter-group').val('');
        applySektorAndGroupFilters(false);
        reloadAll();
    });

    $('#filter-group').on('change', function() {
        applySektorAndGroupFilters(true);
        reloadAll();
    });

    $('#filter-commodity').on('change', function() {
        loadOverview();
        loadMainTrend();
        loadSeasonality();
        loadMarketComparison();
    });

    $('#filter-market').on('change', reloadAll);
    let autoSwitchedDaily = false;
    $('#filter-mode, #filter-granularity').on('change', function() {
        autoSwitchedDaily = false;
        loadMainTrend();
    });

    $('.range-btn').on('click', function() {
        $('.range-btn').removeClass('active');
        $(this).addClass('active');
        currentRange = $(this).data('range');

        const curGran = $('#filter-granularity').val();
        if ((currentRange === '1w' || currentRange === '1m') && (curGran === 'monthly' || curGran === 'yearly')) {
            $('#filter-granularity').val('daily');
            autoSwitchedDaily = true;
        } else if (currentRange !== '1w' && currentRange !== '1m' && autoSwitchedDaily) {
            $('#filter-granularity').val('monthly');
            autoSwitchedDaily = false;
        }
        loadMainTrend();
    });

    $(document).on('click', '.highlight-card', function() {
        const kom = $(this).data('kom');
        if (currentSektor === 'bapokting') {
            currentSektor = 'pertanian';
            $('.sektor-btn').removeClass('active btn-success').addClass('btn-outline-secondary');
            $('.sektor-btn[data-sektor="pertanian"]').removeClass('btn-outline-secondary').addClass('active btn-success');
        }
        $('#filter-group').val('');
        applySektorAndGroupFilters(false);
        $('#filter-commodity').val(kom);
        reloadAll();
        $('html, body').animate({ scrollTop: $('#chart-title').offset().top - 90 }, 300);
    });

    $(document).on('click', '.pick-commodity', function() {
        const kom = $(this).data('kom');
        if ($('#filter-mode').val() === 'group') {
            $('#filter-mode').val('markets');
        }
        $('#filter-commodity').val(kom).trigger('change');
        $('html, body').animate({ scrollTop: $('#chart-title').offset().top - 90 }, 300);
    });

    $('#btn-sync-siskaperbapo').on('click', function() {
        const $btn = $(this);
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menarik Data...');

        $.ajax({
            url: `{{ route('dashboard.commodity-prices.sync') }}`,
            method: 'POST',
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            timeout: 180000,
            success: function(res) {
                if (res.min_date && res.max_date) {
                    $('#badge-date-range').html(`<i class="far fa-calendar-alt mr-1"></i> ${res.min_date} s/d ${res.max_date}`);
                }
                if (res.total_rows) {
                    $('#hero-total-rows').text(Number(res.total_rows).toLocaleString('id-ID'));
                }
                reloadAll();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sinkronisasi Berhasil',
                        text: res.message || 'Data harga SISKAPERBAPO terbaru berhasil ditarik.',
                        confirmButtonColor: '#059669'
                    });
                }
            },
            error: function(xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menarik data terbaru dari SISKAPERBAPO.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Sinkronisasi Gagal', text: msg });
                } else {
                    alert(msg);
                }
            },
            complete: function() {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    $(document).ready(function() {
        applySektorAndGroupFilters(true);
        reloadAll();
    });
})();
</script>
@endpush
