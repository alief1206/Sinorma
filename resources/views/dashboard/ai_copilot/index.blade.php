@extends('dashboard.template')
@section('title', 'Analisis Kebijakan')

@push('styles')
<style>
    /* 1. Header Banner Analisis Kebijakan */
    .copilot-header-banner {
        background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #0f766e 100%);
        border-radius: 16px;
        padding: 22px 26px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(49, 46, 129, 0.3);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .copilot-header-banner::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 250px;
        height: 250px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, rgba(255,255,255,0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    /* Stat Quick Badges */
    .copilot-stat-chip {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 30px;
        padding: 4px 12px;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #f8fafc;
        margin-right: 6px;
        margin-bottom: 6px;
    }

    /* Prompt Chips */
    .prompt-chip {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 6px 13px;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-right: 6px;
        margin-bottom: 8px;
    }
    .prompt-chip:hover {
        background: #4338ca;
        color: #ffffff;
        border-color: #4338ca;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(67, 56, 202, 0.2);
    }

    /* Voice Control Deck */
    .voice-control-deck {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 16px;
        margin-bottom: 16px;
        display: none;
    }
    .voice-wave {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        height: 20px;
    }
    .voice-wave-bar {
        width: 3px;
        height: 8px;
        background: #4f46e5;
        border-radius: 3px;
        animation: soundWave 1.2s ease-in-out infinite alternate;
    }
    .voice-wave-bar:nth-child(2) { animation-delay: 0.2s; height: 16px; }
    .voice-wave-bar:nth-child(3) { animation-delay: 0.4s; height: 12px; }
    .voice-wave-bar:nth-child(4) { animation-delay: 0.1s; height: 18px; }
    .voice-wave-bar:nth-child(5) { animation-delay: 0.3s; height: 10px; }

    @keyframes soundWave {
        0% { transform: scaleY(0.4); }
        100% { transform: scaleY(1.3); }
    }

    /* Scene Timeline Cards */
    .scene-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #cbd5e1;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
    }
    .scene-card:hover {
        background: #faf5ff;
        border-color: #8b5cf6;
        transform: translateX(3px);
    }
    .scene-card.active {
        background: #f5f3ff;
        border-left: 5px solid #6366f1;
        border-color: #c7d2fe;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.15);
    }

    /* Map Container & Floating HUD */
    #copilot-map-container {
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
    }
    #copilot-map {
        height: 720px;
        width: 100%;
        background: #e2e8f0;
        transition: height 0.3s ease;
    }
    .map-floating-hud {
        position: absolute;
        top: 14px;
        left: 58px;
        z-index: 999;
        background: rgba(15, 23, 42, 0.9);
        backdrop-filter: blur(8px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        padding: 9px 14px;
        max-width: 380px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        transition: all 0.3s ease;
    }
    .map-floating-hud h6 {
        margin: 0;
        font-size: 0.85rem;
        font-weight: 700;
        color: #38bdf8;
    }
    .map-floating-hud p {
        margin: 4px 0 0;
        font-size: 0.76rem;
        color: #e2e8f0;
        line-height: 1.4;
    }

    /* Floating Layer Legend */
    .map-layer-legend {
        position: absolute;
        bottom: 18px;
        right: 18px;
        z-index: 999;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.78rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        max-width: 250px;
    }

    /* Ground Truth Warning Box */
    .moral-hazard-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        border-radius: 10px;
        padding: 12px 14px;
        color: #92400e;
        margin-top: 14px;
        font-size: 0.82rem;
    }

    /* =========================================================================
       MODE LAYAR PENUH (FULLSCREEN WORKSPACE & FLOATING NARRATION DRAWER)
       ========================================================================= */
    #copilot-main-workspace.is-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 99999 !important;
        background: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    #copilot-main-workspace.is-fullscreen #map-column {
        position: absolute;
        inset: 0;
        width: 100vw;
        height: 100vh;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100vw !important;
        flex: 0 0 100% !important;
    }
    #copilot-main-workspace.is-fullscreen #copilot-map-container {
        border-radius: 0 !important;
        border: none !important;
        height: 100vh !important;
        box-shadow: none !important;
    }
    #copilot-main-workspace.is-fullscreen #copilot-map {
        height: 100vh !important;
        width: 100vw !important;
    }
    #copilot-main-workspace.is-fullscreen #chat-column {
        position: absolute !important;
        top: 16px !important;
        left: 16px !important;
        bottom: 16px !important;
        width: 440px !important;
        max-width: calc(100vw - 32px) !important;
        z-index: 100000 !important;
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(14px) !important;
        -webkit-backdrop-filter: blur(14px) !important;
        border-radius: 16px !important;
        border: 1px solid rgba(226, 232, 240, 0.9) !important;
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.28) !important;
        overflow-y: auto !important;
        padding: 16px !important;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    #copilot-main-workspace.is-fullscreen #chat-column.drawer-hidden {
        transform: translateX(-470px) !important;
    }
    .btn-drawer-toggle {
        display: none;
    }
    #copilot-main-workspace.is-fullscreen .btn-drawer-toggle {
        display: flex !important;
        position: absolute;
        top: 20px;
        right: -42px;
        width: 42px;
        height: 42px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-left: none;
        border-radius: 0 10px 10px 0;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 4px 4px 12px rgba(0,0,0,0.18);
        color: #4338ca;
        font-size: 15px;
        z-index: 100001;
    }
    .btn-exit-fullscreen-map {
        display: none;
    }
    #copilot-main-workspace.is-fullscreen .btn-exit-fullscreen-map {
        display: inline-flex !important;
        position: absolute;
        top: 16px;
        right: 16px;
        z-index: 100000;
        background: rgba(15, 23, 42, 0.88);
        backdrop-filter: blur(8px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        padding: 8px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }
    #copilot-main-workspace.is-fullscreen .btn-exit-fullscreen-map:hover {
        background: #ef4444;
        color: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-3 px-md-4">
    <!-- Header Banner -->
    <div class="row pt-3" id="copilot-banner-row">
        <div class="col-12">
            <div class="copilot-header-banner">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center mb-2">
                            <span class="badge badge-light text-primary px-3 py-1 font-weight-bold mr-2" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                                <i class="fas fa-brain mr-1"></i> ANALISIS KEBIJAKAN SPASIAL AI
                            </span>
                            <span class="badge badge-info px-2 py-1" style="font-size: 0.72rem;">
                                <i class="fas fa-volume-up mr-1"></i> Voice-Guided SDSS
                            </span>
                        </div>
                        <h3 class="font-weight-bold text-white mb-2" style="font-size: 1.6rem;">
                            Analisis Kebijakan Pertanian &amp; Narasi Spasial
                        </h3>
                        <p class="text-white-50 mb-3" style="font-size: 0.9rem; max-width: 720px; line-height: 1.5;">
                            Perumusan kebijakan alokasi bantuan pertanian tepat sasaran berbasis 9 layer spasial terpadu (Jenis Tanah, Jaringan Irigasi PU, Hidrologi BAGOS, Tutupan Lahan BIG, LTT, OPT, Agroklimat, dan Desil Kemiskinan).
                        </p>
                        <!-- Quick Stats Chips -->
                        <div>
                            <span class="copilot-stat-chip"><i class="fas fa-layer-group text-warning"></i> 15 SPT Tanah</span>
                            <span class="copilot-stat-chip"><i class="fas fa-water text-cyan"></i> 1.751 Irigasi PU</span>
                            <span class="copilot-stat-chip"><i class="fas fa-map-marked-alt text-success"></i> 1.732 Tutupan BIG</span>
                            <span class="copilot-stat-chip"><i class="fas fa-vector-square text-success"></i> {{ number_format($stats['total_lp2b'] ?? $stats['total_lbs'] ?? 33359, 0, ',', '.') }} LP2B 2026</span>
                            <span class="copilot-stat-chip"><i class="fas fa-users text-info"></i> 1.610 Poktan</span>
                            <span class="copilot-stat-chip"><i class="fas fa-id-card text-danger"></i> 1,79 Jt NIK DTSEN</span>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
                        <button type="button" class="btn btn-outline-light btn-sm px-3 py-2 mr-2 font-weight-bold" onclick="toggleMapMaximize()" title="Tampilkan peta layar penuh dengan panel narasi melayang">
                            <i class="fas fa-expand mr-1"></i> Layar Penuh Peta
                        </button>
                        <button type="button" class="btn btn-warning btn-sm px-3 py-2 font-weight-bold" onclick="resetCopilotView()">
                            <i class="fas fa-sync-alt mr-1"></i> Reset Peta
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Workspace: Split Screen & Fullscreen Drawer -->
    <div class="row" id="copilot-main-workspace">
        <!-- Kolom Kiri: Chat Dialog & Audio Narration Deck (5 Kolom saat normal, Floating Drawer saat Fullscreen) -->
        <div class="col-lg-5 col-xl-5 mb-4" id="chat-column">
            <!-- Tombol Sembunyikan/Buka Panel saat Fullscreen -->
            <button type="button" class="btn-drawer-toggle" id="btn-toggle-drawer" onclick="toggleDrawerCollapse()" title="Sembunyikan / Buka Panel Narasi">
                <i class="fas fa-chevron-left" id="drawer-toggle-icon"></i>
            </button>

            <!-- Box Input Pertanyaan -->
            <div class="card card-small mb-3 shadow-sm" style="border-radius: 14px;">
                <div class="card-body p-3">
                    <label class="font-weight-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-question-circle text-primary mr-1"></i> Ajukan Pertanyaan Kebijakan (Multi-Turn AI):
                    </label>
                    <p class="text-muted mb-2" style="font-size: 0.78rem;">
                        Tanyakan alokasi komoditas, komparasi kecamatan, validasi luas lahan LP2B 2026, atau audit poktan DTSEN.
                    </p>

                    <!-- Prompt Chips / Rekomendasi Cepat Multi-Intent -->
                    <div class="mb-2">
                        <span class="prompt-chip" onclick="setPrompt('Wilayah mana yang memungkinkan untuk diberi bantuan benih jagung di bulan desember 2026?')">
                            🌽 Bantuan Jagung Des 2026
                        </span>
                        <span class="prompt-chip" onclick="setPrompt('Bandingkan kesiapan Wongsorejo vs Rogojampi untuk budidaya padi sawah irigasi?')">
                            ⚖️ Komparasi Wongsorejo vs Rogojampi
                        </span>
                        <span class="prompt-chip" onclick="setPrompt('Berapa luas lahan LP2B 2026 di Kecamatan Cluring dan Tegaldlimo dibanding realisasi tanam?')">
                            📐 Validasi Lahan LP2B 2026
                        </span>
                        <span class="prompt-chip" onclick="setPrompt('Kelompok tani mana di wilayah lahan tegalan Wongsorejo yang belum pernah menerima bantuan dan terverifikasi DTSEN?')">
                            🚜 Evaluasi Poktan &amp; Audit DTSEN
                        </span>
                    </div>

                    <div class="position-relative mb-2">
                        <textarea id="copilot-question-input" rows="3" class="form-control" style="border-radius: 10px; font-size: 0.88rem; padding-right: 48px;" placeholder="Ketik pertanyaan atau klik salah satu rekomendasi di atas..."></textarea>
                        <!-- Tombol Mic Suara (Speech Recognition) -->
                        <button type="button" id="btn-mic-input" class="btn btn-light position-absolute text-muted" style="right: 8px; bottom: 8px; border-radius: 50%; width: 34px; height: 34px; padding: 0;" title="Bicara via Mikrofon">
                            <i class="fas fa-microphone"></i>
                        </button>
                    </div>

                    <!-- Action Bar: Tombol Speaker Suara + Tombol Analisis -->
                    <div class="d-flex align-items-center justify-content-between pt-1">
                        <!-- Tombol Speaker Toggle Hidup/Mati -->
                        <button type="button" id="btn-toggle-voice-auto" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none" style="border-radius: 20px; font-size: 0.8rem; transition: all 0.2s ease;" onclick="toggleAutoVoice()" title="Klik untuk mengaktifkan/mematikan suara narasi otomatis">
                            <i class="fas fa-volume-up mr-1 text-primary" id="voice-auto-icon"></i>
                            <span id="voice-auto-label">Suara: Aktif</span>
                        </button>

                        <button type="button" id="btn-submit-question" class="btn btn-primary px-4 py-2 font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 0.85rem;" onclick="askCopilot()">
                            <i class="fas fa-paper-plane mr-1"></i> Analisis Kebijakan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Voice Control Deck (Muncul saat Narasi Aktif) -->
            <div id="voice-deck" class="voice-control-deck">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="voice-wave mr-2">
                            <div class="voice-wave-bar"></div>
                            <div class="voice-wave-bar"></div>
                            <div class="voice-wave-bar"></div>
                            <div class="voice-wave-bar"></div>
                            <div class="voice-wave-bar"></div>
                        </div>
                        <div>
                            <span class="font-weight-bold text-dark" style="font-size: 0.85rem;" id="voice-status-text">Narasi Suara AI Aktif</span>
                            <div class="text-muted" style="font-size: 0.75rem;" id="voice-current-scene">Babak 1: Analisis Tanah &amp; Drainase</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <button type="button" class="btn btn-outline-primary btn-sm mr-1" id="btn-voice-toggle" onclick="toggleVoicePlayback()" title="Play/Pause">
                            <i class="fas fa-pause" id="voice-play-icon"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="stopVoicePlayback()" title="Berhenti">
                            <i class="fas fa-stop"></i>
                        </button>
                    </div>
                </div>
                <div class="progress" style="height: 4px; border-radius: 2px;">
                    <div id="voice-progress-bar" class="progress-bar bg-primary" role="progressbar" style="width: 0%"></div>
                </div>
            </div>

            <!-- Loading State -->
            <div id="copilot-loading" class="text-center py-5 d-none">
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status"></div>
                <h6 class="font-weight-bold text-dark mt-3 mb-1">Menganalisis 9 Layer Spasial &amp; Formulasi Kebijakan...</h6>
                <p class="text-muted" style="font-size: 0.82rem;">Memadukan SPT Tanah, Jaringan Irigasi, Tutupan Ladang, LTT, dan Desil Kemiskinan via Gemini AI</p>
            </div>

            <!-- Hasil Analisis & Scene Timeline -->
            <div id="copilot-result-container" class="d-none">
                <!-- Title & Meta -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px; border-left: 4px solid #4f46e5;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="font-weight-bold text-dark mb-0" id="res-title" style="font-size: 1.05rem;">-</h5>
                            <span class="badge badge-soft-info" id="res-engine-badge">Gemini 3.8 Flash</span>
                        </div>
                        <p class="text-muted mb-0" id="res-period" style="font-size: 0.8rem;"></p>
                    </div>
                </div>

                <!-- Resume Telaah Eksekutif Kebijakan -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px; border-left: 4px solid #0f766e;">
                    <div class="card-header border-bottom py-2 px-3 d-flex align-items-center justify-content-between bg-white" style="cursor: pointer;" onclick="$('#executive-summary-content').slideToggle(200);">
                        <h6 class="m-0 font-weight-bold text-dark" style="font-size: 0.85rem;">
                            <i class="fas fa-file-alt mr-1" style="color: #0f766e;"></i> Resume Telaah Eksekutif:
                        </h6>
                        <span class="badge badge-light border text-muted" style="font-size: 0.72rem;">Klik untuk Tutup/Buka</span>
                    </div>
                    <div class="card-body p-3" id="executive-summary-content">
                        <div id="executive-summary-text" style="font-size: 0.82rem; line-height: 1.55; color: #334155;"></div>
                    </div>
                </div>

                <!-- Scene Timeline Cards (Interaktif sinkron dengan Peta) -->
                <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.85rem;">
                    <i class="fas fa-film text-indigo mr-1"></i> Alur Narasi Spasial (Klik untuk Sorot Peta):
                </h6>
                <div id="scene-cards-list" class="mb-3">
                    <!-- Dinamis diisi via JavaScript -->
                </div>

                <!-- Ground-Truth & Moral Hazard Warning -->
                <div id="ground-truth-box" class="moral-hazard-warning mb-3">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle fa-lg mr-2 mt-1 text-warning"></i>
                        <div>
                            <h6 class="font-weight-bold text-warning-dark mb-1" style="font-size: 0.85rem;">Peringatan Integritas Data &amp; Verifikasi Fisik:</h6>
                            <div id="ground-truth-text" style="font-size: 0.8rem; line-height: 1.45;"></div>
                        </div>
                    </div>
                </div>

                <!-- Rekomendasi Calon Kelompok Tani (CPCL) Ber-Skor Transparan -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px;">
                    <div class="card-header border-bottom py-2 px-3 d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark" style="font-size: 0.85rem;">
                                <i class="fas fa-users text-success mr-1"></i> Rekomendasi Kelompok Tani (CPCL):
                            </h6>
                            <small class="text-muted" style="font-size: 0.72rem;">Penilaian Multi-Kriteria: Desil 1-3 (30%), Status Belum Dibantu (25%), Tanah &amp; Drainase (15%), Lahan (10%), Bebas Genangan Irigasi (10%), OPT (5%), Iklim (5%)</small>
                        </div>
                        <span class="badge badge-success" id="cpcl-count-badge">0 Poktan</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 320px;">
                            <table class="table table-sm table-striped mb-0" style="font-size: 0.78rem;">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Kelompok Tani</th>
                                        <th>Desa/Kec</th>
                                        <th class="text-center">Skor Kelayakan</th>
                                        <th>Petani / Ha</th>
                                        <th>Desil 1-3</th>
                                        <th>Status &amp; Kriteria</th>
                                    </tr>
                                </thead>
                                <tbody id="cpcl-table-body">
                                    <!-- Dinamis -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Actionable Steps -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px; background: #f0fdf4; border: 1px solid #bbf7d0;">
                    <div class="card-body p-3">
                        <h6 class="font-weight-bold text-success mb-2" style="font-size: 0.85rem;">
                            <i class="fas fa-check-circle mr-1"></i> Langkah Tindak Lanjut Dinas:
                        </h6>
                        <ul id="actionable-steps-list" class="mb-0 pl-3" style="font-size: 0.8rem; color: #166534; line-height: 1.5;">
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Peta Interaktif Leaflet Layar Penuh (7 Kolom saat normal, 12 Kolom saat Fullscreen) -->
        <div class="col-lg-7 col-xl-7 mb-4" id="map-column">
            <div id="copilot-map-container">
                <!-- Floating HUD (Keterangan Scene yang sedang aktif) -->
                <div id="map-hud" class="map-floating-hud">
                    <div class="d-flex align-items-center justify-content-between">
                        <h6 id="hud-title"><i class="fas fa-crosshairs mr-1"></i> Eksplorasi Spasial Banyuwangi</h6>
                        <span class="badge badge-primary px-2 py-0" id="hud-step-badge" style="font-size: 0.7rem;">Siap</span>
                    </div>
                    <p id="hud-desc">Ajukan pertanyaan di panel kiri. Peta akan otomatis terbang (flyTo) dan menyorot layer yang relevan mengikuti narasi suara AI.</p>
                </div>

                <!-- Tombol Keluar Layar Penuh (Hanya muncul saat mode fullscreen) -->
                <button type="button" class="btn btn-exit-fullscreen-map" onclick="toggleMapMaximize()">
                    <i class="fas fa-compress mr-1"></i> Keluar Layar Penuh
                </button>

                <!-- Kontainer Peta Leaflet -->
                <div id="copilot-map"></div>

                <!-- Legenda Layer Dinamis -->
                <div class="map-layer-legend">
                    <div class="font-weight-bold mb-1 text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-layer-group text-primary mr-1"></i> Layer Aktif:
                    </div>
                    <div id="legend-items" class="text-muted" style="line-height: 1.4;">
                        <div><span style="display:inline-block; width:10px; height:10px; background:#E67E22; border-radius:2px; margin-right:4px;"></span> Jenis Tanah (SPT)</div>
                        <div><span style="display:inline-block; width:10px; height:10px; background:#00d2d3; border-radius:2px; margin-right:4px;"></span> Jaringan Irigasi PU</div>
                        <div><span style="display:inline-block; width:10px; height:10px; background:#ffbe0b; border-radius:2px; margin-right:4px;"></span> Tutupan Ladang BIG</div>
                        <div><span style="display:inline-block; width:10px; height:10px; background:#10b981; border-radius:2px; margin-right:4px;"></span> Calon Poktan (CPCL)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    // State Global
    let copilotMap = null;
    let activeGeojsonLayers = [];
    let currentSpeechUtterance = null;
    let isSpeaking = false;
    let currentAiResult = null;
    let currentSceneIndex = 0;
    let voiceTimers = [];
    let voiceAutoEnabled = true;
    let isMapMaximized = false;
    let isDrawerCollapsed = false;
    let currentSessionId = "{{ $sessionId ?? '' }}";

    // Layer Groups & Controls untuk Persistensi Layer
    let layerControl = null;
    let layerGroupTanah = null;
    let layerGroupIrigasi = null;
    let layerGroupTutupan = null;
    let layerGroupLbs = null;
    let layerGroupPoktan = null;

    // Inisialisasi Peta Leaflet saat DOM Ready
    document.addEventListener('DOMContentLoaded', function () {
        initCopilotMap();
        initSpeechRecognition();
    });

    function initCopilotMap() {
        const banyuwangiCenter = [-8.35, 114.28];
        const defaultZoom = 10;

        copilotMap = L.map('copilot-map', {
            center: banyuwangiCenter,
            zoom: defaultZoom,
            zoomControl: true,
            preferCanvas: true, // ⚡ Render ringan via HTML5 Canvas
        });

        // =========================================================================
        // LEAFLET MAP PANES (Z-INDEX STACKING RESMI)
        // =========================================================================
        copilotMap.createPane('sptPane');
        copilotMap.getPane('sptPane').style.zIndex = 350;

        copilotMap.createPane('lbsPane');
        copilotMap.getPane('lbsPane').style.zIndex = 400;

        copilotMap.createPane('bigPane');
        copilotMap.getPane('bigPane').style.zIndex = 420;

        copilotMap.createPane('irigasiPane');
        copilotMap.getPane('irigasiPane').style.zIndex = 450;

        copilotMap.createPane('poktanPane');
        copilotMap.getPane('poktanPane').style.zIndex = 500;

        // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(copilotMap);

        // 2. Base Layer Citra Satelit Esri (Opsional untuk inspeksi fisik lahan)
        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
        });

        // Inisialisasi Layer Groups
        layerGroupTanah = L.geoJSON(null, { pane: 'sptPane' });
        layerGroupIrigasi = L.geoJSON(null, { pane: 'irigasiPane' });
        layerGroupTutupan = L.geoJSON(null, { pane: 'bigPane' });
        layerGroupLbs = L.geoJSON(null, { pane: 'lbsPane' });
        layerGroupPoktan = L.geoJSON(null, { pane: 'poktanPane' });

        // Kontrol Pemilih Basemap & Overlay Layers (Interactive Switcher)
        const baseMaps = {
            "🗺️ Peta Standar (OSM)": osmLayer,
            "🛰️ Citra Satelit (Esri)": satelliteLayer
        };

        const overlayMaps = {
            "🌋 <b>Jenis Tanah (SPT)</b>": layerGroupTanah,
            "💧 <b>Jaringan Irigasi PU</b>": layerGroupIrigasi,
            "🌱 <b>Tutupan Ladang (BIG)</b>": layerGroupTutupan,
            "🌾 <b>Lahan LP2B 2026</b>": layerGroupLbs,
            "📍 <b>Calon Poktan (CPCL)</b>": layerGroupPoktan,
        };

        layerControl = L.control.layers(baseMaps, overlayMaps, { position: 'topright', collapsed: true }).addTo(copilotMap);

        copilotMap.on('overlayadd overlayremove', updateDynamicLegend);
    }

    function updateDynamicLegend() {
        const container = document.getElementById('legend-items');
        if (!container) return;
        let html = '';
        let count = 0;
        if (copilotMap.hasLayer(layerGroupTanah) && layerGroupTanah.getLayers().length > 0) {
            html += `<div><span style="display:inline-block; width:10px; height:10px; background:#E67E22; border-radius:2px; margin-right:4px;"></span> Jenis Tanah (SPT)</div>`;
            count++;
        }
        if (copilotMap.hasLayer(layerGroupIrigasi) && layerGroupIrigasi.getLayers().length > 0) {
            html += `<div><span style="display:inline-block; width:10px; height:10px; background:#00d2d3; border-radius:2px; margin-right:4px;"></span> Jaringan Irigasi PU</div>`;
            count++;
        }
        if (copilotMap.hasLayer(layerGroupTutupan) && layerGroupTutupan.getLayers().length > 0) {
            html += `<div><span style="display:inline-block; width:10px; height:10px; background:#ffbe0b; border-radius:2px; margin-right:4px;"></span> Tutupan Ladang BIG</div>`;
            count++;
        }
        if (copilotMap.hasLayer(layerGroupLbs) && layerGroupLbs.getLayers().length > 0) {
            html += `<div><span style="display:inline-block; width:10px; height:10px; background:#16a34a; border-radius:2px; margin-right:4px;"></span> Lahan LP2B 2026</div>`;
            count++;
        }
        if (copilotMap.hasLayer(layerGroupPoktan) && layerGroupPoktan.getLayers().length > 0) {
            html += `<div><span style="display:inline-block; width:10px; height:10px; background:#10b981; border-radius:2px; margin-right:4px;"></span> Calon Poktan (CPCL)</div>`;
            count++;
        }
        if (count === 0) {
            html = `<div class="text-muted" style="font-size:0.75rem;"><i>(Belum ada layer aktif)</i></div>`;
        }
        container.innerHTML = html;
    }

    function resetCopilotView() {
        clearActiveLayers();
        copilotMap.flyTo([-8.35, 114.28], 10, { duration: 1.5 });
        updateHud('Eksplorasi Spasial Banyuwangi', 'Peta telah di-reset ke tampilan umum seluruh wilayah Kabupaten Banyuwangi.', 'Ready');
    }

    function setPrompt(text) {
        document.getElementById('copilot-question-input').value = text;
        askCopilot();
    }

    // =========================================================================
    // FITUR TOGGLE SUARA SPEAKER (ON/OFF)
    // =========================================================================
    function toggleAutoVoice() {
        voiceAutoEnabled = !voiceAutoEnabled;
        const btn = document.getElementById('btn-toggle-voice-auto');
        const icon = document.getElementById('voice-auto-icon');
        const label = document.getElementById('voice-auto-label');

        if (voiceAutoEnabled) {
            btn.className = 'btn btn-sm btn-outline-primary d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none';
            icon.className = 'fas fa-volume-up mr-1 text-primary';
            label.textContent = 'Suara: Aktif';
        } else {
            stopVoicePlayback();
            btn.className = 'btn btn-sm btn-light border text-muted d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none';
            icon.className = 'fas fa-volume-mute mr-1 text-secondary';
            label.textContent = 'Suara: Hening';
        }
    }

    // =========================================================================
    // FITUR MAXIMIZE / FULLSCREEN MAP DENGAN FLOATING DRAWER NARASI
    // =========================================================================
    function toggleMapMaximize() {
        isMapMaximized = !isMapMaximized;
        const workspace = document.getElementById('copilot-main-workspace');

        if (isMapMaximized) {
            workspace.classList.add('is-fullscreen');
        } else {
            workspace.classList.remove('is-fullscreen');
            document.getElementById('chat-column').classList.remove('drawer-hidden');
            isDrawerCollapsed = false;
        }

        setTimeout(() => {
            if (copilotMap) {
                copilotMap.invalidateSize();
            }
        }, 200);
    }

    function toggleDrawerCollapse() {
        isDrawerCollapsed = !isDrawerCollapsed;
        const chatCol = document.getElementById('chat-column');
        const icon = document.getElementById('drawer-toggle-icon');

        if (isDrawerCollapsed) {
            chatCol.classList.add('drawer-hidden');
            icon.className = 'fas fa-chevron-right';
        } else {
            chatCol.classList.remove('drawer-hidden');
            icon.className = 'fas fa-chevron-left';
        }
    }

    // Tutup fullscreen dengan tombol Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isMapMaximized) {
            toggleMapMaximize();
        }
    });

    // =========================================================================
    // API CALL KE BACKEND AI COPILOT
    // =========================================================================
    async function askCopilot() {
        const input = document.getElementById('copilot-question-input');
        const question = input.value.trim();

        if (!question) {
            alert('Silakan tulis atau pilih pertanyaan terlebih dahulu.');
            return;
        }

        stopVoicePlayback();
        document.getElementById('copilot-loading').classList.remove('d-none');
        document.getElementById('copilot-result-container').classList.add('d-none');
        document.getElementById('voice-deck').style.display = 'none';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const response = await fetch("{{ route('dashboard.ai-copilot.ask') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    question: question,
                    session_id: currentSessionId
                })
            });

            if (!response.ok) {
                let errText = 'Terjadi kesalahan server (HTTP ' + response.status + ')';
                try {
                    const errJson = await response.json();
                    if (errJson && errJson.message) errText = errJson.message;
                } catch(e) {
                    if (response.status === 504) {
                        errText = 'Server Timeout (504): Proses analisis data/AI memakan waktu melebihi batas waktu server. Silakan coba kembali atau gunakan mode fallback.';
                    } else if (response.status === 419) {
                        errText = 'Sesi telah kedaluwarsa (419). Silakan muat ulang halaman (refresh browser) lalu coba lagi.';
                    } else if (response.status === 401) {
                        errText = 'Sesi login telah berakhir (401). Silakan login kembali.';
                    }
                }
                throw new Error(errText);
            }

            const json = await response.json();
            document.getElementById('copilot-loading').classList.add('d-none');

            if (json.success && json.data) {
                if (json.data.session_id) {
                    currentSessionId = json.data.session_id;
                }
                renderCopilotResult(json.data);
            } else {
                alert('Gagal mendapatkan respon AI: ' + (json.message || 'Terjadi kesalahan sistem.'));
            }
        } catch (err) {
            document.getElementById('copilot-loading').classList.add('d-none');
            console.error('Fetch error:', err);
            alert('Koneksi server gagal: ' + err.message);
        }
    }

    // Helper Markdown Renderer Sederhana
    function formatMarkdown(text) {
        if (!text) return '';
        return text
            .replace(/### (.*?)(?:\n|$)/g, '<h6 class="font-weight-bold text-dark mt-2 mb-1" style="font-size:0.86rem;">$1</h6>')
            .replace(/## (.*?)(?:\n|$)/g, '<h5 class="font-weight-bold text-dark mt-2 mb-1" style="font-size:0.92rem;">$1</h5>')
            .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>')
            .replace(/\*(.*?)\*/g, '<i>$1</i>')
            .replace(/\n\n/g, '<br><br>')
            .replace(/\n/g, '<br>');
    }

    // =========================================================================
    // RENDER HASIL & TIMELINE SCENE
    // =========================================================================
    function renderCopilotResult(data) {
        currentAiResult = data;
        document.getElementById('copilot-result-container').classList.remove('d-none');

        // Meta Info
        document.getElementById('res-title').textContent = data.title || 'Rekomendasi Kebijakan Spasial';
        document.getElementById('res-period').innerHTML = `<strong>Komoditas:</strong> ${data.commodity || 'Jagung'} | <strong>Target:</strong> ${data.target_period || 'Desember 2026'}`;
        document.getElementById('res-engine-badge').textContent = (data.source === 'gemini') ? 'Gemini 3.8 Flash Engine' : 'Local Policy Engine';

        // Resume Telaah Eksekutif
        const execSummaryEl = document.getElementById('executive-summary-text');
        if (execSummaryEl) {
            execSummaryEl.innerHTML = formatMarkdown(data.executive_summary || 'Resume telaah sedang diproses...');
        }

        // Ground Truth Warning
        document.getElementById('ground-truth-text').innerHTML = (data.ground_truth_warning || '').replace(/\n/g, '<br>');

        // Render Timeline Scene Cards
        const sceneList = document.getElementById('scene-cards-list');
        sceneList.innerHTML = '';

        if (Array.isArray(data.scenes)) {
            data.scenes.forEach((sc, idx) => {
                const card = document.createElement('div');
                card.className = `scene-card ${idx === 0 ? 'active' : ''}`;
                card.id = `scene-card-${idx}`;
                card.onclick = () => activateScene(idx, true);

                card.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="font-weight-bold text-dark" style="font-size:0.83rem;">
                            <span class="badge badge-primary mr-1">${idx + 1}</span> ${sc.title || 'Babak ' + (idx + 1)}
                        </span>
                        <span class="badge badge-light border text-muted" style="font-size:0.7rem;">
                            <i class="fas fa-layer-group text-primary mr-1"></i> ${sc.action?.layer_label || 'Layer Spasial'}
                        </span>
                    </div>
                    <p class="text-muted mb-0" style="font-size:0.78rem; line-height:1.4;">
                        ${sc.action?.key_insight || sc.narration_fragment || ''}
                    </p>
                `;
                sceneList.appendChild(card);
            });
        }

        // Render CPCL Table Ber-Skor Transparan
        const tbody = document.getElementById('cpcl-table-body');
        tbody.innerHTML = '';
        const poktanList = data.recommended_poktan || [];
        document.getElementById('cpcl-count-badge').textContent = `${poktanList.length} Poktan`;

        poktanList.forEach(p => {
            const tr = document.createElement('tr');
            const score = p.skor_kelayakan || 85;
            const scoreColor = score >= 85 ? 'success' : (score >= 75 ? 'info' : 'warning');
            const gradeText = p.grade || (score >= 85 ? 'Prioritas 1 (Sangat Layak)' : 'Prioritas 2 (Layak)');

            let criteriaHtml = '';
            if (p.breakdown_skor && typeof p.breakdown_skor === 'object') {
                const b = p.breakdown_skor;
                const items = [];
                if (b.kemiskinan) items.push(`<span class="badge badge-light border text-secondary" style="font-size:0.67rem;">Kemiskinan: ${b.kemiskinan}</span>`);
                if (b.tanah) items.push(`<span class="badge badge-light border text-secondary" style="font-size:0.67rem;">Tanah: ${b.tanah}</span>`);
                if (b.drainase_irigasi) items.push(`<span class="badge badge-light border text-secondary" style="font-size:0.67rem;">Irigasi: ${b.drainase_irigasi}</span>`);
                criteriaHtml = `<div class="mt-1 d-flex flex-wrap" style="gap: 3px;">${items.join('')}</div>`;
            }

            let dtsenAuditHtml = p.dtsen_audit_status
                ? `<div class="mt-1"><span class="badge badge-soft-info" style="font-size:0.67rem;"><i class="fas fa-shield-alt text-info mr-1"></i>${p.dtsen_audit_status}</span></div>`
                : '';

            tr.innerHTML = `
                <td>
                    <div class="font-weight-bold text-dark">${p.nama_poktan}</div>
                    <small class="text-muted"><i class="fas fa-users-cog mr-1"></i>${p.gapoktan || '-'}</small>
                </td>
                <td>${p.desa}, <b>${p.kecamatan}</b></td>
                <td class="text-center">
                    <span class="badge badge-${scoreColor} px-2 py-1 font-weight-bold" style="font-size:0.83rem;">${score} / 100</span>
                    <div class="font-weight-bold text-${scoreColor} mt-1" style="font-size:0.68rem;">${gradeText}</div>
                </td>
                <td>${p.total_petani} org<br><span class="text-muted">${p.luas_lahan_ha} Ha</span></td>
                <td>
                    <span class="badge badge-soft-warning font-weight-bold">${p.pct_desil_miskin}% Miskin</span>
                    <div class="text-muted" style="font-size:0.7rem;">${p.petani_miskin || 0} org Desil 1-3</div>
                </td>
                <td>
                    <span class="badge badge-soft-success font-weight-bold">${p.status_bantuan}</span>
                    ${dtsenAuditHtml}
                    ${criteriaHtml}
                </td>
            `;
            tbody.appendChild(tr);
        });

        // Render Actionable Steps
        const stepsUl = document.getElementById('actionable-steps-list');
        stepsUl.innerHTML = '';
        (data.actionable_steps || []).forEach(st => {
            const li = document.createElement('li');
            li.textContent = st;
            stepsUl.appendChild(li);
        });

        // Jalankan Babak Pertama di Peta
        if (data.scenes && data.scenes.length > 0) {
            activateScene(0, false);
        }

        // Jalankan Narasi Suara jika tombol suara aktif
        if (voiceAutoEnabled && data.voice_script) {
            startVoiceNarration(data.voice_script, data.scenes);
        }
    }

    // =========================================================================
    // AKSI PETA SINKRONISASI LAYER & HUD
    // =========================================================================
    function activateScene(sceneIdx, userClicked = false) {
        if (!currentAiResult || !currentAiResult.scenes || !currentAiResult.scenes[sceneIdx]) return;

        currentSceneIndex = sceneIdx;
        const scene = currentAiResult.scenes[sceneIdx];
        const action = scene.action || {};

        // Highlight card aktif
        document.querySelectorAll('.scene-card').forEach((c, i) => {
            c.classList.toggle('active', i === sceneIdx);
        });

        // Update Floating HUD
        updateHud(scene.title, action.key_insight || scene.narration_fragment, `Langkah ${sceneIdx + 1} dari ${currentAiResult.scenes.length}`);

        // Update Status di Voice Deck
        const voiceSceneEl = document.getElementById('voice-current-scene');
        if (voiceSceneEl) {
            voiceSceneEl.textContent = `Langkah ${sceneIdx + 1}: ${scene.title}`;
        }

        // Eksekusi Peta
        if (action.fly_to) {
            copilotMap.flyTo([action.fly_to.lat, action.fly_to.lng], action.fly_to.zoom || 12, {
                duration: 1.8,
                easeLinearity: 0.25
            });
        }

        // Hanya bersihkan total saat memulai babak pertama (Scene 0) agar layer terakumulasi secara cerdas (Multi-Layer Stacking)
        if (sceneIdx === 0) {
            clearActiveLayers();
        }

        if (action.activate_layers) {
            action.activate_layers.forEach(layerName => {
                if (layerName === 'spasial_jenis_tanah') {
                    const sptParams = action.filter_spt ? `spt=${action.filter_spt.join(',')}` : '';
                    loadLayerGeojson('tanah', sptParams, action.highlight_color || '#E67E22', 0.35);
                } else if (layerName === 'spasial_infrastruktur_irigasi') {
                    const korsdaParam = action.korsda ? `korsda=${action.korsda}` : 'korsda=BANYUWANGI';
                    loadLayerGeojson('irigasi', `${korsdaParam}&kategori=saluran,bangunan_utama`, action.highlight_color || '#00d2d3', 0.85);
                } else if (layerName === 'spasial_tutupan_lahan_big') {
                    const katParam = action.kategori ? `kategori=${action.kategori}` : 'kategori=ladang';
                    loadLayerGeojson('tutupan_big', katParam, action.highlight_color || '#ffbe0b', 0.45);
                } else if (layerName === 'lbs' || layerName === 'lp2b') {
                    let targetKec = action.kecamatan 
                                 || currentAiResult?.intent?.target_district 
                                 || currentAiResult?.intent?.districts?.[0] 
                                 || currentAiResult?.recommended_poktan?.[0]?.kecamatan 
                                 || '';
                    const kecParam = targetKec ? `kecamatan=${encodeURIComponent(targetKec)}` : '';
                    loadLayerGeojson('lp2b', kecParam, action.highlight_color || '#16a34a', 0.40);
                } else if (layerName === 'poktan') {
                    let poktanParams = '';
                    if (currentAiResult && Array.isArray(currentAiResult.recommended_poktan) && currentAiResult.recommended_poktan.length > 0) {
                        const ids = currentAiResult.recommended_poktan.map(p => p.id).filter(Boolean);
                        if (ids.length > 0) {
                            poktanParams = `poktan_ids=${ids.join(',')}`;
                        } else if (currentAiResult.recommended_poktan[0]?.kecamatan) {
                            poktanParams = `kecamatan=${encodeURIComponent(currentAiResult.recommended_poktan[0].kecamatan)}`;
                        }
                    }
                    if (!poktanParams) {
                        const targetKec = action.kecamatan 
                                       || currentAiResult?.intent?.target_district 
                                       || currentAiResult?.intent?.districts?.[0] 
                                       || currentAiResult?.recommended_poktan?.[0]?.kecamatan 
                                       || 'Banyuwangi';
                        poktanParams = `kecamatan=${encodeURIComponent(targetKec)}`;
                    }
                    loadLayerGeojson('poktan', poktanParams, '#10b981', 0.95);
                }
            });
        }
    }

    function updateHud(title, desc, badge) {
        document.getElementById('hud-title').innerHTML = `<i class="fas fa-crosshairs mr-1"></i> ${title}`;
        document.getElementById('hud-desc').textContent = desc || '';
        document.getElementById('hud-step-badge').textContent = badge || '';
    }

    function clearActiveLayers() {
        if (layerGroupTanah) layerGroupTanah.clearLayers();
        if (layerGroupIrigasi) layerGroupIrigasi.clearLayers();
        if (layerGroupTutupan) layerGroupTutupan.clearLayers();
        if (layerGroupLbs) layerGroupLbs.clearLayers();
        if (layerGroupPoktan) layerGroupPoktan.clearLayers();

        activeGeojsonLayers.forEach(l => copilotMap.removeLayer(l));
        activeGeojsonLayers = [];

        updateDynamicLegend();
    }

    async function loadLayerGeojson(layerType, queryParams = '', color = '#4f46e5', fillOpacity = 0.5) {
        try {
            const tokenHeader = (typeof getAuthorization === 'function' ? getAuthorization() : 'Bearer ' + (Cookies.get("sinorma-access-token") || ''));
            const url = `{{ route('dashboard.ai-copilot.layer-data') }}?layer=${layerType}&${queryParams}`;
            const res = await fetch(url, {
                headers: {
                    'Authorization': tokenHeader,
                    'Accept': 'application/json'
                }
            });
            const geojson = await res.json();

            if (geojson && geojson.features && geojson.features.length > 0) {
                // Tentukan target pane & layer group
                let targetGroup = layerGroupTanah;
                let targetPane = 'sptPane';

                if (layerType === 'irigasi') {
                    targetGroup = layerGroupIrigasi;
                    targetPane = 'irigasiPane';
                } else if (layerType === 'tutupan_big') {
                    targetGroup = layerGroupTutupan;
                    targetPane = 'bigPane';
                } else if (layerType === 'lbs' || layerType === 'lp2b') {
                    targetGroup = layerGroupLbs;
                    targetPane = 'lbsPane';
                } else if (layerType === 'poktan') {
                    targetGroup = layerGroupPoktan;
                    targetPane = 'poktanPane';
                }

                targetGroup.clearLayers();

                const tempLayer = L.geoJSON(geojson, {
                    pane: targetPane,
                    style: function (feat) {
                        return {
                            color: feat.properties?.warna_hex || color,
                            weight: (feat.geometry.type && feat.geometry.type.includes('Line')) ? 3.5 : 1.5,
                            fillColor: feat.properties?.warna_hex || color,
                            fillOpacity: fillOpacity,
                        };
                    },
                    pointToLayer: function (feat, latlng) {
                        return L.circleMarker(latlng, {
                            radius: 7,
                            fillColor: color,
                            color: '#ffffff',
                            weight: 2,
                            opacity: 1,
                            fillOpacity: 0.9,
                            pane: targetPane
                        });
                    },
                    onEachFeature: function (feat, lyr) {
                        const p = feat.properties || {};
                        let popupHtml = `<div style="font-size:12px; min-width:180px;">`;
                        if (p.layer === 'tanah') {
                            popupHtml += `<strong>SPT ${p.spt}: ${p.nama_tanah}</strong><br>
                                          <span class="text-muted">Ordo:</span> ${p.ordo_tanah}<br>
                                          <span class="text-muted">Drainase:</span> <b>${p.drainase}</b><br>
                                          <span class="text-muted">Kesesuaian:</span> ${p.kesesuaian || '-'}`;
                        } else if (p.layer === 'irigasi') {
                            popupHtml += `<strong>${p.nama_objek}</strong><br>
                                          <span class="text-muted">KORSDA:</span> ${p.korsda}<br>
                                          <span class="text-muted">Kategori:</span> ${p.kategori_aset}<br>
                                          <span class="text-muted">D.I:</span> ${p.nama_di || '-'}`;
                        } else if (p.layer === 'tutupan_big') {
                            popupHtml += `<strong>${p.nama}</strong><br>
                                          <span class="text-muted">Kategori:</span> ${p.kategori}<br>
                                          <span class="text-muted">Luas:</span> ${p.luas_ha} Ha`;
                        } else if (p.layer === 'lbs' || p.layer === 'lp2b') {
                            popupHtml += `<strong style="color:#15803d; font-size:13px;">${p.village_name} (${p.district_name})</strong><br>
                                          <span class="text-muted">Status LP2B:</span> <b>${p.status_lp2b || p.lp2b || '-'}</b><br>
                                          <span class="text-muted">Status LBS:</span> <b>${p.status_lbs || p.lbs || '-'}</b><br>
                                          <span class="text-muted">Luas Hamparan:</span> <b>${p.luas_ha || 0} Ha</b><br>
                                          <span class="badge ${p.is_lp2b ? 'badge-success' : 'badge-warning'} mt-1">Lahan LP2B 2026</span>`;
                        } else if (p.layer === 'poktan') {
                            let poktanMatch = null;
                            if (currentAiResult && Array.isArray(currentAiResult.recommended_poktan)) {
                                poktanMatch = currentAiResult.recommended_poktan.find(rp => rp.id == p.id || rp.nama_poktan == p.nama_poktan);
                            }
                            let scoreBadge = '';
                            if (poktanMatch && poktanMatch.skor_kelayakan) {
                                scoreBadge = `<div class="mt-1"><span class="badge badge-success font-weight-bold" style="font-size:0.75rem;">Skor Kelayakan: ${poktanMatch.skor_kelayakan}/100</span> <small class="text-muted">(${poktanMatch.grade || 'Prioritas 1'})</small></div>`;
                            }

                            popupHtml += `<strong style="color:#0f766e; font-size:13px;">${p.nama_poktan}</strong><br>
                                          <span class="text-muted">Gapoktan:</span> <b>${p.gapoktan}</b><br>
                                          <span class="text-muted">Wilayah:</span> ${p.desa}, Kec. ${p.kecamatan}<br>
                                          <span class="text-muted">Koordinat:</span> <code>${p.coordinate}</code><br>
                                          <span class="badge badge-success mt-1">${p.status}</span>
                                          ${scoreBadge}`;
                        }
                        popupHtml += `</div>`;
                        lyr.bindPopup(popupHtml);
                    }
                });

                targetGroup.addLayer(tempLayer);

                if (!copilotMap.hasLayer(targetGroup)) {
                    targetGroup.addTo(copilotMap);
                }

                updateDynamicLegend();

                // Jika layer titik poktan atau polygon lbs, fokuskan kamera ke bounds hanya jika scene tidak memiliki fly_to eksplisit
                const currentSceneAction = currentAiResult?.scenes?.[currentSceneIndex]?.action;
                if (!currentSceneAction?.fly_to && (layerType === 'poktan' || layerType === 'lbs') && targetGroup.getBounds && targetGroup.getBounds().isValid()) {
                    copilotMap.fitBounds(targetGroup.getBounds(), { padding: [40, 40], maxZoom: layerType === 'poktan' ? 14 : 13 });
                }
            }
        } catch (e) {
            console.warn('Gagal memuat GeoJSON layer:', e);
        }
    }

    // =========================================================================
    // MESIN SUARA NARASI INDONESIA (WEB SPEECH API) & TIMELINE SYNC
    // =========================================================================
    function startVoiceNarration(fullScript, scenes = []) {
        if (!('speechSynthesis' in window)) {
            console.warn('Browser tidak mendukung Speech Synthesis.');
            return;
        }

        stopVoicePlayback();

        const deck = document.getElementById('voice-deck');
        deck.style.display = 'block';
        document.getElementById('voice-status-text').textContent = 'Narasi Suara AI Sedang Berjalan...';
        document.getElementById('voice-play-icon').className = 'fas fa-pause';

        currentSpeechUtterance = new SpeechSynthesisUtterance(fullScript);
        currentSpeechUtterance.lang = 'id-ID';
        currentSpeechUtterance.rate = 1.0;
        currentSpeechUtterance.pitch = 1.0;

        // Pilih Voice Bahasa Indonesia terbaik jika tersedia di sistem
        const voices = window.speechSynthesis.getVoices();
        const idVoice = voices.find(v => v.lang.startsWith('id') || v.name.toLowerCase().includes('indonesia'));
        if (idVoice) {
            currentSpeechUtterance.voice = idVoice;
        }

        isSpeaking = true;

        // Perkiraan durasi total narasi (150 kata per menit ~ 2.5 kata per detik)
        const wordCount = fullScript.split(/\s+/).length;
        const estimatedSeconds = Math.max(10, Math.round(wordCount / 2.3));

        // Buat timer terdistribusi untuk berpindah antar babak / scene secara alami
        if (scenes && scenes.length > 1) {
            const stepInterval = (estimatedSeconds / scenes.length) * 1000;
            scenes.forEach((sc, idx) => {
                const timer = setTimeout(() => {
                    if (isSpeaking) {
                        activateScene(idx, false);
                        const progressPct = Math.round(((idx + 1) / scenes.length) * 100);
                        document.getElementById('voice-progress-bar').style.width = `${progressPct}%`;
                    }
                }, idx * stepInterval);
                voiceTimers.push(timer);
            });
        }

        currentSpeechUtterance.onend = function () {
            isSpeaking = false;
            document.getElementById('voice-status-text').textContent = 'Narasi Suara Selesai.';
            document.getElementById('voice-play-icon').className = 'fas fa-play';
            document.getElementById('voice-progress-bar').style.width = '100%';
        };

        currentSpeechUtterance.onerror = function (e) {
            console.warn('Speech error:', e);
            isSpeaking = false;
        };

        window.speechSynthesis.speak(currentSpeechUtterance);
    }

    function toggleVoicePlayback() {
        if (!('speechSynthesis' in window)) return;

        if (window.speechSynthesis.speaking) {
            if (window.speechSynthesis.paused) {
                window.speechSynthesis.resume();
                document.getElementById('voice-play-icon').className = 'fas fa-pause';
                document.getElementById('voice-status-text').textContent = 'Narasi Suara AI Dilanjutkan...';
            } else {
                window.speechSynthesis.pause();
                document.getElementById('voice-play-icon').className = 'fas fa-play';
                document.getElementById('voice-status-text').textContent = 'Narasi Suara Dijeda (Paused)';
            }
        } else if (currentAiResult && currentAiResult.voice_script) {
            startVoiceNarration(currentAiResult.voice_script, currentAiResult.scenes);
        }
    }

    function stopVoicePlayback() {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
        voiceTimers.forEach(t => clearTimeout(t));
        voiceTimers = [];
        isSpeaking = false;
        const deck = document.getElementById('voice-deck');
        if (deck) deck.style.display = 'none';
    }

    // =========================================================================
    // FITUR REKAM SUARA MIKROFON (SPEECH RECOGNITION)
    // =========================================================================
    function initSpeechRecognition() {
        const btnMic = document.getElementById('btn-mic-input');
        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!SpeechRec) {
            btnMic.style.display = 'none';
            return;
        }

        const recognition = new SpeechRec();
        recognition.lang = 'id-ID';
        recognition.interimResults = false;

        btnMic.onclick = function () {
            btnMic.classList.add('text-danger');
            btnMic.innerHTML = '<i class="fas fa-dot-circle fa-beat"></i>';
            recognition.start();
        };

        recognition.onresult = function (event) {
            const transcript = event.results[0][0].transcript;
            document.getElementById('copilot-question-input').value = transcript;
            btnMic.classList.remove('text-danger');
            btnMic.innerHTML = '<i class="fas fa-microphone"></i>';
            askCopilot();
        };

        recognition.onerror = function () {
            btnMic.classList.remove('text-danger');
            btnMic.innerHTML = '<i class="fas fa-microphone"></i>';
        };

        recognition.onend = function () {
            btnMic.classList.remove('text-danger');
            btnMic.innerHTML = '<i class="fas fa-microphone"></i>';
        };
    }
</script>
@endpush
