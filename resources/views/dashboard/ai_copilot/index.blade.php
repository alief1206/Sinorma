@extends('dashboard.template')
@section('title', 'Analisis Kebijakan')

@push('styles')
<style>
    /* 1. Header Banner Analisis Kebijakan: Harmoni Hijau & Emas Pertanian */
    .copilot-header-banner {
        background: linear-gradient(135deg, #064e3b 0%, #0f3d22 45%, #047857 85%, #059669 100%);
        border-radius: 16px;
        padding: 22px 26px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(5, 150, 105, 0.35);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }
    .copilot-header-banner::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 250px;
        height: 250px;
        background: radial-gradient(circle, rgba(245, 158, 11, 0.22) 0%, rgba(255,255,255,0) 70%);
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
        background: #047857;
        color: #ffffff;
        border-color: #047857;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(4, 120, 87, 0.25);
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
        background: #059669;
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
        background: #f0fdf4;
        border-color: #10b981;
        transform: translateX(3px);
    }
    .scene-card.active {
        background: #ecfdf5;
        border-left: 5px solid #047857;
        border-color: #a7f3d0;
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.15);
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
       VERDICT CALLOUT — Temuan Utama (kritis/warning/info)
       ========================================================================= */
    .verdict-callout {
        border-radius: 10px;
        padding: 10px 14px;
        margin-bottom: 12px;
        font-size: 0.83rem;
        font-weight: 600;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        animation: fadeSlideIn 0.4s ease;
    }
    .verdict-callout.verdict-critical {
        background: linear-gradient(135deg, #fff1f2, #fce7f3);
        border-left: 5px solid #e11d48;
        color: #881337;
    }
    .verdict-callout.verdict-warning {
        background: linear-gradient(135deg, #fffbeb, #fef3c7);
        border-left: 5px solid #d97706;
        color: #78350f;
    }
    .verdict-callout.verdict-info {
        background: linear-gradient(135deg, #ecfdf5, #d1fae5);
        border-left: 5px solid #059669;
        color: #064e3b;
    }
    .verdict-callout.verdict-success {
        background: linear-gradient(135deg, #f0fdf4, #dcfce7);
        border-left: 5px solid #16a34a;
        color: #14532d;
    }
    .verdict-callout .verdict-icon { font-size: 1.1rem; margin-top: 1px; flex-shrink: 0; }
    .verdict-callout .verdict-label {
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        opacity: 0.75;
        display: block;
        margin-bottom: 2px;
    }
    .verdict-callout .verdict-text { font-weight: 500; line-height: 1.4; }

    /* Data Source Badges inline */
    .ds-badge {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        font-size: 0.63rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        padding: 1px 5px;
        color: #475569;
        vertical-align: middle;
        margin-left: 3px;
        cursor: help;
    }
    .ds-badge.ds-lp2b    { background:#ecfdf5; border-color:#6ee7b7; color:#065f46; }
    .ds-badge.ds-dtsen   { background:#fff7ed; border-color:#fdba74; color:#7c2d12; }
    .ds-badge.ds-opt     { background:#fdf2f8; border-color:#f0abfc; color:#701a75; }
    .ds-badge.ds-pu      { background:#eff6ff; border-color:#93c5fd; color:#1e3a8a; }
    .ds-badge.ds-ltt     { background:#f0fdf4; border-color:#86efac; color:#14532d; }
    .ds-badge.ds-big     { background:#fefce8; border-color:#fde047; color:#713f12; }

    /* Animated Key-Stat Cards */
    .key-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        text-align: center;
        flex: 1;
        min-width: 0;
        animation: fadeSlideIn 0.5s ease;
    }
    .key-stat-card .ks-value {
        font-size: 1.25rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }
    .key-stat-card .ks-label {
        font-size: 0.65rem;
        color: #64748b;
        margin-top: 3px;
        line-height: 1.2;
    }
    .key-stat-card .ks-source {
        margin-top: 4px;
    }

    @keyframes fadeSlideIn {
        from { opacity: 0; transform: translateY(6px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes countUp {
        from { opacity: 0.4; }
        to   { opacity: 1; }
    }

    /* Story/Data mode toggle */
    .display-mode-toggle {
        display: inline-flex;
        background: #f1f5f9;
        border-radius: 20px;
        padding: 2px;
        gap: 2px;
    }
    .display-mode-toggle button {
        border: none;
        background: transparent;
        border-radius: 18px;
        padding: 3px 10px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        transition: all 0.2s;
    }
    .display-mode-toggle button.active {
        background: white;
        color: #047857;
        box-shadow: 0 1px 4px rgba(0,0,0,0.12);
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
        color: #047857;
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

    /* =========================================================================
       DRAWER SIMULATOR KEBIJAKAN WHAT-IF (FASE 1)
       ========================================================================= */
    #whatif-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 100025;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    #whatif-backdrop.show {
        opacity: 1;
        pointer-events: auto;
    }
    #whatif-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: 550px;
        max-width: 100vw;
        background: #ffffff;
        box-shadow: -10px 0 40px rgba(0, 0, 0, 0.28);
        z-index: 100030;
        transform: translateX(100%);
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
    }
    #whatif-drawer.show {
        transform: translateX(0);
    }
    .whatif-header {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%);
        color: #ffffff;
        padding: 18px 22px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
    }
    .whatif-body {
        padding: 20px 22px;
        overflow-y: auto;
        flex: 1;
    }
    .whatif-nav {
        display: flex;
        gap: 8px;
    }
    .whatif-tab-btn {
        flex: 1;
        text-align: center;
        padding: 10px 6px;
        font-size: 0.78rem;
        font-weight: 700;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .whatif-tab-btn:hover {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .whatif-tab-btn.active {
        background: #047857;
        color: #ffffff;
        border-color: #047857;
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.28);
    }
    .whatif-slider-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 14px;
        transition: border-color 0.2s;
    }
    .whatif-slider-box:hover {
        border-color: #cbd5e1;
    }
    .metric-compare-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .metric-box-baseline {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 0.78rem;
    }
    .metric-box-simulated {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 0.78rem;
    }

    /* Tombol Aksi Utama Emerald SINORMATANI */
    #btn-submit-question {
        background-color: #047857 !important;
        border-color: #047857 !important;
        color: #ffffff !important;
        transition: all 0.2s ease;
    }
    #btn-submit-question:hover {
        background-color: #065f46 !important;
        border-color: #065f46 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(4, 120, 87, 0.35) !important;
    }
    #btn-run-simulation {
        background-color: #047857 !important;
        border-color: #047857 !important;
        color: #ffffff !important;
        transition: all 0.2s ease;
    }
    #btn-run-simulation:hover {
        background-color: #065f46 !important;
        border-color: #065f46 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(4, 120, 87, 0.35) !important;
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
                            <span class="badge badge-light text-success px-3 py-1 font-weight-bold mr-2" style="font-size: 0.75rem; letter-spacing: 0.5px; color: #047857 !important;">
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
                        <button type="button" class="btn btn-warning text-dark btn-sm px-3 py-2 mr-2 font-weight-bold shadow-sm" onclick="openWhatIfDrawer()" title="Buka Simulator Kebijakan What-If Interaktif">
                            <i class="fas fa-sliders-h mr-1 text-dark"></i> Simulator What-If
                        </button>
                        <button type="button" class="btn btn-outline-light btn-sm px-3 py-2 mr-2 font-weight-bold" onclick="toggleMapMaximize()" title="Tampilkan peta layar penuh dengan panel narasi melayang">
                            <i class="fas fa-expand mr-1"></i> Layar Penuh Peta
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm px-3 py-2 font-weight-bold" onclick="resetCopilotView()">
                            <i class="fas fa-sync-alt mr-1"></i> Reset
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
                        <i class="fas fa-question-circle text-success mr-1"></i> Ajukan Pertanyaan Kebijakan (Multi-Turn AI):
                    </label>
                    <p class="text-muted mb-2" style="font-size: 0.78rem;">
                        Tanyakan alokasi komoditas, komparasi kecamatan, validasi luas lahan LP2B 2026, atau audit poktan DTSEN.
                    </p>

                    <!-- Prompt Chips / Rekomendasi Cepat Multi-Intent -->
                    <div class="mb-2">
                        <span class="prompt-chip bg-warning text-dark border-warning font-weight-bold" onclick="openWhatIfDrawer()">
                            🔮 Simulator What-If: Realokasi Alsintan / OPT / Gini
                        </span>
                        <span class="prompt-chip" onclick="setPrompt('apa informasi yang bisa kamu tampilkan terkait pertanian yang berhubungan dengan kesehatan?')">
                            🏥 Pertanian &amp; Kesehatan / Stunting
                        </span>
                        <span class="prompt-chip" onclick="setPrompt('apakah dengan memberikan bantuan di kecamatan yang terkena kekeringan dapat meningkatkan indeks kesejahteraan dibanding saat tidak dibantu?')">
                            💧 Bantuan Kekeringan vs Indeks Kesejahteraan
                        </span>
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

                    <!-- Action Bar: Tombol Speaker Suara + Toggle Deep Reasoning + Tombol Analisis -->
                    <div class="d-flex align-items-center justify-content-between pt-2 mt-1 border-top flex-wrap" style="gap: 8px;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                            <!-- Tombol Speaker Toggle Hidup/Mati -->
                            <button type="button" id="btn-toggle-voice-auto" class="btn btn-sm btn-outline-success d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none" style="border-radius: 20px; font-size: 0.78rem; transition: all 0.2s ease; white-space: nowrap; border-color: #059669; color: #059669;" onclick="toggleAutoVoice()" title="Klik untuk mengaktifkan/mematikan suara narasi otomatis">
                                <i class="fas fa-volume-up mr-1 text-success" id="voice-auto-icon"></i>
                                <span id="voice-auto-label">Suara: Aktif</span>
                            </button>

                            <!-- Modern Switch Toggle Deep Reasoning (Clean Flex Layout, Zero Overlap) -->
                            <label class="d-inline-flex align-items-center mb-0 px-2 py-1 bg-light border" style="border-radius: 20px; cursor: pointer; user-select: none;" title="Aktifkan mode investigasi mendalam 2-tahap (Multi-Turn Tool Calling & Audit Komprehensif)">
                                <input type="checkbox" id="switch-deep-reasoning" onchange="onDeepReasoningToggle(this)" style="display: none;">
                                <span id="deep-toggle-track" style="width: 34px; height: 18px; background-color: #cbd5e1; border-radius: 18px; display: inline-block; position: relative; margin-right: 6px; transition: background 0.25s ease;">
                                    <span id="deep-toggle-knob" style="width: 14px; height: 14px; background-color: #ffffff; border-radius: 50%; display: block; position: absolute; top: 2px; left: 2px; transition: transform 0.25s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.25);"></span>
                                </span>
                                <span class="font-weight-bold text-dark d-flex align-items-center" style="font-size: 0.76rem; white-space: nowrap;">
                                    <i class="fas fa-brain mr-1" style="color: #8b5cf6;"></i>
                                    <span>Deep Reasoning</span>
                                    <span class="badge badge-pill text-white ml-1" style="font-size: 0.62rem; background: linear-gradient(135deg, #6366f1, #8b5cf6);">2-Step AI</span>
                                </span>
                            </label>
                        </div>

                        <button type="button" id="btn-submit-question" class="btn text-white px-3 py-2 font-weight-bold shadow-sm d-inline-flex align-items-center" style="background-color: #047857; border-color: #047857; border-radius: 8px; font-size: 0.84rem; white-space: nowrap;" onclick="askCopilot()">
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
                            <div class="d-flex align-items-center">
                                <span class="font-weight-bold text-dark" style="font-size: 0.85rem;" id="voice-status-text">Narasi Suara AI Aktif</span>
                                <span id="voice-badge" class="badge badge-success ml-2 px-2 py-0" style="font-size: 0.68rem; font-weight: 600; border-radius: 10px;">Suara Halus</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;" id="voice-current-scene">Babak 1: Analisis Tanah &amp; Drainase</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <button type="button" class="btn btn-outline-success btn-sm mr-1" id="btn-voice-toggle" onclick="toggleVoicePlayback()" title="Play/Pause" style="border-color: #059669; color: #059669;">
                            <i class="fas fa-pause" id="voice-play-icon"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="stopVoicePlayback()" title="Berhenti">
                            <i class="fas fa-stop"></i>
                        </button>
                    </div>
                </div>
                <div class="progress" style="height: 4px; border-radius: 2px;">
                    <div id="voice-progress-bar" class="progress-bar bg-success" role="progressbar" style="width: 0%; background-color: #059669 !important;"></div>
                </div>
            </div>

            <!-- Loading State dengan Live Progress Stepper -->
            <div id="copilot-loading" class="py-2 d-none">
                <!-- Tampilan Fast Mode Stepper (Default 1x Direct AI Pipeline) -->
                <div id="loading-fast-mode" class="card card-small shadow-sm p-4" style="border-radius: 14px; border: 1px solid #bae6fd; background: linear-gradient(180deg, #f0f9ff 0%, #ffffff 100%);">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
                        <div class="d-flex align-items-center">
                            <div class="mr-3 text-white d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #0284c7, #0d9488); box-shadow: 0 4px 12px rgba(14,165,233,0.35);">
                                <i class="fas fa-bolt fa-lg"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center">
                                    <h6 class="font-weight-bold text-dark mb-0 mr-2" style="font-size: 0.95rem;">Fast Spatial Policy Engine</h6>
                                    <span class="badge badge-pill text-white px-2 py-0" style="background: linear-gradient(135deg, #0284c7, #0d9488); font-size: 0.65rem;">Direct 1-Pass AI</span>
                                </div>
                                <p class="text-muted mb-0" style="font-size: 0.76rem;">Inferensi Spasial Langsung: Integrasi 9-Layer Geospasial &amp; Formulasi Cepat Gemini AI</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge badge-info py-1 px-3 text-white" id="fast-agent-status-pill" style="font-size: 0.72rem; border-radius: 20px; background-color: #0284c7;">
                                <span class="spinner-grow spinner-grow-sm mr-1" style="width: 7px; height: 7px;" role="status"></span>
                                <span id="fast-agent-status-text">Analisis Berjalan...</span>
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar Indikator Fast Mode -->
                    <div class="progress mb-4" style="height: 6px; border-radius: 3px; background-color: #e2e8f0;">
                        <div id="fast-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 25%; background: linear-gradient(90deg, #0284c7, #10b981); transition: width 0.4s ease;"></div>
                    </div>

                    <!-- Stepper Items Fast Mode (3 Langkah) -->
                    <div class="stepper-container">
                        <!-- Step 1 -->
                        <div class="stepper-step d-flex align-items-start mb-3" id="fast-step-1">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="fast-icon-1" style="width: 32px; height: 32px; font-size: 0.8rem; background: #e0f2fe; color: #0369a1; transition: all 0.3s ease;">
                                <i class="fas fa-filter" id="fast-icon-inner-1"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 1: Identifikasi Intensi Kebijakan &amp; Konteks Musim Tanam</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Menganalisis fokus komoditas, periode musim tanam (MT), serta pembatasan administratif kecamatan.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-info font-weight-normal py-1 px-2" id="fast-status-1" style="font-size: 0.7rem; background-color: #0284c7; color: white;">Berjalan</span>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="stepper-step d-flex align-items-start mb-3" id="fast-step-2" style="opacity: 0.5; transition: opacity 0.3s ease;">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="fast-icon-2" style="width: 32px; height: 32px; font-size: 0.8rem; background: #f1f5f9; color: #64748b; transition: all 0.3s ease;">
                                <i class="fas fa-layer-group" id="fast-icon-inner-2"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 2: Integrasi 9-Layer Spasial &amp; Pangkalan Data Terpadu</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Mengintegrasikan kecocokan SPT Tanah, Jaringan Irigasi PU, Luas LP2B, LTT, dan Desil DTSEN.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-light font-weight-normal py-1 px-2" id="fast-status-2" style="font-size: 0.7rem;">Menunggu</span>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="stepper-step d-flex align-items-start" id="fast-step-3" style="opacity: 0.5; transition: opacity 0.3s ease;">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="fast-icon-3" style="width: 32px; height: 32px; font-size: 0.8rem; background: #f1f5f9; color: #64748b; transition: all 0.3s ease;">
                                <i class="fas fa-robot" id="fast-icon-inner-3"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 3: Formulasi Gemini AI &amp; Skenario Navigasi Peta Leaflet</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Menyusun narasi telaah eksekutif, naskah audio suara profesional, dan koordinat waypoint terbang peta.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-light font-weight-normal py-1 px-2" id="fast-status-3" style="font-size: 0.7rem;">Menunggu</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tampilan Deep Reasoning Stepper (Mode 2x API Tool Calling) -->
                <div id="loading-deep-mode" class="card card-small shadow-sm p-4 d-none" style="border-radius: 14px; border: 1px solid #c7d2fe; background: linear-gradient(180deg, #f5f3ff 0%, #ffffff 100%);">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
                        <div class="d-flex align-items-center">
                            <div class="mr-3 text-white d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #6366f1, #8b5cf6); box-shadow: 0 4px 12px rgba(99,102,241,0.35);">
                                <i class="fas fa-brain fa-lg"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center">
                                    <h6 class="font-weight-bold text-dark mb-0 mr-2" style="font-size: 0.95rem;">Deep Reasoning Agent</h6>
                                    <span class="badge badge-pill text-white px-2 py-0" style="background: linear-gradient(135deg, #6366f1, #8b5cf6); font-size: 0.65rem;">2-Step AI Pipeline</span>
                                </div>
                                <p class="text-muted mb-0" style="font-size: 0.76rem;">Siklus 2 Panggilan API: Perumusan Rencana Investigasi &amp; Validasi Silang Pangkalan Data Mentah</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge badge-warning py-1 px-3" id="deep-agent-status-pill" style="font-size: 0.72rem; border-radius: 20px;">
                                <span class="spinner-grow spinner-grow-sm mr-1" style="width: 7px; height: 7px;" role="status"></span>
                                <span id="deep-agent-status-text">Investigasi Berjalan...</span>
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar Indikator -->
                    <div class="progress mb-4" style="height: 6px; border-radius: 3px; background-color: #e2e8f0;">
                        <div id="deep-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 20%; background: linear-gradient(90deg, #6366f1, #a855f7); transition: width 0.5s ease;"></div>
                    </div>

                    <!-- Stepper Items -->
                    <div class="stepper-container">
                        <!-- Step 1 -->
                        <div class="stepper-step d-flex align-items-start mb-3" id="stepper-step-1">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="stepper-icon-1" style="width: 32px; height: 32px; font-size: 0.8rem; background: #ecfdf5; color: #047857; transition: all 0.3s ease;">
                                <i class="fas fa-search" id="stepper-icon-inner-1"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 1: Perumusan Rencana Investigasi &amp; Tool Calling</div>
                                <div class="text-muted" style="font-size: 0.75rem;">AI menganalisis pertanyaan pengambil kebijakan untuk menentukan entitas, pangkalan data, dan hipotesis awal.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-warning font-weight-normal py-1 px-2" id="stepper-status-1" style="font-size: 0.7rem;">Berjalan</span>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="stepper-step d-flex align-items-start mb-3" id="stepper-step-2" style="opacity: 0.5; transition: opacity 0.3s ease;">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="stepper-icon-2" style="width: 32px; height: 32px; font-size: 0.8rem; background: #f1f5f9; color: #64748b; transition: all 0.3s ease;">
                                <i class="fas fa-database" id="stepper-icon-inner-2"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 2: Ekstraksi Data Mentah &amp; Audit Silang Spasial</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Mengambil rekaman alsintan_reports, DTSEN kemiskinan, LP2B 2026, dan indikator beban mekanisasi.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-light font-weight-normal py-1 px-2" id="stepper-status-2" style="font-size: 0.7rem;">Menunggu</span>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="stepper-step d-flex align-items-start mb-3" id="stepper-step-3" style="opacity: 0.5; transition: opacity 0.3s ease;">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="stepper-icon-3" style="width: 32px; height: 32px; font-size: 0.8rem; background: #f1f5f9; color: #64748b; transition: all 0.3s ease;">
                                <i class="fas fa-microscope" id="stepper-icon-inner-3"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 3: Validasi Silang Anomali &amp; Penalaran Preskriptif</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Mendeteksi konsentrasi bantuan, risiko tumpang tindih, dan mengonfirmasi keselarasan tata ruang.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-light font-weight-normal py-1 px-2" id="stepper-status-3" style="font-size: 0.7rem;">Menunggu</span>
                            </div>
                        </div>

                        <!-- Step 4 -->
                        <div class="stepper-step d-flex align-items-start" id="stepper-step-4" style="opacity: 0.5; transition: opacity 0.3s ease;">
                            <div class="stepper-icon mr-3 d-flex align-items-center justify-content-center rounded-circle" id="stepper-icon-4" style="width: 32px; height: 32px; font-size: 0.8rem; background: #f1f5f9; color: #64748b; transition: all 0.3s ease;">
                                <i class="fas fa-map-marked-alt" id="stepper-icon-inner-4"></i>
                            </div>
                            <div class="stepper-content flex-grow-1">
                                <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Langkah 4: Penyusunan Narasi Kebijakan &amp; Skenario Spasial Peta</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Merangkai telaah eksekutif, koordinat flyer peta Leaflet, dan rekomendasi operasional dinas.</div>
                            </div>
                            <div class="stepper-status ml-2">
                                <span class="badge badge-light font-weight-normal py-1 px-2" id="stepper-status-4" style="font-size: 0.7rem;">Menunggu</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hasil Analisis & Scene Timeline -->
            <div id="copilot-result-container" class="d-none">
                <!-- Title & Meta -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px; border-left: 4px solid #059669;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="font-weight-bold text-dark mb-0" id="res-title" style="font-size: 1.05rem;">-</h5>
                            <span class="badge badge-soft-info" id="res-engine-badge">Gemini 3.8 Flash</span>
                        </div>
                        <p class="text-muted mb-0" id="res-period" style="font-size: 0.8rem;"></p>
                    </div>
                </div>

                <!-- Deep Reasoning Trail Card (Khusus Mode Deep Reasoning) -->
                <div id="deep-reasoning-trail-container" class="mb-3 d-none">
                    <div class="card card-small shadow-sm" style="border-radius: 12px; border-left: 4px solid #8b5cf6; background: #faf5ff;">
                        <div class="card-header py-2 px-3 bg-transparent border-bottom d-flex align-items-center justify-content-between" style="cursor: pointer;" onclick="$('#deep-reasoning-trail-body').slideToggle(200);">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-brain mr-2" style="color: #8b5cf6;"></i>
                                <h6 class="m-0 font-weight-bold" style="font-size: 0.84rem; color: #581c87;">
                                    Jejak Penalaran Mendalam (Deep Reasoning Trail &amp; Audit Plan)
                                </h6>
                                <span class="badge badge-pill text-white ml-2" style="font-size: 0.65rem; background: linear-gradient(135deg, #6366f1, #8b5cf6);">2 Panggilan API</span>
                            </div>
                            <span class="badge badge-light border text-muted" style="font-size: 0.7rem;">Lihat Rencana Audit</span>
                        </div>
                        <div class="card-body p-3" id="deep-reasoning-trail-body">
                            <div id="deep-reasoning-trail-content" style="font-size: 0.8rem; color: #374151;"></div>
                        </div>
                    </div>
                </div>

                <!-- VERDICT CALLOUT — Temuan Utama (diisi JS) -->
                <div id="verdict-callout-container" class="d-none mb-3"></div>

                <!-- KEY STAT CARDS — Angka utama dengan animasi (diisi JS) -->
                <div id="key-stat-cards-container" class="d-none mb-3">
                    <div class="d-flex flex-wrap gap-2" id="key-stat-cards-row" style="gap: 8px; display: flex !important;"></div>
                </div>

                <!-- Resume Telaah Eksekutif Kebijakan -->
                <div class="card card-small mb-3 shadow-sm" style="border-radius: 12px; border-left: 4px solid #0f766e;">
                    <div class="card-header border-bottom py-2 px-3 d-flex align-items-center justify-content-between bg-white" style="cursor: pointer;" onclick="$('#executive-summary-content').slideToggle(200);">
                        <div class="d-flex align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark" style="font-size: 0.85rem;">
                                <i class="fas fa-file-alt mr-1" style="color: #0f766e;"></i> Resume Telaah Eksekutif:
                            </h6>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="display-mode-toggle mr-2" id="exec-display-toggle">
                                <button class="active" onclick="switchExecMode('narasi', event)" title="Mode Narasi — Prosa storytelling">🗣️ Narasi</button>
                                <button onclick="switchExecMode('data', event)" title="Mode Eksekutif — Data & Angka">📊 Data</button>
                            </div>
                            <span class="badge badge-light border text-muted" style="font-size: 0.72rem;">Klik untuk Tutup/Buka</span>
                        </div>
                    </div>
                    <div class="card-body p-3" id="executive-summary-content">
                        <div id="executive-summary-text" style="font-size: 0.82rem; line-height: 1.55; color: #334155;"></div>
                        <div id="executive-summary-data" class="d-none" style="font-size: 0.82rem; line-height: 1.55; color: #334155;"></div>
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
                <div class="card card-small mb-3 shadow-sm" id="cpcl-card-container" style="border-radius: 12px;">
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
                        <span class="badge badge-success px-2 py-0" id="hud-step-badge" style="font-size: 0.7rem; background-color: #059669;">Siap</span>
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
                        <i class="fas fa-layer-group text-success mr-1"></i> Layer Aktif:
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

<!-- What-If Simulation Backdrop Overlay -->
<div id="whatif-backdrop" onclick="closeWhatIfDrawer()"></div>

<!-- What-If Simulation Slide-Over Drawer -->
<div id="whatif-drawer" aria-hidden="true">
    <!-- Header -->
    <div class="whatif-header">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                    <i class="fas fa-sliders-h mr-1"></i> SIMULATOR KEBIJAKAN
                </span>
                <span class="badge badge-light text-white" style="font-size: 0.7rem; background: rgba(255,255,255,0.2);">
                    What-If Prescriptive SDSS
                </span>
            </div>
            <h5 class="text-white font-weight-bold mb-1" style="font-size: 1.15rem;">
                Simulator Kebijakan Pertanian Interaktif
            </h5>
            <p class="text-white-50 mb-0" style="font-size: 0.76rem; line-height: 1.4;">
                Uji skenario realokasi alat mesin, afirmasi perlindungan hama, dan reformasi kuota sebelum diundangkan.
            </p>
        </div>
        <button type="button" class="btn btn-sm btn-link text-white p-0 ml-2" onclick="closeWhatIfDrawer()" style="font-size: 1.3rem; opacity: 0.8;" title="Tutup Drawer">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Body -->
    <div class="whatif-body">
        <!-- Tab Skenario -->
        <div class="whatif-nav mb-3">
            <button type="button" class="whatif-tab-btn active" id="tab-btn-alsintan" onclick="switchWhatIfScenario('ALSINTAN_RELOCATION')">
                <i class="fas fa-tractor d-block mb-1" style="font-size: 1.1rem;"></i>
                Realokasi Alsintan
            </button>
            <button type="button" class="whatif-tab-btn" id="tab-btn-rubuha" onclick="switchWhatIfScenario('RUBUHA_INTERVENTION')">
                <i class="fas fa-dove d-block mb-1" style="font-size: 1.1rem;"></i>
                Afirmasi RUBUHA
            </button>
            <button type="button" class="whatif-tab-btn" id="tab-btn-gini" onclick="switchWhatIfScenario('GINI_EQUALITY')">
                <i class="fas fa-balance-scale d-block mb-1" style="font-size: 1.1rem;"></i>
                Pemerataan Gini
            </button>
        </div>

        <!-- Skenario 1: Realokasi Alsintan -->
        <div id="pane-scenario-alsintan" class="scenario-pane">
            <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 0.77rem; border-radius: 8px;">
                <i class="fas fa-info-circle mr-1 text-info"></i>
                <strong>Dasar Masalah:</strong> Singojuruh defisit traktor akut (294 Ha/unit, antrean olah tanah 28 hari). Wongsorejo relatif surplus (76 Ha/unit) di luar musim tanamnya.
            </div>

            <div class="form-row mb-3">
                <div class="col-6">
                    <label class="font-weight-bold text-dark mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-arrow-circle-up text-success mr-1"></i> Asal Alsintan (Surplus):
                    </label>
                    <select id="sim-alsintan-from" class="form-control form-control-sm">
                        <option value="Wongsorejo" selected>Wongsorejo (76 Ha/unit)</option>
                        <option value="Genteng">Genteng (95 Ha/unit)</option>
                        <option value="Rogojampi">Rogojampi (102 Ha/unit)</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="font-weight-bold text-dark mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-arrow-circle-down text-danger mr-1"></i> Sasaran Mobilisasi (Defisit):
                    </label>
                    <select id="sim-alsintan-to" class="form-control form-control-sm">
                        <option value="Singojuruh" selected>Singojuruh (294 Ha/unit)</option>
                        <option value="Songgon">Songgon (215 Ha/unit)</option>
                        <option value="Tegaldlimo">Tegaldlimo (185 Ha/unit)</option>
                    </select>
                </div>
            </div>

            <!-- Slider 1: Units -->
            <div class="whatif-slider-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-cogs text-success mr-1"></i> Jumlah Unit Traktor Dimobilisasi:
                    </span>
                    <span class="badge badge-success px-2 py-1 font-weight-bold" id="badge-alsintan-units" style="font-size: 0.82rem; background-color: #059669;">15 Unit</span>
                </div>
                <input type="range" class="custom-range" id="slider-alsintan-units" min="5" max="30" step="1" value="15" oninput="updateAlsintanSliders()">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                    <span>5 Unit (Ringan)</span>
                    <span>15 Unit (Rekomendasi AI)</span>
                    <span>30 Unit (Maksimal)</span>
                </div>
            </div>

            <!-- Slider 2: Duration Days -->
            <div class="whatif-slider-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-calendar-alt text-info mr-1"></i> Durasi Operasi Brigade (Hari):
                    </span>
                    <span class="badge badge-info px-2 py-1 font-weight-bold" id="badge-alsintan-days" style="font-size: 0.82rem;">14 Hari</span>
                </div>
                <input type="range" class="custom-range" id="slider-alsintan-days" min="7" max="30" step="1" value="14" oninput="updateAlsintanSliders()">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                    <span>7 Hari</span>
                    <span>14 Hari (Jendela Olah Tanah)</span>
                    <span>30 Hari</span>
                </div>
            </div>
        </div>

        <!-- Skenario 2: Afirmasi RUBUHA -->
        <div id="pane-scenario-rubuha" class="scenario-pane d-none">
            <div class="alert alert-warning py-2 px-3 mb-3" style="font-size: 0.77rem; border-radius: 8px;">
                <i class="fas fa-exclamation-triangle mr-1 text-warning"></i>
                <strong>Dasar Masalah:</strong> Serangan tikus di Songgon mencapai 168.75 Ha (terparah ke-2), namun menerima 0 unit pagupon RUBUHA (titik buta alokasi).
            </div>

            <div class="form-group mb-3">
                <label class="font-weight-bold text-dark mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-map-marker-alt text-danger mr-1"></i> Wilayah Kecamatan Sasaran Bio-Kontrol:
                </label>
                <select id="sim-rubuha-target" class="form-control form-control-sm">
                    <option value="Songgon" selected>Songgon (Serangan 168,75 Ha - Blindspot 0 RUBUHA)</option>
                    <option value="Rogojampi">Rogojampi (Serangan 142,30 Ha)</option>
                    <option value="Genteng">Genteng (Serangan 115,20 Ha)</option>
                    <option value="Cluring">Cluring (Serangan 98,50 Ha)</option>
                </select>
            </div>

            <!-- Slider: Rubuha Units -->
            <div class="whatif-slider-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-home text-success mr-1"></i> Alokasi Pagupon Rubuha (Tyto alba):
                    </span>
                    <span class="badge badge-success px-2 py-1 font-weight-bold" id="badge-rubuha-units" style="font-size: 0.82rem;">30 Unit</span>
                </div>
                <input type="range" class="custom-range" id="slider-rubuha-units" min="5" max="60" step="5" value="30" oninput="updateRubuhaSliders()">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                    <span>5 Unit (26 Ha)</span>
                    <span>30 Unit (156 Ha - Rekomendasi AI)</span>
                    <span>60 Unit (Penuh)</span>
                </div>
            </div>
        </div>

        <!-- Skenario 3: Pemerataan Gini -->
        <div id="pane-scenario-gini" class="scenario-pane d-none">
            <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 0.77rem; border-radius: 8px;">
                <i class="fas fa-balance-scale mr-1 text-danger"></i>
                <strong>Dasar Masalah:</strong> Koefisien Gini bantuan mencapai 0.74 (ketimpangan sangat tinggi). Sebanyak 1.109 poktan (67.3%) belum pernah menerima bantuan sama sekali sejak 2024.
            </div>

            <!-- Slider 1: Cap Max Aid -->
            <div class="whatif-slider-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-hand-holding-usd text-warning mr-1"></i> Batas Maksimal Bantuan per Poktan (Cap):
                    </span>
                    <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" id="badge-gini-cap" style="font-size: 0.82rem;">Maks 2 Kali</span>
                </div>
                <input type="range" class="custom-range" id="slider-gini-cap" min="1" max="3" step="1" value="2" oninput="updateGiniSliders()">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                    <span>Maks 1x (Ketat)</span>
                    <span>Maks 2x (Moderat)</span>
                    <span>Maks 3x (Longgar)</span>
                </div>
            </div>

            <!-- Slider 2: Poverty Pct -->
            <div class="whatif-slider-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                        <i class="fas fa-users-slash text-danger mr-1"></i> Kuota Afirmasi Petani Desil DTSEN Miskin:
                    </span>
                    <span class="badge badge-danger px-2 py-1 font-weight-bold" id="badge-gini-poverty" style="font-size: 0.82rem;">50%</span>
                </div>
                <input type="range" class="custom-range" id="slider-gini-poverty" min="30" max="80" step="5" value="50" oninput="updateGiniSliders()">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                    <span>30%</span>
                    <span>50% (Rekomendasi Tim Audit)</span>
                    <span>80% (Prioritas Ekstrem)</span>
                </div>
            </div>
        </div>

        <!-- Tombol Komputasi Simulasi -->
        <button type="button" class="btn text-white btn-block font-weight-bold py-2 shadow-sm my-3" id="btn-run-simulation" style="background-color: #047857; border-color: #047857;" onclick="runWhatIfSimulation()">
            <i class="fas fa-calculator mr-1"></i> Hitung Dampak Kebijakan Preskriptif
        </button>

        <!-- Loading Spinner -->
        <div id="sim-loading" class="text-center py-3 d-none">
            <div class="spinner-border text-success spinner-border-sm mr-2" role="status"></div>
            <span class="text-muted font-weight-bold" style="font-size: 0.82rem;">Memproses simulasi spasial preskriptif...</span>
        </div>

        <!-- Output Simulasi (Comparison Cards & Narration) -->
        <div id="sim-result-box" class="d-none">
            <hr class="my-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 0.88rem;" id="sim-result-title">
                    Hasil Analisis Simulasi
                </h6>
                <span class="badge badge-success px-2 py-1" style="font-size: 0.7rem;">
                    <i class="fas fa-check mr-1"></i> Terhitung
                </span>
            </div>

            <!-- Narasi Suara Mini Player di dalam Drawer -->
            <div class="card p-2 mb-3" style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="voice-wave mr-2">
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                        </div>
                        <span class="font-weight-bold text-success" style="font-size: 0.78rem;">
                            Narasi AI Suara Halus
                        </span>
                    </div>
                    <button type="button" class="btn btn-outline-success btn-sm px-2 py-1" onclick="replaySimulationVoice()" style="font-size: 0.72rem; border-color: #059669; color: #059669;">
                        <i class="fas fa-play mr-1"></i> Putar Suara
                    </button>
                </div>
                <p class="text-dark mb-0 mt-2" id="sim-voice-text" style="font-size: 0.78rem; line-height: 1.45; font-style: italic;">
                    <!-- Naskah suara -->
                </p>
            </div>

            <!-- Matriks Komparasi Baseline vs Simulasi -->
            <label class="font-weight-bold text-muted text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                Komparasi Sebelum vs Sesudah Intervensi:
            </label>
            <div class="metric-compare-grid mb-3" id="sim-metric-grid">
                <!-- Diisi dinamis -->
            </div>

            <!-- Action Buttons -->
            <div class="d-flex" style="gap: 8px;">
                <button type="button" class="btn btn-success btn-sm flex-fill font-weight-bold py-2" onclick="applySimulationToWorkspace()" title="Visualisasikan skenario simulasi ke peta dan daftar kelompok tani (tanpa mengubah database)">
                    <i class="fas fa-eye mr-1"></i> Visualisasi
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm font-weight-bold py-2 px-3" onclick="printSimulationMemo()" title="Cetak Nota Dinas Rekomendasi">
                    <i class="fas fa-print mr-1"></i> Nota Dinas
                </button>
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
        initVoiceEngine();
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
        setTimeout(() => {
            if (copilotMap) copilotMap.invalidateSize();
        }, 300);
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
            btn.className = 'btn btn-sm btn-outline-success d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none';
            btn.style.borderColor = '#059669';
            btn.style.color = '#059669';
            icon.className = 'fas fa-volume-up mr-1 text-success';
            label.textContent = 'Suara: Aktif';
        } else {
            stopVoicePlayback();
            btn.className = 'btn btn-sm btn-light border text-muted d-inline-flex align-items-center font-weight-bold py-1 px-3 shadow-none';
            btn.style.borderColor = '';
            btn.style.color = '';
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
    // DEEP REASONING STEPPER CONTROLLER
    // =========================================================================
    let deepStepperTimer = null;

    function onDeepReasoningToggle(chk) {
        const track = document.getElementById('deep-toggle-track');
        const knob = document.getElementById('deep-toggle-knob');
        const input = document.getElementById('copilot-question-input');

        if (chk.checked) {
            if (track) track.style.background = 'linear-gradient(135deg, #6366f1, #8b5cf6)';
            if (knob) knob.style.transform = 'translateX(16px)';
            input.setAttribute('placeholder', 'Mode Deep Reasoning aktif: Ajukan pertanyaan audit, evaluasi silang, atau investigasi mendalam...');
        } else {
            if (track) track.style.background = '#cbd5e1';
            if (knob) knob.style.transform = 'translateX(0px)';
            input.setAttribute('placeholder', 'Ketik pertanyaan atau klik salah satu rekomendasi di atas...');
        }
    }

    function startDeepStepper() {
        for (let i = 1; i <= 4; i++) {
            const stepEl = document.getElementById(`stepper-step-${i}`);
            const iconEl = document.getElementById(`stepper-icon-${i}`);
            const iconInner = document.getElementById(`stepper-icon-inner-${i}`);
            const statusEl = document.getElementById(`stepper-status-${i}`);
            
            if (i === 1) {
                if (stepEl) stepEl.style.opacity = '1';
                if (iconEl) {
                    iconEl.style.background = '#ecfdf5';
                    iconEl.style.color = '#047857';
                }
                if (iconInner) iconInner.className = 'fas fa-search';
                if (statusEl) {
                    statusEl.className = 'badge badge-warning font-weight-normal py-1 px-2';
                    statusEl.textContent = 'Berjalan';
                }
            } else {
                if (stepEl) stepEl.style.opacity = '0.45';
                if (iconEl) {
                    iconEl.style.background = '#f1f5f9';
                    iconEl.style.color = '#64748b';
                }
                if (statusEl) {
                    statusEl.className = 'badge badge-light font-weight-normal py-1 px-2';
                    statusEl.textContent = 'Menunggu';
                }
                if (i === 2 && iconInner) iconInner.className = 'fas fa-database';
                if (i === 3 && iconInner) iconInner.className = 'fas fa-microscope';
                if (i === 4 && iconInner) iconInner.className = 'fas fa-map-marked-alt';
            }
        }
        
        const progressBar = document.getElementById('deep-progress-bar');
        const statusText = document.getElementById('deep-agent-status-text');
        if (progressBar) progressBar.style.width = '20%';
        if (statusText) statusText.textContent = 'Tahap 1: Membedah Pertanyaan & Tool Calling...';

        const setStepActive = (stepNum, statusMsg, pct) => {
            for (let j = 1; j < stepNum; j++) {
                const prevStep = document.getElementById(`stepper-step-${j}`);
                const prevIcon = document.getElementById(`stepper-icon-${j}`);
                const prevIconInner = document.getElementById(`stepper-icon-inner-${j}`);
                const prevStatus = document.getElementById(`stepper-status-${j}`);
                if (prevStep) prevStep.style.opacity = '1';
                if (prevIcon) {
                    prevIcon.style.background = '#dcfce7';
                    prevIcon.style.color = '#15803d';
                }
                if (prevIconInner) prevIconInner.className = 'fas fa-check';
                if (prevStatus) {
                    prevStatus.className = 'badge badge-success font-weight-normal py-1 px-2';
                    prevStatus.textContent = 'Selesai';
                }
            }

            const curStep = document.getElementById(`stepper-step-${stepNum}`);
            const curIcon = document.getElementById(`stepper-icon-${stepNum}`);
            const curStatus = document.getElementById(`stepper-status-${stepNum}`);
            if (curStep) curStep.style.opacity = '1';
            if (curIcon) {
                curIcon.style.background = '#ecfdf5';
                curIcon.style.color = '#047857';
            }
            if (curStatus) {
                curStatus.className = 'badge badge-warning font-weight-normal py-1 px-2';
                curStatus.textContent = 'Berjalan';
            }
            
            if (progressBar) progressBar.style.width = pct;
            if (statusText) statusText.textContent = statusMsg;
        };

        const t1 = setTimeout(() => setStepActive(2, 'Tahap 2: Ekstraksi Data Mentah...', '50%'), 1400);
        const t2 = setTimeout(() => setStepActive(3, 'Tahap 2: Validasi Silang Anomali...', '75%'), 3200);
        const t3 = setTimeout(() => setStepActive(4, 'Sintesis Narasi Kebijakan & Peta...', '90%'), 5200);

        deepStepperTimer = [t1, t2, t3];
    }

    function stopDeepStepper() {
        if (deepStepperTimer && Array.isArray(deepStepperTimer)) {
            deepStepperTimer.forEach(t => clearTimeout(t));
        }
        deepStepperTimer = null;
        const progressBar = document.getElementById('deep-progress-bar');
        if (progressBar) progressBar.style.width = '100%';
    }

    // =========================================================================
    // FAST MODE STEPPER CONTROLLER (1-PASS DIRECT AI)
    // =========================================================================
    let fastStepperTimer = null;

    function startFastStepper() {
        for (let i = 1; i <= 3; i++) {
            const stepEl = document.getElementById(`fast-step-${i}`);
            const iconEl = document.getElementById(`fast-icon-${i}`);
            const iconInner = document.getElementById(`fast-icon-inner-${i}`);
            const statusEl = document.getElementById(`fast-status-${i}`);
            
            if (i === 1) {
                if (stepEl) stepEl.style.opacity = '1';
                if (iconEl) {
                    iconEl.style.background = '#e0f2fe';
                    iconEl.style.color = '#0369a1';
                }
                if (iconInner) iconInner.className = 'fas fa-filter';
                if (statusEl) {
                    statusEl.className = 'badge badge-info font-weight-normal py-1 px-2';
                    statusEl.style.backgroundColor = '#0284c7';
                    statusEl.style.color = 'white';
                    statusEl.textContent = 'Berjalan';
                }
            } else {
                if (stepEl) stepEl.style.opacity = '0.45';
                if (iconEl) {
                    iconEl.style.background = '#f1f5f9';
                    iconEl.style.color = '#64748b';
                }
                if (statusEl) {
                    statusEl.className = 'badge badge-light font-weight-normal py-1 px-2';
                    statusEl.style.backgroundColor = '';
                    statusEl.style.color = '';
                    statusEl.textContent = 'Menunggu';
                }
                if (i === 2 && iconInner) iconInner.className = 'fas fa-layer-group';
                if (i === 3 && iconInner) iconInner.className = 'fas fa-robot';
            }
        }
        
        const progressBar = document.getElementById('fast-progress-bar');
        const statusText = document.getElementById('fast-agent-status-text');
        if (progressBar) progressBar.style.width = '25%';
        if (statusText) statusText.textContent = 'Identifikasi Intensi...';

        const setFastStepActive = (stepNum, statusMsg, pct) => {
            for (let j = 1; j < stepNum; j++) {
                const prevStep = document.getElementById(`fast-step-${j}`);
                const prevIcon = document.getElementById(`fast-icon-${j}`);
                const prevIconInner = document.getElementById(`fast-icon-inner-${j}`);
                const prevStatus = document.getElementById(`fast-status-${j}`);
                if (prevStep) prevStep.style.opacity = '1';
                if (prevIcon) {
                    prevIcon.style.background = '#dcfce7';
                    prevIcon.style.color = '#15803d';
                }
                if (prevIconInner) prevIconInner.className = 'fas fa-check';
                if (prevStatus) {
                    prevStatus.className = 'badge badge-success font-weight-normal py-1 px-2';
                    prevStatus.style.backgroundColor = '';
                    prevStatus.style.color = '';
                    prevStatus.textContent = 'Selesai';
                }
            }

            const curStep = document.getElementById(`fast-step-${stepNum}`);
            const curIcon = document.getElementById(`fast-icon-${stepNum}`);
            const curStatus = document.getElementById(`fast-status-${stepNum}`);
            if (curStep) curStep.style.opacity = '1';
            if (curIcon) {
                curIcon.style.background = '#e0f2fe';
                curIcon.style.color = '#0369a1';
            }
            if (curStatus) {
                curStatus.className = 'badge badge-info font-weight-normal py-1 px-2';
                curStatus.style.backgroundColor = '#0284c7';
                curStatus.style.color = 'white';
                curStatus.textContent = 'Berjalan';
            }
            
            if (progressBar) progressBar.style.width = pct;
            if (statusText) statusText.textContent = statusMsg;
        };

        const t1 = setTimeout(() => setFastStepActive(2, 'Agregasi 9-Layer Spasial...', '65%'), 700);
        const t2 = setTimeout(() => setFastStepActive(3, 'Formulasi Gemini AI...', '90%'), 1800);

        fastStepperTimer = [t1, t2];
    }

    function stopFastStepper() {
        if (fastStepperTimer && Array.isArray(fastStepperTimer)) {
            fastStepperTimer.forEach(t => clearTimeout(t));
        }
        fastStepperTimer = null;
        const progressBar = document.getElementById('fast-progress-bar');
        if (progressBar) progressBar.style.width = '100%';
    }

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

        const isDeep = document.getElementById('switch-deep-reasoning') ? document.getElementById('switch-deep-reasoning').checked : false;

        stopVoicePlayback();
        document.getElementById('copilot-loading').classList.remove('d-none');
        document.getElementById('copilot-result-container').classList.add('d-none');
        document.getElementById('voice-deck').style.display = 'none';

        if (isDeep) {
            document.getElementById('loading-fast-mode').classList.add('d-none');
            document.getElementById('loading-deep-mode').classList.remove('d-none');
            startDeepStepper();
        } else {
            document.getElementById('loading-fast-mode').classList.remove('d-none');
            document.getElementById('loading-deep-mode').classList.add('d-none');
            startFastStepper();
        }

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
                    session_id: currentSessionId,
                    deep_reasoning: isDeep,
                    mode: isDeep ? 'deep' : 'fast'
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
            stopDeepStepper();
            stopFastStepper();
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
            stopDeepStepper();
            stopFastStepper();
            document.getElementById('copilot-loading').classList.add('d-none');
            console.error('Fetch error:', err);
            alert('Koneksi server gagal: ' + err.message);
        }
    }

    // Helper Markdown Renderer Sederhana
    // =========================================================================
    // HELPER MARKDOWN & TABLE RENDERER
    // =========================================================================
    function formatInlineMarkdown(str) {
        if (!str) return '';
        return str
            .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>')
            .replace(/\*(.*?)\*/g, '<i>$1</i>')
            .replace(new RegExp('`([^`]+)`', 'g'), '<code class="px-1 py-0 text-dark bg-light border rounded" style="font-size:0.75rem;">$1</code>');
    }

    function parseMarkdownTables(text) {
        if (!text) return '';
        const lines = text.split('\n');
        let inTable = false;
        let tableRows = [];
        let result = [];

        function flushTable() {
            if (tableRows.length < 2) {
                result.push(...tableRows);
                tableRows = [];
                inTable = false;
                return;
            }
            const headerCols = tableRows[0].split('|').map(c => c.trim()).filter((c, i, arr) => i > 0 && i < arr.length - 1);
            const isSeparator = /^\|?(\s*:?-+:?\s*\|)+\s*$/.test(tableRows[1].trim());
            if (!isSeparator) {
                result.push(...tableRows);
                tableRows = [];
                inTable = false;
                return;
            }
            let html = '<div class="table-responsive my-3 shadow-sm" style="border-radius: 8px; border: 1px solid #e2e8f0; overflow:hidden;"><table class="table table-sm table-hover table-striped mb-0" style="font-size:0.77rem; background:#fff;">';
            html += '<thead style="background: #f1f5f9; color: #1e293b; font-size: 0.74rem; border-bottom: 2px solid #cbd5e1;"><tr>';
            headerCols.forEach(h => {
                html += `<th class="py-2 px-2 font-weight-bold">${formatInlineMarkdown(h)}</th>`;
            });
            html += '</tr></thead><tbody>';
            for (let i = 2; i < tableRows.length; i++) {
                const rowCols = tableRows[i].split('|').map(c => c.trim()).filter((c, idx, arr) => idx > 0 && idx < arr.length - 1);
                if (rowCols.length === 0) continue;
                html += '<tr>';
                rowCols.forEach(c => {
                    html += `<td class="py-1 px-2 align-middle">${formatInlineMarkdown(c)}</td>`;
                });
                html += '</tr>';
            }
            html += '</tbody></table></div>';
            result.push(html);
            tableRows = [];
            inTable = false;
        }

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            const trimmed = line.trim();
            if (trimmed.startsWith('|') && trimmed.endsWith('|')) {
                inTable = true;
                tableRows.push(line);
            } else {
                if (inTable) {
                    flushTable();
                }
                result.push(line);
            }
        }
        if (inTable) {
            flushTable();
        }
        return result.join('\n');
    }

    function extractAndFormatTablesOnly(text) {
        if (!text) return '';
        const lines = text.split('\n');
        let inTable = false;
        let tableRows = [];
        let tables = [];

        function flushTable() {
            if (tableRows.length < 2) {
                tableRows = [];
                inTable = false;
                return;
            }
            const headerCols = tableRows[0].split('|').map(c => c.trim()).filter((c, i, arr) => i > 0 && i < arr.length - 1);
            const isSeparator = /^\|?(\s*:?-+:?\s*\|)+\s*$/.test(tableRows[1].trim());
            if (!isSeparator) {
                tableRows = [];
                inTable = false;
                return;
            }
            let html = '<div class="table-responsive my-2 shadow-sm" style="border-radius: 8px; border: 1px solid #e2e8f0; overflow:hidden;"><table class="table table-sm table-hover table-striped mb-0" style="font-size:0.77rem; background:#fff;">';
            html += '<thead style="background: #f1f5f9; color: #1e293b; font-size: 0.74rem; border-bottom: 2px solid #cbd5e1;"><tr>';
            headerCols.forEach(h => {
                html += `<th class="py-2 px-2 font-weight-bold">${formatInlineMarkdown(h)}</th>`;
            });
            html += '</tr></thead><tbody>';
            for (let i = 2; i < tableRows.length; i++) {
                const rowCols = tableRows[i].split('|').map(c => c.trim()).filter((c, idx, arr) => idx > 0 && idx < arr.length - 1);
                if (rowCols.length === 0) continue;
                html += '<tr>';
                rowCols.forEach(c => {
                    html += `<td class="py-1 px-2 align-middle">${formatInlineMarkdown(c)}</td>`;
                });
                html += '</tr>';
            }
            html += '</tbody></table></div>';
            tables.push(html);
            tableRows = [];
            inTable = false;
        }

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            const trimmed = line.trim();
            if (trimmed.startsWith('|') && trimmed.endsWith('|')) {
                inTable = true;
                tableRows.push(line);
            } else {
                if (inTable) {
                    flushTable();
                }
            }
        }
        if (inTable) {
            flushTable();
        }
        return tables.join('');
    }

    function escapeHtmlCopilot(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatMarkdown(text) {
        if (!text) return '';
        // 0. Escape HTML terlebih dahulu untuk mencegah XSS dari output AI / Prompt Injection
        const safeText = escapeHtmlCopilot(text);

        // 1. Render Markdown Tables terlebih dahulu
        let withTables = parseMarkdownTables(safeText);

        // 2. Kamus Badge Sumber Data Faktual
        const dsBadges = {
            'LP2B': '<span class="ds-badge ds-lp2b" title="Sumber: Lahan Pertanian Pangan Berkelanjutan 2026">LP2B</span>',
            'DTSEN': '<span class="ds-badge ds-dtsen" title="Sumber: Data Terpadu Sosial Ekonomi Nasional">DTSEN</span>',
            'OPT': '<span class="ds-badge ds-opt" title="Sumber: Organisme Pengganggu Tanaman (Dinas Pertanian)">OPT</span>',
            'Irigasi PU': '<span class="ds-badge ds-pu" title="Sumber: Aset Irigasi Dinas PU">PU</span>',
            'LTT': '<span class="ds-badge ds-ltt" title="Sumber: Luas Tambah Tanam (Laporan Dinas)">LTT</span>',
            'Tutupan BIG': '<span class="ds-badge ds-big" title="Sumber: Peta Tutupan Lahan BIG">BIG</span>',
        };

        // 3. Format struktur tipografi markdown
        let out = withTables
            .replace(/^&gt;\s+(.*)$/gm, '<div class="p-2 mb-2 bg-light border-left" style="border-left: 3px solid #059669 !important; border-radius: 4px; font-size: 0.8rem; color: #475569;">$1</div>')
            .replace(/#### (.*?)(?:\n|$)/g, '<h6 class="font-weight-bold text-dark mt-3 mb-1" style="font-size:0.83rem; color:#475569;"><i class="fas fa-caret-right text-success mr-1"></i>$1</h6>')
            .replace(/### (.*?)(?:\n|$)/g, '<h6 class="font-weight-bold text-dark mt-3 mb-1" style="font-size:0.88rem; color:#0f766e;">$1</h6>')
            .replace(/## (.*?)(?:\n|$)/g, '<h5 class="font-weight-bold text-dark mt-3 mb-2" style="font-size:0.95rem; color:#1e293b;">$1</h5>')
            .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>')
            .replace(/\*(.*?)\*/g, '<i>$1</i>')
            .replace(new RegExp('`([^`]+)`', 'g'), '<code class="px-1 py-0 text-dark bg-light border rounded" style="font-size:0.75rem;">$1</code>')
            .replace(/^(\d+)\.\s+(.*)$/gm, '<div class="d-flex align-items-start mb-2"><span class="badge badge-success mr-2 mt-1" style="font-size:0.68rem; min-width:20px; background-color: #047857;">$1</span><div class="flex-grow-1">$2</div></div>')
            .replace(/^[-*]\s+(.*)$/gm, '<div class="d-flex align-items-start mb-1"><i class="fas fa-chevron-right text-success mr-2 mt-1" style="font-size:0.65rem;"></i><div class="flex-grow-1">$1</div></div>')
            .replace(/\n\n/g, '<br><br>')
            .replace(/\n/g, '<br>');

        // 4. Injeksi Badge Sumber Data (hanya kemunculan pertama agar rapi)
        Object.entries(dsBadges).forEach(([kw, badge]) => {
            const re = new RegExp('\\b(' + kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')\\b', '');
            out = out.replace(re, '$1' + badge);
        });

        // 5. Bersihkan break berlebih setelah tabel
        out = out.replace(/<\/div><br>/g, '</div>');
        return out;
    }

    // =========================================================================
    // VERDICT CALLOUT — Deteksi otomatis dari executive_summary
    // =========================================================================
    function renderVerdictCallout(summary) {
        const container = document.getElementById('verdict-callout-container');
        if (!container || !summary) return;

        const criticalPatterns = [
            { re: /(\d[\d.,]* (?:Poktan|poktan|kecamatan)[^.\n]{0,80}(?:nihil|belum pernah|tidak pernah|NIHIL)[^.\n]{0,60})/i, type: 'critical', icon: '\uD83D\uDD34', label: 'Temuan Kritis' },
            { re: /(\d[\d.,]* (?:Ha|hektar)[^.\n]{0,80}(?:terancam|puso|kekeringan|berisiko)[^.\n]{0,60})/i, type: 'warning', icon: '\u26A0\uFE0F', label: 'Risiko Spasial' },
            { re: /(?:Rekomendasi utama|Rekomendasi|Prioritas)[:\s]+([^.\n]{20,120})/i, type: 'info', icon: '\uD83D\uDCA1', label: 'Rekomendasi Utama' },
            { re: /(?:potensi|proyeksi|dampak positif)[^.\n]{0,20}(?:Rp|meningkat|naik)[^.\n]{0,80}/i, type: 'success', icon: '\u2705', label: 'Dampak Positif' },
        ];

        let found = null;
        for (const p of criticalPatterns) {
            const m = summary.match(p.re);
            if (m) {
                found = { text: (m[1] || m[0]).trim().replace(/\*\*/g, ''), type: p.type, icon: p.icon, label: p.label };
                break;
            }
        }

        if (found) {
            container.innerHTML = `<div class="verdict-callout verdict-${escapeHtmlCopilot(found.type)}">
                <span class="verdict-icon">${found.icon}</span>
                <div>
                    <span class="verdict-label">${escapeHtmlCopilot(found.label)}</span>
                    <div class="verdict-text">${escapeHtmlCopilot(found.text)}</div>
                </div>
            </div>`;
            container.classList.remove('d-none');
        } else {
            container.classList.add('d-none');
        }
    }

    // =========================================================================
    // KEY STAT CARDS — Angka utama dengan animasi count-up
    // =========================================================================
    function renderKeyStatCards(data) {
        const container = document.getElementById('key-stat-cards-container');
        const row = document.getElementById('key-stat-cards-row');
        if (!container || !row) return;

        const stats = [];
        const summary = (data.executive_summary || '');

        // Ambil dari data.stats jika tersedia
        if (data.stats) {
            const s = data.stats;
            if (s.total_lp2b_ha) stats.push({ val: parseFloat(String(s.total_lp2b_ha).replace(/[^0-9.]/g,'')), label: 'Lahan LP2B', unit: 'Ha', src: 'ds-lp2b', srcLabel: 'LP2B' });
            if (s.total_poktan) stats.push({ val: parseInt(String(s.total_poktan).replace(/[^0-9]/g,'')), label: 'Kelompok Tani', unit: 'Poktan', src: '', srcLabel: 'SINORMATANI' });
            if (s.total_petani) stats.push({ val: parseInt(String(s.total_petani).replace(/[^0-9]/g,'')), label: 'Total Petani', unit: 'org', src: 'ds-dtsen', srcLabel: 'SINORMATANI' });
            if (s.total_irigasi) stats.push({ val: parseInt(String(s.total_irigasi).replace(/[^0-9]/g,'')), label: 'Aset Irigasi PU', unit: 'Aset', src: 'ds-pu', srcLabel: 'PU Irigasi' });
        }

        // Fallback: ekstrak dari summary text
        const numPatterns = [
            { re: /([\d.,]+)\s*Ha\b/i, label: 'Lahan Terdampak', unit: 'Ha', src: 'ds-lp2b', srcLabel: 'LP2B' },
            { re: /([\d.,]+)\s*Poktan\b/i, label: 'Kelompok Tani', unit: 'Poktan', src: '', srcLabel: 'SINORMATANI' },
            { re: /([\d.,]+)\s*(?:orang|petani|org)\b/i, label: 'Petani', unit: 'org', src: 'ds-dtsen', srcLabel: 'DTSEN' },
            { re: /Rp\s*([\d.,]+)\s*(Miliar|Juta)/i, label: 'Nilai Ekonomi', unit: 'Miliar', src: '', srcLabel: 'Kalkulasi', prefix: 'Rp ' },
        ];
        if (stats.length === 0) {
            numPatterns.forEach(p => {
                const m = summary.match(p.re);
                if (m && stats.length < 4) {
                    const valStr = m[1].replace(/[.,]/g, '');
                    const valNum = parseFloat(valStr);
                    if (!isNaN(valNum) && valNum > 0) {
                        stats.push({ val: valNum, label: p.label, unit: m[2] || p.unit, src: p.src, srcLabel: p.srcLabel, prefix: p.prefix || '' });
                    }
                }
            });
        }

        if (stats.length === 0) { container.classList.add('d-none'); return; }

        row.replaceChildren();
        stats.slice(0, 4).forEach(st => {
            const srcBadge = `<span class="ds-badge ${st.src || ''}">${st.srcLabel}</span>`;
            const card = document.createElement('div');
            card.className = 'key-stat-card';
            card.style.cssText = 'flex:1; min-width:60px;';
            card.innerHTML = `
                <div class="ks-value" data-target="${st.val}" data-prefix="${st.prefix||''}" data-suffix=" ${st.unit}">0</div>
                <div class="ks-label">${st.label}</div>
                <div class="ks-source">${srcBadge}</div>`;
            row.appendChild(card);
        });
        container.classList.remove('d-none');

        // Animasi count-up
        setTimeout(() => {
            row.querySelectorAll('.ks-value[data-target]').forEach(el => {
                const target = parseFloat(el.dataset.target);
                const prefix = el.dataset.prefix || '';
                const suffix = el.dataset.suffix || '';
                const duration = 900;
                const start = performance.now();
                function step(now) {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(target * eased);
                    el.textContent = prefix + (current >= 1000 ? current.toLocaleString('id-ID') : current) + suffix;
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            });
        }, 150);
    }

    // =========================================================================
    // STORY / DATA MODE TOGGLE
    // =========================================================================
    let currentExecMode = 'narasi';
    function switchExecMode(mode, e) {
        if (e) e.stopPropagation();
        currentExecMode = mode;
        document.querySelectorAll('#exec-display-toggle button').forEach(b => b.classList.remove('active'));
        if (e && e.target) e.target.classList.add('active');
        const narrativeEl = document.getElementById('executive-summary-text');
        const dataEl = document.getElementById('executive-summary-data');
        if (mode === 'narasi') {
            narrativeEl && narrativeEl.classList.remove('d-none');
            dataEl && dataEl.classList.add('d-none');
        } else {
            narrativeEl && narrativeEl.classList.add('d-none');
            dataEl && dataEl.classList.remove('d-none');
        }
        const content = document.getElementById('executive-summary-content');
        if (content && content.style.display === 'none') $(content).slideDown(200);
    }

    function renderExecutiveDataMode(data) {
        const dataEl = document.getElementById('executive-summary-data');
        if (!dataEl) return;
        const summary = data.executive_summary || '';
        const tableHtml = extractAndFormatTablesOnly(summary);
        if (tableHtml && tableHtml.trim().length > 0) {
            dataEl.innerHTML = `
                <div class="alert alert-light border py-2 px-3 mb-3 d-flex align-items-center justify-content-between" style="font-size:0.76rem; border-radius:8px;">
                    <span><i class="fas fa-table text-success mr-1"></i> <b>Mode Data:</b> Matriks indikator geospasial, komparasi spasial & skenario intervensi</span>
                    <span class="badge badge-info font-weight-normal">Format Tabular</span>
                </div>
                ${tableHtml}
            `;
        } else {
            let statRows = '';
            if (data.stats) {
                const s = data.stats;
                statRows += '<div class="row">';
                if (s.total_lp2b_ha) statRows += `<div class="col-sm-6 mb-2"><div class="p-2 border rounded bg-white"><small class="text-muted d-block">Sawah Baku LP2B 2026</small><b>${s.total_lp2b_ha} Ha</b></div></div>`;
                if (s.total_poktan) statRows += `<div class="col-sm-6 mb-2"><div class="p-2 border rounded bg-white"><small class="text-muted d-block">Kelompok Tani Terdaftar</small><b>${s.total_poktan} Poktan</b></div></div>`;
                if (s.total_petani) statRows += `<div class="col-sm-6 mb-2"><div class="p-2 border rounded bg-white"><small class="text-muted d-block">Total Petani</small><b>${s.total_petani} orang</b></div></div>`;
                if (s.total_irigasi) statRows += `<div class="col-sm-6 mb-2"><div class="p-2 border rounded bg-white"><small class="text-muted d-block">Aset Irigasi PU</small><b>${s.total_irigasi} aset</b></div></div>`;
                statRows += '</div>';
            }
            dataEl.innerHTML = `
                <div class="alert alert-light border py-2 px-3 mb-2" style="font-size:0.76rem;">
                    <i class="fas fa-info-circle text-info mr-1"></i> Ringkasan indikator pangkalan data resmi SINORMATANI:
                </div>
                ${statRows || '<div class="text-muted p-2">Rincian data telah terangkum dalam mode narasi.</div>'}
            `;
        }
    }

    // =========================================================================
    // RENDER HASIL & TIMELINE SCENE
    // =========================================================================
    function renderCopilotResult(data) {
        currentAiResult = data;
        document.getElementById('copilot-result-container').classList.remove('d-none');

        // Meta Info
        document.getElementById('res-title').textContent = data.title || 'Rekomendasi Kebijakan Spasial';
        document.getElementById('res-period').innerHTML = `<strong>Komoditas:</strong> ${escapeHtmlCopilot(data.commodity || 'Jagung')} | <strong>Target:</strong> ${escapeHtmlCopilot(data.target_period || 'Desember 2026')}`;
        // Engine Badge
        const badgeEl = document.getElementById('res-engine-badge');
        if (data.source === 'gemini_deep_reasoning' || data.is_deep_reasoning) {
            badgeEl.className = 'badge text-white px-2 py-1 shadow-sm';
            badgeEl.style.background = 'linear-gradient(135deg, #6366f1, #8b5cf6)';
            badgeEl.innerHTML = '<i class="fas fa-brain mr-1"></i> Gemini 3.8 Flash • Deep Reasoning';
        } else if (data.source === 'gemini') {
            badgeEl.className = 'badge badge-soft-info';
            badgeEl.style.background = '';
            badgeEl.innerHTML = '<i class="fas fa-bolt mr-1 text-warning"></i> Gemini 3.8 Flash Engine';
        } else if (data.source === 'local_engine_deep') {
            badgeEl.className = 'badge badge-soft-success';
            badgeEl.style.background = '';
            badgeEl.innerHTML = '<i class="fas fa-microscope mr-1 text-success"></i> Local Deep Audit Engine';
        } else {
            badgeEl.className = 'badge badge-soft-info';
            badgeEl.style.background = '';
            badgeEl.innerHTML = 'Local Policy Engine';
        }

        // Deep Reasoning Trail Container
        const trailContainer = document.getElementById('deep-reasoning-trail-container');
        const trailContent = document.getElementById('deep-reasoning-trail-content');
        if (trailContainer && trailContent) {
            if (data.deep_reasoning_metadata) {
                const meta = data.deep_reasoning_metadata;
                let stepsHtml = '';
                if (meta.investigation_steps && Array.isArray(meta.investigation_steps)) {
                    stepsHtml = meta.investigation_steps.map(s => `<li>${escapeHtmlCopilot(s)}</li>`).join('');
                }
                const toolBadge = meta.selected_tool 
                    ? `<span class="badge badge-pill badge-success ml-2 font-weight-normal py-1 px-2" style="font-size:0.68rem; background: #047857;"><i class="fas fa-terminal mr-1"></i>Tool: ${escapeHtmlCopilot(meta.selected_tool)} (${parseInt(meta.db_records_count || 0, 10)} Data MySQL)</span>` 
                    : '';

                trailContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-7 mb-2">
                            <strong class="text-purple" style="color: #6b21a8;"><i class="fas fa-bullseye mr-1"></i> Fokus Investigasi & Tool Database:</strong>
                            <div class="font-weight-bold text-dark mt-1">${escapeHtmlCopilot(meta.reasoning_focus || '-')}${toolBadge}</div>
                        </div>
                        <div class="col-md-5 mb-2">
                            <strong class="text-purple" style="color: #6b21a8;"><i class="fas fa-lightbulb mr-1"></i> Penalaran Hipotesis:</strong>
                            <div class="text-muted mt-1" style="font-size:0.78rem;">${escapeHtmlCopilot(meta.preliminary_hypothesis || '-')}</div>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top">
                        <strong class="text-dark"><i class="fas fa-tasks mr-1 text-success"></i> Rencana Langkah Audit Multi-Turn (2-Step AI):</strong>
                        <ul class="mb-1 pl-3 mt-1" style="font-size:0.77rem; line-height: 1.5;">${stepsHtml}</ul>
                    </div>
                `;
                trailContainer.classList.remove('d-none');
            } else {
                trailContainer.classList.add('d-none');
            }
        }

        // 1. Verdict Callout Box (Temuan Kritis & Highlight Utama)
        renderVerdictCallout(data.executive_summary || '');

        // 2. Key Stat Counter Cards (Animasi Odometer Angka Kunci)
        renderKeyStatCards(data);

        // 3. Resume Telaah Eksekutif (Narasi Mode)
        const execSummaryEl = document.getElementById('executive-summary-text');
        if (execSummaryEl) {
            execSummaryEl.innerHTML = formatMarkdown(data.executive_summary || 'Resume telaah sedang diproses...');
        }

        // 4. Render Mode Data Tab
        renderExecutiveDataMode(data);

        // Reset display mode to narasi
        currentExecMode = 'narasi';
        document.querySelectorAll('#exec-display-toggle button').forEach((b, idx) => {
            b.classList.toggle('active', idx === 0);
        });
        const narrativeEl = document.getElementById('executive-summary-text');
        const dataEl = document.getElementById('executive-summary-data');
        narrativeEl && narrativeEl.classList.remove('d-none');
        dataEl && dataEl.classList.add('d-none');

        // Ground Truth Warning
        document.getElementById('ground-truth-text').innerHTML = escapeHtmlCopilot(data.ground_truth_warning || '').replace(/\n/g, '<br>');

        // Render Timeline Scene Cards
        const sceneList = document.getElementById('scene-cards-list');
        sceneList.replaceChildren();

        if (Array.isArray(data.scenes)) {
            data.scenes.forEach((sc, idx) => {
                const card = document.createElement('div');
                card.className = `scene-card ${idx === 0 ? 'active' : ''}`;
                card.id = `scene-card-${idx}`;
                card.onclick = () => activateScene(idx, true);

                card.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="font-weight-bold text-dark" style="font-size:0.83rem;">
                            <span class="badge badge-success mr-1" style="background-color: #047857;">${idx + 1}</span> ${sc.title || 'Babak ' + (idx + 1)}
                        </span>
                        <span class="badge badge-light border text-muted" style="font-size:0.7rem;">
                            <i class="fas fa-layer-group text-success mr-1"></i> ${sc.action?.layer_label || 'Layer Spasial'}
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
        const cpclCard = document.getElementById('cpcl-card-container');
        const tbody = document.getElementById('cpcl-table-body');
        tbody.replaceChildren();
        const poktanList = data.recommended_poktan || [];
        document.getElementById('cpcl-count-badge').textContent = `${poktanList.length} Poktan`;

        if (poktanList.length === 0) {
            if (cpclCard) cpclCard.classList.add('d-none');
        } else {
            if (cpclCard) cpclCard.classList.remove('d-none');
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
        }

        // Render Actionable Steps
        const stepsUl = document.getElementById('actionable-steps-list');
        stepsUl.replaceChildren();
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

        // Jika pengguna mengklik manual kartu babak saat suara sedang berputar:
        // Segera alihkan narasi suara & fokus peta ke babak yang diklik tersebut secara instan!
        if (userClicked && isSpeaking) {
            voiceTimers.forEach(t => clearTimeout(t));
            voiceTimers = [];
            playSceneNarrationStep(sceneIdx);
            return;
        }

        currentSceneIndex = sceneIdx;
        const scene = currentAiResult.scenes[sceneIdx];
        const action = scene.action || {};

        // Highlight card aktif
        document.querySelectorAll('.scene-card').forEach((c, i) => {
            c.classList.toggle('active', i === sceneIdx);
        });

        // Update Floating HUD
        const isDataUnavailable = currentAiResult?.is_data_unavailable || (Array.isArray(action.activate_layers) && action.activate_layers.length === 0);
        const hudBadge = isDataUnavailable ? 'Data Belum Tersedia' : `Langkah ${sceneIdx + 1} dari ${currentAiResult.scenes.length}`;
        updateHud(scene.title, action.key_insight || scene.narration_fragment, hudBadge);

        // Update Status di Voice Deck
        const voiceSceneEl = document.getElementById('voice-current-scene');
        if (voiceSceneEl) {
            voiceSceneEl.textContent = isDataUnavailable ? 'Informasi Belum Tercatat di Database' : `Langkah ${sceneIdx + 1}: ${scene.title}`;
        }

        // Eksekusi Peta (FlyTo halus ke pusat koordinat wilayah babak)
        if (action.fly_to) {
            copilotMap.flyTo([action.fly_to.lat, action.fly_to.lng], action.fly_to.zoom || (isDataUnavailable ? 10 : 12), {
                duration: 1.6,
                easeLinearity: 0.25
            });
        }

        // Selalu bersihkan layer tematik babak sebelumnya agar peta tidak saling bertumpuk (anti visual-clutter)
        clearActiveLayers();

        // 1. Jika scene menyorot kecamatan tertentu dan bukan mode data kosong, tampilkan batas hamparan sawah LP2B jika diaktifkan
        if (action.kecamatan && !isDataUnavailable && Array.isArray(action.activate_layers) && (action.activate_layers.includes('lp2b') || action.activate_layers.includes('lbs'))) {
            const kecParam = `kecamatan=${encodeURIComponent(action.kecamatan)}`;
            loadLayerGeojson('lp2b', kecParam, '#16a34a', 0.35);
        }

        // 2. Muat layer tematik spesifik babak
        if (action.activate_layers) {
            action.activate_layers.forEach(layerName => {
                if (layerName === 'spasial_jenis_tanah') {
                    const kecParam = action.kecamatan ? `&kecamatan=${encodeURIComponent(action.kecamatan)}` : '';
                    const sptParams = action.filter_spt ? `spt=${action.filter_spt.join(',')}` : '';
                    loadLayerGeojson('tanah', `${sptParams}${kecParam}`, action.highlight_color || '#E67E22', 0.40);
                } else if (layerName === 'spasial_infrastruktur_irigasi') {
                    const korsdaParam = action.korsda ? `korsda=${action.korsda}` : (action.kecamatan ? `kecamatan=${action.kecamatan}` : 'korsda=BANYUWANGI');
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
                    if (action.kecamatan) {
                        poktanParams = `kecamatan=${encodeURIComponent(action.kecamatan)}`;
                    } else if (currentAiResult && Array.isArray(currentAiResult.recommended_poktan) && currentAiResult.recommended_poktan.length > 0) {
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

                        // Auto-open popup jika poktan ini cocok dengan kecamatan babak aktif
                        const activeScene = currentAiResult?.scenes?.[currentSceneIndex];
                        const activeKec = (activeScene?.action?.kecamatan || '').toLowerCase();
                        if (p.layer === 'poktan' && activeKec && (p.kecamatan || '').toLowerCase() === activeKec) {
                            setTimeout(() => {
                                if (lyr && lyr.openPopup) lyr.openPopup();
                            }, 700);
                        }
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
    let cachedBestVoice = null;
    let voiceKeepAliveInterval = null;

    function initVoiceEngine() {
        if (!('speechSynthesis' in window)) return;

        if (window.speechSynthesis.onvoiceschanged !== undefined) {
            window.speechSynthesis.onvoiceschanged = function () {
                refreshBestVoice();
            };
        }
        refreshBestVoice();
    }

    function refreshBestVoice() {
        cachedBestVoice = getBestIndonesianVoice();
        if (cachedBestVoice) {
            const badge = document.getElementById('voice-badge');
            if (badge) {
                let displayName = cachedBestVoice.name || 'Suara Alami';
                const lower = displayName.toLowerCase();
                if (lower.includes('google')) {
                    displayName = 'Google Natural';
                } else if (lower.includes('gadis')) {
                    displayName = 'MS Gadis Natural';
                } else if (lower.includes('natural')) {
                    displayName = 'Neural Natural';
                } else if (lower.includes('siri')) {
                    displayName = 'Apple Siri';
                } else if (lower.includes('damayanti') && lower.includes('enhanced')) {
                    displayName = 'Damayanti Enhanced';
                } else if (lower.includes('damayanti')) {
                    displayName = 'Damayanti Standard';
                }
                badge.textContent = displayName;
            }
        }
    }

    /**
     * Memilih Voice Bahasa Indonesia terbaik & paling halus.
     * Mencegah browser jatuh ke suara robotik/kaku bawaan lokal (seperti Damayanti Compact).
     */
    function getBestIndonesianVoice() {
        if (!('speechSynthesis' in window)) return null;
        const voices = window.speechSynthesis.getVoices();
        if (!voices || voices.length === 0) return null;

        const idVoices = voices.filter(v => {
            const lang = (v.lang || '').toLowerCase().replace('_', '-');
            const name = (v.name || '').toLowerCase();
            return lang.startsWith('id') || name.includes('indonesia');
        });

        if (idVoices.length === 0) return null;

        // Berikan skor untuk memilih suara wanita halus & natural AI terlebih dahulu
        idVoices.sort((a, b) => {
            const scoreVoice = (v) => {
                let score = 0;
                const name = (v.name || '').toLowerCase();
                const isLocal = v.localService === true;

                // 1. Suara Natural / Neural (Microsoft Edge Online Natural: Gadis) -> Sangat manusiawi & lembut
                if (name.includes('natural') || name.includes('neural')) score += 120;
                if (name.includes('gadis')) score += 100;

                // 2. Google Bahasa Indonesia (Chrome) -> Suara lembut, bersahabat, stabil
                if (name.includes('google')) score += 90;

                // 3. Apple Siri Indonesian (macOS / iOS)
                if (name.includes('siri')) score += 70;

                // 4. Remote / Cloud TTS (!localService) -> hampir pasti neural model AI
                if (!isLocal) score += 50;

                // 5. Apple Enhanced / Premium voice
                if (name.includes('enhanced') || name.includes('premium')) score += 40;

                // 6. Penalti keras untuk suara robot offline jadul (Damayanti compact macOS / SAPI offline)
                // Ini biang keladi suara kaku seperti robot pada macOS jika terpilih membabi buta
                if (name.includes('damayanti') && !name.includes('enhanced')) score -= 60;
                if (name.includes('compact')) score -= 70;
                if (name.includes('andika') && isLocal) score -= 50;

                return score;
            };

            return scoreVoice(b) - scoreVoice(a);
        });

        return idVoices[0];
    }

    /**
     * Normalisasi teks naskah untuk Text-to-Speech agar artikulasinya halus,
     * tidak mengeja huruf satu per satu (akronim), angka desimal dibaca luwes,
     * serta tanda hubung tidak memicu jeda patah-patah.
     */
    function cleanScriptForSpeech(text) {
        if (!text) return '';
        let cleaned = String(text);

        // 1. Bersihkan formatting markdown jika ada
        cleaned = cleaned.replace(/[*_#`~\[\]]/g, ' ');

        // 2. Ubah akronim ALL-CAPS menjadi kata normal agar dibaca utuh bukan dieja (misal: "RUBUHA" -> "Rubuha")
        cleaned = cleaned.replace(/\bSINORMATANI\b/gi, 'sinormatani');
        cleaned = cleaned.replace(/\bSIMLUHTAN\b/gi, 'simluhtan');
        cleaned = cleaned.replace(/\bRUBUHA\b/g, 'Rubuha');
        cleaned = cleaned.replace(/\bALSINTAN\b/g, 'Alsintan');
        cleaned = cleaned.replace(/\bGAPOKTAN\b/g, 'Gapoktan');
        cleaned = cleaned.replace(/\bPOKTAN\b/g, 'Poktan');
        cleaned = cleaned.replace(/\bKORSDA\b/g, 'Korsda');
        cleaned = cleaned.replace(/\bUPJA\b/g, 'Upja');

        // 3. Beri jeda spasi terurai untuk singkatan resmi agar dieja teratur dan luwes
        cleaned = cleaned.replace(/\bLTT\b/g, 'L T T');
        cleaned = cleaned.replace(/\bLP2B\b/g, 'L P dua B');
        cleaned = cleaned.replace(/\bLBS\b/g, 'L B S');
        cleaned = cleaned.replace(/\bSPT\b/g, 'S P T');
        cleaned = cleaned.replace(/\bBPP\b/g, 'B P P');
        cleaned = cleaned.replace(/\bPPL\b/g, 'P P L');
        cleaned = cleaned.replace(/\bDTSEN\b/g, 'D T S E N');
        cleaned = cleaned.replace(/\bEWS\b/g, 'E W S');
        cleaned = cleaned.replace(/\bAPBD\b/g, 'A P B D');
        cleaned = cleaned.replace(/\be-?RDKK\b/gi, 'e R D K K');
        cleaned = cleaned.replace(/\be-?VerVal\b/gi, 'e VerVal');
        cleaned = cleaned.replace(/\bi-?Pubers\b/gi, 'i-Pubers');
        cleaned = cleaned.replace(/\bPIHC\b/gi, 'P I H C');
        cleaned = cleaned.replace(/\bNIK\b/gi, 'N I K');

        // 4. Ubah angka desimal berkoma menjadi kata "koma" yang alami (misal: 248,55 -> 248 koma 5)
        cleaned = cleaned.replace(/(\d+),(\d{2,})/g, function (m, intPart, decPart) {
            return intPart + ' koma ' + decPart.charAt(0);
        });
        cleaned = cleaned.replace(/(\d+),(\d)/g, '$1 koma $2');

        // 5. Hilangkan titik ribuan pada angka agar tidak dibaca sebagai "titik" oleh mesin sintesis (misal: 2.530 -> 2530)
        cleaned = cleaned.replace(/(\d+)\.(\d{3})/g, '$1$2');

        // 6. Rapikan istilah asing / tanda hubung yang membuat intonasi patah-patah
        cleaned = cleaned.replace(/Difference-in-Differences/gi, 'Difference in Differences');
        cleaned = cleaned.replace(/bio-kontrol/gi, 'biokontrol');
        cleaned = cleaned.replace(/\bblindspot\b/gi, 'titik buta');
        cleaned = cleaned.replace(/ASABE\s+EP496/gi, 'ASABE E P 496');

        // 7. Normalisasi spasi berlebih
        cleaned = cleaned.replace(/\s+/g, ' ').trim();

        return cleaned;
    }

    let activeVoiceSceneIndex = 0;
    let isVoicePaused = false;

    function startVoiceNarration(fullScript, scenes = []) {
        if (!('speechSynthesis' in window)) {
            console.warn('Browser tidak mendukung Speech Synthesis.');
            return;
        }

        stopVoicePlayback();

        const deck = document.getElementById('voice-deck');
        if (deck) deck.style.display = 'block';
        document.getElementById('voice-status-text').textContent = 'Narasi Suara AI Sedang Berjalan...';
        document.getElementById('voice-play-icon').className = 'fas fa-pause';

        isSpeaking = true;
        isVoicePaused = false;

        // Keep-alive timer untuk mencegah bug Chrome 15-detik cut off
        if (voiceKeepAliveInterval) clearInterval(voiceKeepAliveInterval);
        voiceKeepAliveInterval = setInterval(() => {
            if (!window.speechSynthesis.speaking) {
                clearInterval(voiceKeepAliveInterval);
            } else if (!window.speechSynthesis.paused) {
                window.speechSynthesis.pause();
                window.speechSynthesis.resume();
            }
        }, 9000);

        if (scenes && scenes.length > 0) {
            playSceneNarrationStep(0);
        } else {
            playSingleUtterance(fullScript);
        }
    }

    /**
     * Mesin Narasi Berantai (Event-Driven Chained Sequential Playback)
     * Menjamin 100% presisi milidetik antara suara AI dan pergerakan kamera / highlight layer peta.
     * Babak berikutnya HANYA dipicu saat suara babak sebelumnya selesai berbicara.
     */
    function playSceneNarrationStep(sceneIdx) {
        if (!isSpeaking) return;
        if (!currentAiResult || !currentAiResult.scenes || sceneIdx >= currentAiResult.scenes.length) {
            finishVoiceNarration();
            return;
        }

        activeVoiceSceneIndex = sceneIdx;
        const scene = currentAiResult.scenes[sceneIdx];
        const totalScenes = currentAiResult.scenes.length;

        // 1. Sinkronisasi Kamera & Peta Leaflet TEPAT saat narasi babak ini dimulai
        activateScene(sceneIdx, false);

        // 2. Update UI status narasi
        const voiceStatusEl = document.getElementById('voice-status-text');
        if (voiceStatusEl) {
            voiceStatusEl.textContent = `Membacakan Babak ${sceneIdx + 1} dari ${totalScenes}: ${scene.title}...`;
        }
        const progressPct = Math.round(((sceneIdx + 1) / totalScenes) * 100);
        const progressBarEl = document.getElementById('voice-progress-bar');
        if (progressBarEl) progressBarEl.style.width = `${progressPct}%`;

        // 3. Siapkan naskah narasi babak ini
        let sceneNarration = scene.narration_fragment || scene.action?.key_insight || scene.title;
        const spokenText = cleanScriptForSpeech(sceneNarration);

        // Hentikan ujaran yang mungkin masih menggantung
        window.speechSynthesis.cancel();

        currentSpeechUtterance = new SpeechSynthesisUtterance(spokenText);
        currentSpeechUtterance.lang = 'id-ID';
        currentSpeechUtterance.rate = 0.98; // Natural, tenang, elegan
        currentSpeechUtterance.pitch = 1.02; // Ramah dan jelas

        if (!cachedBestVoice) refreshBestVoice();
        if (cachedBestVoice) currentSpeechUtterance.voice = cachedBestVoice;

        currentSpeechUtterance.onend = function () {
            if (!isSpeaking) return;
            // Jeda alami antar babak (450ms) agar transisi napas dan kamera mengalir manusiawi
            const t = setTimeout(() => {
                if (isSpeaking) {
                    playSceneNarrationStep(sceneIdx + 1);
                }
            }, 450);
            voiceTimers.push(t);
        };

        currentSpeechUtterance.onerror = function (e) {
            console.warn('Speech synthesis error on scene ' + sceneIdx, e);
            if (isSpeaking && sceneIdx + 1 < totalScenes) {
                playSceneNarrationStep(sceneIdx + 1);
            } else {
                finishVoiceNarration();
            }
        };

        window.speechSynthesis.speak(currentSpeechUtterance);
    }

    function finishVoiceNarration() {
        if (voiceKeepAliveInterval) {
            clearInterval(voiceKeepAliveInterval);
            voiceKeepAliveInterval = null;
        }
        isSpeaking = false;
        isVoicePaused = false;
        const statusEl = document.getElementById('voice-status-text');
        if (statusEl) statusEl.textContent = 'Narasi Suara Selesai.';
        const playIcon = document.getElementById('voice-play-icon');
        if (playIcon) playIcon.className = 'fas fa-play';
        const progressBar = document.getElementById('voice-progress-bar');
        if (progressBar) progressBar.style.width = '100%';
    }

    function playSingleUtterance(fullScript) {
        const spokenText = cleanScriptForSpeech(fullScript);
        currentSpeechUtterance = new SpeechSynthesisUtterance(spokenText);
        currentSpeechUtterance.lang = 'id-ID';
        currentSpeechUtterance.rate = 0.98;
        currentSpeechUtterance.pitch = 1.02;
        if (!cachedBestVoice) refreshBestVoice();
        if (cachedBestVoice) currentSpeechUtterance.voice = cachedBestVoice;

        currentSpeechUtterance.onend = finishVoiceNarration;
        currentSpeechUtterance.onerror = finishVoiceNarration;
        window.speechSynthesis.speak(currentSpeechUtterance);
    }

    function toggleVoicePlayback() {
        if (!('speechSynthesis' in window)) return;

        if (isSpeaking) {
            if (window.speechSynthesis.paused) {
                window.speechSynthesis.resume();
                isVoicePaused = false;
                document.getElementById('voice-play-icon').className = 'fas fa-pause';
                document.getElementById('voice-status-text').textContent = 'Narasi Suara AI Dilanjutkan...';
            } else {
                window.speechSynthesis.pause();
                isVoicePaused = true;
                document.getElementById('voice-play-icon').className = 'fas fa-play';
                document.getElementById('voice-status-text').textContent = 'Narasi Suara Dijeda (Paused)';
            }
        } else if (currentAiResult) {
            isSpeaking = true;
            isVoicePaused = false;
            document.getElementById('voice-deck').style.display = 'block';
            document.getElementById('voice-play-icon').className = 'fas fa-pause';
            playSceneNarrationStep(currentSceneIndex || 0);
        }
    }

    function stopVoicePlayback() {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
        if (voiceKeepAliveInterval) {
            clearInterval(voiceKeepAliveInterval);
            voiceKeepAliveInterval = null;
        }
        voiceTimers.forEach(t => clearTimeout(t));
        voiceTimers = [];
        isSpeaking = false;
        isVoicePaused = false;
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

    // =========================================================================
    // FITUR SIMULATOR KEBIJAKAN WHAT-IF INTERAKTIF (FASE 1)
    // =========================================================================
    let currentScenarioType = 'ALSINTAN_RELOCATION';
    let activeSimulationResult = null;

    function openWhatIfDrawer() {
        const backdrop = document.getElementById('whatif-backdrop');
        const drawer = document.getElementById('whatif-drawer');
        if (backdrop) backdrop.classList.add('show');
        if (drawer) {
            drawer.classList.add('show');
            drawer.setAttribute('aria-hidden', 'false');
        }
    }

    function closeWhatIfDrawer() {
        const backdrop = document.getElementById('whatif-backdrop');
        const drawer = document.getElementById('whatif-drawer');
        if (backdrop) backdrop.classList.remove('show');
        if (drawer) {
            drawer.classList.remove('show');
            drawer.setAttribute('aria-hidden', 'true');
        }
    }

    // Support close on ESC key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const drawer = document.getElementById('whatif-drawer');
            if (drawer && drawer.classList.contains('show')) {
                closeWhatIfDrawer();
            }
        }
    });

    function switchWhatIfScenario(scenarioType) {
        currentScenarioType = scenarioType;

        // Toggle buttons
        const btnAlsintan = document.getElementById('tab-btn-alsintan');
        const btnRubuha = document.getElementById('tab-btn-rubuha');
        const btnGini = document.getElementById('tab-btn-gini');
        if (btnAlsintan) btnAlsintan.classList.toggle('active', scenarioType === 'ALSINTAN_RELOCATION');
        if (btnRubuha) btnRubuha.classList.toggle('active', scenarioType === 'RUBUHA_INTERVENTION');
        if (btnGini) btnGini.classList.toggle('active', scenarioType === 'GINI_EQUALITY');

        // Toggle panes
        const paneAlsintan = document.getElementById('pane-scenario-alsintan');
        const paneRubuha = document.getElementById('pane-scenario-rubuha');
        const paneGini = document.getElementById('pane-scenario-gini');
        if (paneAlsintan) paneAlsintan.classList.toggle('d-none', scenarioType !== 'ALSINTAN_RELOCATION');
        if (paneRubuha) paneRubuha.classList.toggle('d-none', scenarioType !== 'RUBUHA_INTERVENTION');
        if (paneGini) paneGini.classList.toggle('d-none', scenarioType !== 'GINI_EQUALITY');
    }

    function updateAlsintanSliders() {
        const unitsEl = document.getElementById('slider-alsintan-units');
        const daysEl = document.getElementById('slider-alsintan-days');
        const badgeUnits = document.getElementById('badge-alsintan-units');
        const badgeDays = document.getElementById('badge-alsintan-days');
        if (unitsEl && badgeUnits) badgeUnits.textContent = unitsEl.value + ' Unit';
        if (daysEl && badgeDays) badgeDays.textContent = daysEl.value + ' Hari';
    }

    function updateRubuhaSliders() {
        const unitsEl = document.getElementById('slider-rubuha-units');
        const badgeUnits = document.getElementById('badge-rubuha-units');
        if (unitsEl && badgeUnits) badgeUnits.textContent = unitsEl.value + ' Unit';
    }

    function updateGiniSliders() {
        const capEl = document.getElementById('slider-gini-cap');
        const povertyEl = document.getElementById('slider-gini-poverty');
        const badgeCap = document.getElementById('badge-gini-cap');
        const badgePoverty = document.getElementById('badge-gini-poverty');
        if (capEl && badgeCap) badgeCap.textContent = 'Maks ' + capEl.value + ' Kali';
        if (povertyEl && badgePoverty) badgePoverty.textContent = povertyEl.value + '%';
    }

    async function runWhatIfSimulation() {
        const btn = document.getElementById('btn-run-simulation');
        const loading = document.getElementById('sim-loading');
        const resBox = document.getElementById('sim-result-box');

        if (btn) btn.disabled = true;
        if (loading) loading.classList.remove('d-none');
        if (resBox) resBox.classList.add('d-none');

        let payload = {
            scenario_type: currentScenarioType,
        };

        if (currentScenarioType === 'ALSINTAN_RELOCATION') {
            payload.from_district = document.getElementById('sim-alsintan-from')?.value || 'Wongsorejo';
            payload.to_district = document.getElementById('sim-alsintan-to')?.value || 'Singojuruh';
            payload.units = document.getElementById('slider-alsintan-units')?.value || 15;
            payload.duration_days = document.getElementById('slider-alsintan-days')?.value || 14;
        } else if (currentScenarioType === 'RUBUHA_INTERVENTION') {
            payload.target_district = document.getElementById('sim-rubuha-target')?.value || 'Songgon';
            payload.units = document.getElementById('slider-rubuha-units')?.value || 30;
        } else if (currentScenarioType === 'GINI_EQUALITY') {
            payload.cap_max_aid = document.getElementById('slider-gini-cap')?.value || 2;
            payload.poverty_pct = document.getElementById('slider-gini-poverty')?.value || 50;
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch("{{ route('dashboard.ai-copilot.simulate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                let errText = 'HTTP ' + response.status;
                try {
                    const errJson = await response.json();
                    if (errJson && errJson.message) errText = errJson.message;
                } catch(e) {}
                throw new Error(errText);
            }

            const json = await response.json();
            if (btn) btn.disabled = false;
            if (loading) loading.classList.add('d-none');

            if (json.success && json.data) {
                renderSimulationResult(json.data);
            } else {
                alert('Gagal memproses simulasi: ' + (json.message || 'Terjadi kesalahan sistem.'));
            }
        } catch (err) {
            if (btn) btn.disabled = false;
            if (loading) loading.classList.add('d-none');
            console.error('Simulation error:', err);
            alert('Koneksi simulasi gagal: ' + err.message);
        }
    }

    function renderSimulationResult(data) {
        activeSimulationResult = data;
        const resBox = document.getElementById('sim-result-box');
        if (resBox) resBox.classList.remove('d-none');

        const titleEl = document.getElementById('sim-result-title');
        const voiceEl = document.getElementById('sim-voice-text');
        if (titleEl) titleEl.textContent = data.title || 'Hasil Analisis Kebijakan Preskriptif';
        if (voiceEl) voiceEl.textContent = '“' + (data.voice_script || '') + '”';

        // Render Matriks Komparasi Baseline vs Simulasi
        const grid = document.getElementById('sim-metric-grid');
        if (grid) {
            grid.replaceChildren();

            const baselineBox = document.createElement('div');
            baselineBox.className = 'metric-box-baseline';
            let baseHtml = `<div class="font-weight-bold text-danger mb-2" style="font-size:0.8rem;"><i class="fas fa-history mr-1"></i> STATUS QUO / SEBELUM:</div>`;
            if (data.baseline && typeof data.baseline === 'object') {
                for (const [k, v] of Object.entries(data.baseline)) {
                    const label = k.replace(/_/g, ' ').toUpperCase();
                    baseHtml += `<div class="mb-2"><span class="text-muted" style="font-size:0.68rem;">${label}</span><div class="font-weight-bold text-dark" style="font-size:0.77rem;">${v}</div></div>`;
                }
            }
            baselineBox.innerHTML = baseHtml;
            grid.appendChild(baselineBox);

            const simBox = document.createElement('div');
            simBox.className = 'metric-box-simulated';
            let simHtml = `<div class="font-weight-bold text-success mb-2" style="font-size:0.8rem;"><i class="fas fa-check-circle mr-1"></i> HASIL INTERVENSI:</div>`;
            if (data.simulated && typeof data.simulated === 'object') {
                for (const [k, v] of Object.entries(data.simulated)) {
                    const label = k.replace(/_/g, ' ').toUpperCase();
                    simHtml += `<div class="mb-2"><span class="text-muted" style="font-size:0.68rem;">${label}</span><div class="font-weight-bold text-success" style="font-size:0.77rem;">${v}</div></div>`;
                }
            }
            simBox.innerHTML = simHtml;
            grid.appendChild(simBox);
        }

        // Otomatis putar suara AI bernada halus
        if (voiceAutoEnabled && data.voice_script) {
            startVoiceNarration(data.voice_script, data.scenes || []);
        }

        // Smooth scroll ke box hasil di dalam drawer
        if (resBox) {
            resBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function replaySimulationVoice() {
        if (activeSimulationResult && activeSimulationResult.voice_script) {
            startVoiceNarration(activeSimulationResult.voice_script, activeSimulationResult.scenes || []);
        }
    }

    function applySimulationToWorkspace() {
        if (!activeSimulationResult) return;

        // Adaptasikan format data simulasi agar selaras dengan tampilan utama copilot
        const mappedData = {
            title: activeSimulationResult.title,
            commodity: 'Padi / Preskriptif',
            target_period: 'Musim Tanam 2026',
            source: 'simulation',
            executive_summary: `### Hasil Simulasi Kebijakan Preskriptif: ${activeSimulationResult.title}\n\n${activeSimulationResult.voice_script}\n\n**Intervensi Kebijakan Terpilih:** Model matematis mengindikasikan bahwa intervensi ini memberikan efisiensi optimal pada rasio beban mesin dan perlindungan produksi pangan di Kabupaten Banyuwangi.`,
            ground_truth_warning: 'Data rekomendasi ini dihitung secara preskriptif melalui model simulasi What-If Spasial berbasis audit DTSEN, kapasitas mekanisasi ASABE, dan sebaran OPT.',
            scenes: activeSimulationResult.scenes || [],
            recommended_poktan: activeSimulationResult.recommended_poktan || [],
            voice_script: activeSimulationResult.voice_script,
            actionable_steps: [
                'Terbitkan Surat Perintah Tugas (SPT) mobilisasi Brigade Alsintan / alokasi RUBUHA Dinas Pertanian.',
                'Lakukan verifikasi CPCL faktual bersama Mantri Tani dan PPL wilayah sasaran.',
                'Sinkronisasikan realokasi dengan kalender tanam terpadu (KATAM) dan ketersediaan air KORSDA.'
            ]
        };

        renderCopilotResult(mappedData);
        closeWhatIfDrawer();

        alert('✅ Skenario simulasi berhasil divisualisasikan pada peta spasial dan daftar Calon Poktan (tanpa mengubah database).');
    }

    function printSimulationMemo() {
        if (!activeSimulationResult) {
            alert('Silakan jalankan simulasi terlebih dahulu.');
            return;
        }

        const res = activeSimulationResult;
        const w = window.open('', '_blank');
        if (!w) {
            alert('Popup window diblokir oleh browser. Harap izinkan popup untuk mencetak Nota Dinas.');
            return;
        }

        let baselineRows = '';
        if (res.baseline) {
            for (const [k, v] of Object.entries(res.baseline)) {
                baselineRows += `<tr><td style="padding:6px 10px; border:1px solid #ddd; font-weight:600;">${k.replace(/_/g, ' ').toUpperCase()}</td><td style="padding:6px 10px; border:1px solid #ddd; color:#b91c1c;">${v}</td></tr>`;
            }
        }

        let simRows = '';
        if (res.simulated) {
            for (const [k, v] of Object.entries(res.simulated)) {
                simRows += `<tr><td style="padding:6px 10px; border:1px solid #ddd; font-weight:600;">${k.replace(/_/g, ' ').toUpperCase()}</td><td style="padding:6px 10px; border:1px solid #ddd; color:#15803d; font-weight:bold;">${v}</td></tr>`;
            }
        }

        let poktanRows = '';
        if (Array.isArray(res.recommended_poktan) && res.recommended_poktan.length > 0) {
            res.recommended_poktan.forEach((p, i) => {
                poktanRows += `<tr>
                    <td style="padding:5px 8px; border:1px solid #ddd; text-align:center;">${i + 1}</td>
                    <td style="padding:5px 8px; border:1px solid #ddd; font-weight:bold;">${p.nama_poktan}</td>
                    <td style="padding:5px 8px; border:1px solid #ddd;">${p.desa}, ${p.kecamatan}</td>
                    <td style="padding:5px 8px; border:1px solid #ddd; text-align:center;">${p.total_petani} org / ${p.luas_lahan_ha} Ha</td>
                    <td style="padding:5px 8px; border:1px solid #ddd; text-align:center; font-weight:bold; color:#15803d;">${p.skor_kelayakan || 85}/100</td>
                </tr>`;
            });
        }

        const html = `
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Nota Dinas Kebijakan - ${res.title}</title>
            <style>
                body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; margin: 40px; color: #111; }
                .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 20px; }
                .header h3 { margin: 0; font-size: 14pt; font-weight: bold; text-transform: uppercase; }
                .header h2 { margin: 2px 0; font-size: 16pt; font-weight: bold; }
                .header p { margin: 0; font-size: 10pt; font-style: italic; }
                .memo-meta { margin-bottom: 20px; }
                .memo-meta table { width: 100%; border: none; font-size: 11pt; }
                .memo-meta td { padding: 3px 0; }
                table.data-table { width: 100%; border-collapse: collapse; margin: 12px 0 20px 0; font-size: 10pt; }
                table.data-table th { background: #f3f4f6; border: 1px solid #999; padding: 6px; text-align: left; }
                .sign-box { margin-top: 40px; float: right; width: 260px; text-align: center; }
            </style>
        </head>
        <body>
            <div class="header">
                <h3>PEMERINTAH KABUPATEN BANYUWANGI</h3>
                <h2>DINAS PERTANIAN DAN PANGAN</h2>
                <p>Jl. Jaksa Agung Suprapto No. 71, Penganjuran, Kec. Banyuwangi, Kabupaten Banyuwangi, Jawa Timur 68416</p>
            </div>

            <div class="memo-meta">
                <center><b><u>NOTA DINAS TELAAH KEBIJAKAN PRESKRIPTIF</u></b><br>Nomor: 520 / SDSS-AI / ${new Date().getFullYear()}</center>
                <br>
                <table>
                    <tr><td width="15%"><b>Kepada Yth.</b></td><td width="3%">:</td><td>Kepala Dinas Pertanian dan Pangan Kabupaten Banyuwangi</td></tr>
                    <tr><td><b>Dari</b></td><td>:</td><td>Tim Analisis Spasial &amp; Kecerdasan Buatan (SINORMATANI SDSS)</td></tr>
                    <tr><td><b>Tanggal</b></td><td>:</td><td>${new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}</td></tr>
                    <tr><td><b>Perihal</b></td><td>:</td><td><b>${res.title}</b></td></tr>
                </table>
            </div>

            <hr style="border: 0.5px solid #000; margin: 15px 0;">

            <p><b>I. RESUME HASIL SIMULASI PREVENTIF &amp; PRESKRIPTIF</b></p>
            <p style="text-align: justify; text-indent: 30px;">
                ${res.voice_script}
            </p>

            <p><b>II. MATRIKS KOMPARASI SEBELUM DAN SESUDAH INTERVENSI</b></p>
            <div style="display: flex; gap: 20px;">
                <div style="flex: 1;">
                    <p style="margin: 4px 0; font-weight: bold; color: #b91c1c;">A. Kondisi Eksisting (Status Quo)</p>
                    <table class="data-table">
                        <thead><tr><th>Indikator</th><th>Kondisi Awal</th></tr></thead>
                        <tbody>${baselineRows}</tbody>
                    </table>
                </div>
                <div style="flex: 1;">
                    <p style="margin: 4px 0; font-weight: bold; color: #15803d;">B. Proyeksi Hasil Intervensi</p>
                    <table class="data-table">
                        <thead><tr><th>Indikator</th><th>Target Hasil</th></tr></thead>
                        <tbody>${simRows}</tbody>
                    </table>
                </div>
            </div>

            ${poktanRows ? `
            <p><b>III. DAFTAR CALON KELOMPOK TANI PENERIMA MANFAAT (CPCL AFIRMASI DTSEN)</b></p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th>Nama Kelompok Tani</th>
                        <th>Desa &amp; Kecamatan</th>
                        <th style="text-align: center;">Anggota / Luas</th>
                        <th style="text-align: center;">Skor Kelayakan</th>
                    </tr>
                </thead>
                <tbody>${poktanRows}</tbody>
            </table>
            ` : ''}

            <p><b>IV. REKOMENDASI TINDAK LANJUT</b></p>
            <ol>
                <li>Menerbitkan Surat Perintah Tugas (SPT) realokasi/penempatan brigade alat mesin pertanian atau unit bio-kontrol.</li>
                <li>Menugaskan PPL dan Mantri Tani di wilayah sasaran untuk mengawal teknis pemanfaatan secara intensif.</li>
                <li>Melakukan pelaporan hasil pelaksanaan melalui Modul Luas Tambah Tanam (LTT) dan validasi citra Sentinel-2.</li>
            </ol>

            <div class="sign-box">
                <p>Banyuwangi, ${new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}<br><b>Koordinator SDSS Pertanian,</b></p>
                <br><br><br>
                <p><u><b>TIM KAJIAN KEBIJAKAN SPASIAL</b></u><br>NIP. 19850714 201001 1 012</p>
            </div>
        </body>
        </html>
        `;

        w.document.write(html);
        w.document.close();
        setTimeout(() => {
            w.print();
        }, 500);
    }
</script>
@endpush
