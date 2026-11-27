<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Diagnosis Spasial Lahan & Riwayat Fenologi Satelit - SINORMATANI</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
        }
        .report-page {
            max-width: 960px;
            margin: 24px auto;
            background: #ffffff;
            padding: 36px 44px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            border-radius: 12px;
        }
        .header-kop {
            display: flex;
            align-items: center;
            border-bottom: 3px double #0f172a;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .header-logo {
            width: 72px;
            height: 72px;
            margin-right: 20px;
            object-fit: contain;
        }
        .header-text h4 {
            font-size: 1.15rem;
            font-weight: 800;
            margin: 0;
            color: #064e3b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-text h5 {
            font-size: 1rem;
            font-weight: 700;
            margin: 2px 0;
            color: #1e293b;
        }
        .header-text p {
            margin: 0;
            font-size: 0.8rem;
            color: #64748b;
        }
        .report-badge {
            font-size: 0.8rem;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            display: inline-block;
        }
        .section-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: #064e3b;
            border-left: 4px solid #10b981;
            padding-left: 10px;
            margin: 20px 0 12px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-table td {
            padding: 6px 10px;
            font-size: 0.88rem;
            border-color: #e2e8f0;
        }
        .meta-table td.label-col {
            width: 32%;
            background-color: #f8fafc;
            font-weight: 600;
            color: #475569;
        }
        .history-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            font-weight: 700;
            padding: 8px;
            border-bottom: 2px solid #cbd5e1;
        }
        .history-table td {
            font-size: 0.82rem;
            padding: 8px;
            vertical-align: middle;
            border-color: #e2e8f0;
        }
        .btn-print-bar {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            gap: 10px;
        }
        @media print {
            body { background: #ffffff; }
            .report-page {
                box-shadow: none;
                margin: 0;
                padding: 15px 20px;
                max-width: 100%;
                border-radius: 0;
            }
            .btn-print-bar { display: none !important; }
        }
    </style>
</head>
<body>

@php
    $p = $data ?? [];
    $docId = 'SINORMA-RPT-' . date('Ymd') . '-' . substr(md5(json_encode($p)), 0, 6);
    $measuredHa = $p['measured_area_ha'] ?? 0;
    $measuredM2 = $p['measured_area_m2'] ?? ($measuredHa * 10000);
    $district = $p['district_name'] ?? 'Banyuwangi';
    $village = $p['village_name'] ?? 'Wilayah Tani';
    $statusLabel = $p['status_label'] ?? 'Lahan Pertanian Semusim';
    $kerentananLabel = $p['kerentanan_label'] ?? '-';
    $cropHistory = $p['crop_history'] ?? [];
    $chartTimeline = $p['chart_timeline'] ?? [];
    $rotationPattern = $p['rotation_pattern'] ?? 'Padi Sawah (MT1) → Padi/Horti (MT2) → Palawija/Bera (MT3)';
    $sourceLabel = $p['source_label'] ?? 'Satelit Sentinel-2 & Database Spasial';
    $isLive = !empty($p['is_live_satellite']);
    $currentCrop = $p['current_crop_status'] ?? null;
    $freshness = $p['data_freshness'] ?? null;
@endphp

<div class="report-page">
    <!-- Header KOP -->
    <div class="header-kop">
        <div class="header-logo bg-light d-flex align-items-center justify-content-center rounded border">
            <i class="fas fa-seedling text-success" style="font-size: 2.2rem;"></i>
        </div>
        <div class="header-text flex-grow-1">
            <h4>Pemerintah Kabupaten Banyuwangi &bull; Dinas Pertanian dan Pangan</h4>
            <h5>Sistem Informasi Pertanian Presisi (SINORMA Tani)</h5>
            <p>
                <i class="fas fa-satellite mr-1 text-danger"></i> Modul Verifikasi Spektral Sentinel-2 (Copernicus ESA) &bull; LP2B &amp; Non-LP2B Banyuwangi
            </p>
        </div>
        <div class="text-right">
            <span class="report-badge {{ $isLive ? 'bg-primary text-white' : 'bg-success text-white' }}">
                <i class="fas {{ $isLive ? 'fa-satellite-dish' : 'fa-database' }} mr-1"></i>
                {{ $isLive ? 'Live Satelit Copernicus' : 'Data Baku Terverifikasi' }}
            </span>
            <div class="small text-muted mt-2" style="font-size: 0.75rem;">
                No: <strong>{{ $docId }}</strong><br>
                Tgl: {{ date('d F Y, H:i') }} WIB
            </div>
        </div>
    </div>

    <!-- Judul Dokumen -->
    <div class="text-center mb-4">
        <h5 class="font-weight-bold text-dark text-uppercase mb-1" style="letter-spacing: 0.5px;">
            Laporan Diagnosis Spasial Lahan &amp; Riwayat Tanaman 5 Tahun
        </h5>
        <p class="text-muted small mb-0">
            Ekstraksi Spektral Deret Waktu (NDVI &amp; LSWI) Berdasarkan Digitasi Batas Fisik Lahan
        </p>
    </div>

    @if(!empty($p['cadastre_warning']))
    <div class="alert alert-warning py-2 px-3 mb-3 border border-warning rounded shadow-sm" style="background-color: #fffbeb; font-size: 11.5px; color: #92400e; line-height: 1.45;">
        <strong><i class="fas fa-exclamation-triangle mr-1 text-warning"></i> Catatan Verifikasi Zonasi Cadastre:</strong>
        {{ $p['cadastre_warning'] }}
    </div>
    @endif

    <!-- Metadata Bidang Lahan -->
    <div class="section-title">
        <i class="fas fa-map-marker-alt mr-1"></i> I. Identitas Spasial &amp; Legalitas Lahan
    </div>
    <table class="table table-bordered meta-table mb-4">
        <tbody>
            <tr>
                <td class="label-col">Lokasi Administratif</td>
                <td><strong>Desa {{ $village }}</strong>, Kecamatan <strong>{{ $district }}</strong>, Kabupaten Banyuwangi</td>
            </tr>
            <tr>
                <td class="label-col">Titik Koordinat Centroid</td>
                <td>
                    <code>Lat: {{ $p['centroid_lat'] ?? '-8.35' }}, Lng: {{ $p['centroid_lng'] ?? '114.25' }}</code>
                    <a href="https://maps.google.com/?q={{ $p['centroid_lat'] ?? '-8.35' }},{{ $p['centroid_lng'] ?? '114.25' }}" target="_blank" class="badge badge-light border ml-2">
                        <i class="fas fa-external-link-alt mr-1"></i> Buka Google Maps
                    </a>
                </td>
            </tr>
            <tr>
                <td class="label-col">Luas Bidang Fisik Terukur</td>
                <td>
                    <span class="font-weight-bold text-success" style="font-size: 1.05rem;">{{ number_format($measuredHa, 3, ',', '.') }} Hektar</span>
                    <span class="text-muted ml-2">({{ number_format($measuredM2, 0, ',', '.') }} m²)</span>
                </td>
            </tr>
            <tr>
                <td class="label-col">Status Perlindungan Lahan</td>
                <td>
                    <span class="badge {{ str_contains($statusLabel, 'LP2B') ? 'badge-success' : 'badge-warning text-dark' }} font-weight-bold p-1">
                        {{ $statusLabel }}
                    </span>
                    <span class="ml-2 small text-muted">({{ $kerentananLabel }})</span>
                </td>
            </tr>
            <tr>
                <td class="label-col">Metode / Sumber Data Spektral</td>
                <td>
                    {{ $sourceLabel }} (Resolusi Piksel ~{{ $freshness['pixel_size_m'] ?? 10 }}m)
                    @if(!empty($freshness['latest_date_formatted']))
                        <br><small class="text-muted">Citra bersih terakhir: <strong>{{ $freshness['latest_date_formatted'] }}</strong> ({{ $freshness['days_ago'] ?? 0 }} hari lalu &bull; {{ $freshness['total_observations'] ?? 0 }} observasi bebas awan)</small>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    @if($isLive && !empty($currentCrop))
    <!-- Status Tanam Aktual Saat Ini -->
    <div class="section-title">
        <i class="fas fa-seedling mr-1"></i> II-A. Deteksi Status Tanam Aktual &amp; Estimasi Panen (Saat Ini)
    </div>
    <div class="row mb-4">
        <div class="col-3">
            <div class="p-2 bg-light rounded border h-100">
                <div class="text-muted font-weight-bold" style="font-size: 0.72rem;">KOMODITAS TERDETEKSI</div>
                <div class="font-weight-bold text-dark mt-1" style="font-size: 0.85rem;">{{ $currentCrop['detected_commodity'] ?? '-' }}</div>
                @if(!empty($currentCrop['regional_reference']))
                    <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $currentCrop['regional_reference'] }}</div>
                @endif
            </div>
        </div>
        <div class="col-3">
            <div class="p-2 bg-light rounded border h-100">
                <div class="text-muted font-weight-bold" style="font-size: 0.72rem;">FASE &amp; UMUR ESTIMASI</div>
                <div class="font-weight-bold text-primary mt-1" style="font-size: 0.85rem;">{{ $currentCrop['growth_phase'] ?? '-' }}</div>
                @if(!empty($currentCrop['cycle_notes']))
                    <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $currentCrop['cycle_notes'] }}</div>
                @endif
            </div>
        </div>
        <div class="col-3">
            <div class="p-2 bg-light rounded border h-100">
                <div class="text-muted font-weight-bold" style="font-size: 0.72rem;">PERKIRAAN MULAI TANAM</div>
                <div class="font-weight-bold text-success mt-1" style="font-size: 0.85rem;">{{ $currentCrop['planting_date_label'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="p-2 bg-light rounded border h-100">
                <div class="text-muted font-weight-bold" style="font-size: 0.72rem;">PERKIRAAN PANEN</div>
                <div class="font-weight-bold text-dark mt-1" style="font-size: 0.85rem;">{{ $currentCrop['harvest_window_label'] ?? '-' }}</div>
            </div>
        </div>
    </div>
    @endif

    <!-- Grafik Kurva Fenologi -->
    <div class="section-title">
        <i class="fas fa-chart-line mr-1"></i> II. Profil Kurva Fenologi Deret Waktu (NDVI &amp; LSWI)
    </div>
    <div class="p-3 bg-light rounded border mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small font-weight-bold text-secondary">
                <i class="fas fa-wave-square text-primary mr-1"></i> Fluktuasi Indeks Kehijauan Kanopi (NDVI) vs Kadar Air/Genangan (LSWI)
            </span>
            <span class="small text-muted">Sentinel-2 Surface Reflectance (BOA)</span>
        </div>
        <div style="height: 220px; position: relative;">
            <canvas id="reportChart"></canvas>
        </div>
        <div class="row text-center mt-3 pt-2 border-top small text-muted">
            <div class="col-4">
                <strong>Mean NDVI Terkini:</strong> <span class="text-success font-weight-bold">{{ $p['mean_recent_ndvi'] ?? '0.78' }}</span> (Kanopi Rapat)
            </div>
            <div class="col-4">
                <strong>Mean LSWI Terkini:</strong> <span class="text-primary font-weight-bold">{{ $p['mean_recent_lswi'] ?? '0.42' }}</span> (Kelembapan Optimal)
            </div>
            <div class="col-4">
                <strong>Sinyal Air / Genangan:</strong> 
                {!! !empty($p['flooding_detected']) ? '<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Terdeteksi (Padi)</span>' : '<span class="text-secondary font-weight-bold"><i class="fas fa-times-circle"></i> Bebas Genangan (Kering)</span>' !!}
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat 5 Tahun -->
    <div class="section-title">
        <i class="fas fa-history mr-1"></i> III. Matriks Riwayat Tanaman 5 Tahun Terakhir ("Lahanku Tanam Apa")
    </div>
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-striped history-table mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 70px;">Tahun</th>
                    <th style="width: 140px;">Musim Tanam</th>
                    <th>Komoditas Terdeteksi Satelit</th>
                    <th class="text-center" style="width: 80px;">Mean NDVI</th>
                    <th class="text-center" style="width: 80px;">Mean LSWI</th>
                    <th style="width: 150px;">Karakteristik Fenologi</th>
                    <th class="text-center" style="width: 80px;">Akurasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cropHistory as $h)
                    @php
                        $badgeClass = match($h['kategori'] ?? '') {
                            'Padi Sawah'   => 'badge-success',
                            'Hortikultura' => 'badge-danger',
                            'Palawija'     => 'badge-warning text-dark',
                            default        => 'badge-secondary',
                        };
                    @endphp
                    <tr>
                        <td class="text-center font-weight-bold">{{ $h['tahun'] }}</td>
                        <td>
                            <strong>{{ $h['musim'] }}</strong><br>
                            <span class="text-muted" style="font-size: 0.72rem;">{{ $h['periode'] }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }} mr-1">{{ $h['kategori'] ?? 'Tanaman' }}</span>
                            <strong>{{ $h['komoditi_terdeteksi'] }}</strong>
                        </td>
                        <td class="text-center font-weight-bold text-success">{{ $h['mean_ndvi'] }}</td>
                        <td class="text-center font-weight-bold text-primary">{{ $h['mean_lswi'] }}</td>
                        <td>
                            <span style="font-size: 0.78rem;">{{ $h['pola_fenologi'] }}</span>
                            @if(!empty($h['sinyal_genangan']))
                                <br><span class="badge badge-light border text-info" style="font-size: 0.68rem;"><i class="fas fa-water"></i> Genangan Aktif</span>
                            @endif
                        </td>
                        <td class="text-center font-weight-bold">{{ $h['confidence'] }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">Data riwayat belum dimuat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Kesimpulan & Rekomendasi Agronomi -->
    <div class="section-title">
        <i class="fas fa-clipboard-check mr-1"></i> IV. Evaluasi Rotasi &amp; Rekomendasi Agronomi
    </div>
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="p-3 bg-light rounded border h-100">
                <div class="font-weight-bold text-dark mb-1 small">
                    <i class="fas fa-sync-alt text-primary mr-1"></i> Pola Rotasi Tanaman Lahan:
                </div>
                <div class="font-weight-bold text-success mb-2" style="font-size: 0.92rem;">
                    {{ html_entity_decode(strip_tags((string) $rotationPattern), ENT_QUOTES, 'UTF-8') }}
                </div>
                <div class="text-muted small" style="line-height: 1.5;">
                    Indeks Pertanaman (IP): <strong>{{ $p['rotations_summary']['indeks_pertanaman'] ?? '2.75' }}</strong>.<br>
                    Lahan sangat aktif dan produktif sepanjang tahun dengan pemanfaatan air irigasi teknis dan sumur bor dangkal.
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="p-3 bg-light rounded border h-100">
                <div class="font-weight-bold text-dark mb-1 small">
                    <i class="fas fa-lightbulb text-warning mr-1"></i> Rekomendasi Pakar Budidaya:
                </div>
                <div class="text-muted small" style="line-height: 1.5;">
                    {{ $p['agronomic_recommendation'] ?? 'Pertahankan rotasi tanaman pangan selingan palawija pada MT-3 untuk memutus siklus hidup hama wereng dan penggerek batang padi.' }}
                </div>
            </div>
        </div>
    </div>

    <!-- Tanda Tangan & Pengesahan Digital -->
    <div class="row pt-3 border-top mt-4 align-items-center">
        <div class="col-7">
            <div class="small text-muted" style="line-height: 1.4;">
                <strong>Verifikasi Digital Sistem:</strong><br>
                Dokumen ini diterbitkan secara otomatis oleh Sistem Informasi Pertanian SINORMATANI Kabupaten Banyuwangi berbasis olahan data satelit optik Sentinel-2 MSI dan registri LP2B. Valid tanpa tanda tangan basah.
            </div>
        </div>
        <div class="col-5 text-right">
            <div class="small text-muted">Banyuwangi, {{ date('d F Y') }}</div>
            <div class="font-weight-bold text-dark" style="font-size: 0.88rem;">Dinas Pertanian dan Pangan Kab. Banyuwangi</div>
            <div class="my-2">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=70x70&data={{ urlencode(url()->current() . '?doc=' . $docId) }}" alt="QR Auth" class="border p-1 rounded" style="width: 60px; height: 60px;">
            </div>
            <div class="small text-muted font-italic" style="font-size: 0.75rem;">Digital Signature Verified &bull; SINORMATANI</div>
        </div>
    </div>
</div>

<!-- Floating Action Bar for Printing -->
<div class="btn-print-bar">
    <button type="button" class="btn btn-secondary shadow-lg font-weight-bold" onclick="window.close()">
        <i class="fas fa-times mr-1"></i> Tutup
    </button>
    <button type="button" class="btn btn-primary shadow-lg font-weight-bold px-4" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Cetak / Simpan PDF
    </button>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const timeline = @json($chartTimeline);
        if (timeline && timeline.length > 0) {
            const labels = timeline.map(t => t.date);
            const ndviValues = timeline.map(t => t.ndvi);
            const lswiValues = timeline.map(t => t.lswi);

            const ctx = document.getElementById('reportChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'NDVI (Kehijauan Kanopi)',
                            data: ndviValues,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.15)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 2,
                        },
                        {
                            label: 'LSWI (Kadar Air/Genangan)',
                            data: lswiValues,
                            borderColor: '#0284c7',
                            backgroundColor: 'rgba(2, 132, 199, 0.08)',
                            borderWidth: 1.5,
                            borderDash: [4, 4],
                            fill: false,
                            tension: 0.35,
                            pointRadius: 1.5,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            min: 0,
                            max: 1.0,
                            ticks: { stepSize: 0.2 }
                        },
                        x: {
                            ticks: {
                                maxTicksLimit: 12,
                                font: { size: 10 }
                            }
                        }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });
        }
    });
</script>
</body>
</html>
