<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SINORMATANI - Sistem Informasi Monitoring Bantuan Pertanian Banyuwangi</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Leaflet CSS for Web GIS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --gov-dark: #0b2917;             /* Hijau tua solid utama (header, hero, & footer) */
            --gov-green-primary: #15803d;    /* Hijau dinas / emerald */
            --gov-green-accent: #16a34a;     /* Hijau tombol tindakan */
            --gov-green-light: #22c55e;      /* Hijau muda outline */
            --gov-green-soft: #dcfce7;       /* Lingkaran hijau muda */
            --gov-green-border: #86efac;     /* Border hijau muda */
            --gov-gold: #facc15;             /* Kuning emas */
            
            /* Palet Warna Soft Grey & Soft Sage Green yang Berdimensi & Tegas */
            --bg-soft-grey: #EAEFEA;         /* Soft Grey bernuansa hijau terang (#EAEFEA) untuk Alur & Galeri */
            --bg-soft-sage: #D4E0D7;         /* Soft Sage Green yang lebih hidup (#D4E0D7) untuk Peta GIS & Testimoni */
            --bg-pure-white: #FFFFFF;        /* Putih bersih untuk kartu-kartu mengambang */
            
            --gov-card-border: #dbe4dc;
            --gov-text-dark: #0f172a;        /* Hitam slate pekat untuk kontras tajam */
            --gov-text-muted: #334155;       /* Slate gelap nyaman dibaca */
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-soft-grey);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            letter-spacing: -0.01em;
        }

        /* -------------------------------------------------------------
           1. HEADER NAVIGASI (Baris tunggal hijau tua solid)
        ------------------------------------------------------------- */
        .header-solid-dark {
            background-color: var(--gov-dark);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 1050;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
        }

        .header-brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .header-logo-bwi {
            height: 42px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25));
        }

        .header-logo-sinorma {
            height: 34px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25));
        }

        .header-brand-divider {
            width: 1.5px;
            height: 32px;
            background-color: rgba(255, 255, 255, 0.2);
        }

        .header-brand-text {
            line-height: 1.2;
        }

        .header-brand-title {
            font-size: 0.85rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.5px;
            margin: 0;
            text-transform: uppercase;
        }

        .header-brand-sub {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--gov-gold);
            margin: 0;
            letter-spacing: 0.4px;
        }

        /* Tombol Navigasi Kanan */
        .btn-nav-outline-green {
            background-color: transparent;
            border: 2px solid #4ade80;
            color: #4ade80;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 8px 18px;
            border-radius: 9999px;
            transition: all 0.25s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-nav-outline-green:hover {
            background-color: rgba(74, 222, 128, 0.15);
            color: #ffffff;
            border-color: #86efac;
            transform: translateY(-1px);
        }

        .btn-nav-solid-green {
            background-color: var(--gov-green-accent);
            border: 2px solid var(--gov-green-accent);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 8px 22px;
            border-radius: 9999px;
            transition: all 0.25s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.35);
        }

        .btn-nav-solid-green:hover {
            background-color: #15803d;
            border-color: #15803d;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.45);
        }

        /* -------------------------------------------------------------
           2. HERO SECTION (Latar Belakang Hijau Tua Solid + Overlay Geometris)
        ------------------------------------------------------------- */
        .hero-section-geo {
            background-color: var(--gov-dark);
            background-image: 
                radial-gradient(circle at 18% 22%, rgba(16, 185, 129, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 82% 78%, rgba(13, 148, 136, 0.20) 0%, transparent 50%),
                linear-gradient(180deg, #071e11 0%, #0b2917 50%, #071f12 100%);
            position: relative;
            overflow: hidden;
            padding-top: 75px;
            padding-bottom: 95px; /* Area hijau tua solid di bawah kartu sebelum transisi ke konten bawah */
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .hero-geo-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .hero-content-wrapper {
            position: relative;
            z-index: 5;
        }

        .hero-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: #f0fdf4;
            padding: 7px 18px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .hero-main-title {
            font-size: 2.75rem;
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -0.025em;
            color: #ffffff;
            margin-bottom: 18px;
            max-width: 960px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-main-title .highlight-yellow {
            color: var(--gov-gold);
            text-shadow: 0 2px 10px rgba(250, 204, 21, 0.25);
        }

        .hero-description {
            font-size: 1.08rem;
            color: #f1f5f9;
            max-width: 800px;
            margin: 0 auto 40px auto;
            line-height: 1.65;
            font-weight: 400;
        }

        /* Dua Kartu Putih Bersih Mengambang di Bagian Bawah Hero Section */
        .gateway-card-floating {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 18px 40px -10px rgba(0, 0, 0, 0.35);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            text-align: left;
            padding: 36px 32px;
        }

        .gateway-card-floating:hover {
            transform: translateY(-6px);
            box-shadow: 0 26px 50px -12px rgba(0, 0, 0, 0.45);
        }

        .gateway-icon-box {
            width: 70px;
            height: 70px;
            border-radius: 18px;
            background: #ecfdf5;
            color: var(--gov-green-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 22px;
            border: 1px solid #a7f3d0;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.12);
        }

        .gateway-title-black {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
            letter-spacing: -0.015em;
        }

        .gateway-desc-black {
            font-size: 0.94rem;
            color: #334155;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        .gateway-bullet-list {
            list-style: none;
            padding: 0;
            margin: 0 0 28px 0;
            flex-grow: 1;
        }

        .gateway-bullet-list li {
            font-size: 0.88rem;
            color: #1e293b;
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            line-height: 1.48;
        }

        .gateway-bullet-list li i {
            margin-top: 3px;
            color: var(--gov-green-accent);
            font-size: 15px;
            flex-shrink: 0;
        }

        .btn-action-green {
            background-color: var(--gov-green-accent);
            border: 2px solid var(--gov-green-accent);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 13px 20px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s ease;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.3);
        }

        .btn-action-green:hover {
            background-color: #15803d;
            border-color: #15803d;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.4);
        }

        .btn-qr-scan-subtle {
            background: #f8fafc;
            color: #334155;
            font-size: 0.84rem;
            font-weight: 600;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 9px;
            width: 100%;
            margin-top: 10px;
            transition: all 0.2s ease;
        }

        .btn-qr-scan-subtle:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Centerpiece Card & Centralized CTA Styles */
        .gateway-card-centerpiece {
            border-radius: 24px;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.45), 0 10px 25px -5px rgba(0, 0, 0, 0.2);
            padding: 42px 40px;
            transition: all 0.35s ease;
        }

        .gateway-card-centerpiece:hover {
            transform: translateY(-4px);
            box-shadow: 0 32px 70px -15px rgba(0, 0, 0, 0.55);
        }

        @media (max-width: 768px) {
            .gateway-card-centerpiece {
                padding: 26px 20px;
                border-radius: 20px;
            }
        }

        .badge-portal-pill {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.6px;
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-block;
        }

        .feature-highlight-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 16px;
            transition: all 0.25s ease;
        }

        .feature-highlight-box:hover {
            background: #f0fdf4;
            border-color: #a7f3d0;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.1);
        }

        .feature-icon-title {
            font-size: 0.94rem;
            color: #0f172a;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
        }

        .text-emerald {
            color: #059669 !important;
        }

        .feature-desc-text {
            font-size: 0.82rem;
            color: #475569;
            line-height: 1.45;
            margin: 0;
        }

        /* Tombol Aksi Utama Bergaya Modern: Gradasi from-emerald-600 to-teal-800 */
        .btn-gradient-earthy {
            background: linear-gradient(135deg, #059669 0%, #0d9488 50%, #115e59 100%);
            border: none;
            color: #ffffff;
            font-weight: 800;
            font-size: 1.05rem;
            letter-spacing: 0.2px;
            padding: 16px 36px;
            border-radius: 14px;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 10px 25px -4px rgba(5, 150, 105, 0.45), 0 4px 12px -2px rgba(17, 94, 89, 0.35);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-gradient-earthy::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
        }

        .btn-gradient-earthy:hover::before {
            left: 100%;
        }

        .btn-gradient-earthy:hover {
            color: #ffffff;
            transform: translateY(-3px) scale(1.01);
            box-shadow: 0 16px 35px -5px rgba(5, 150, 105, 0.55), 0 8px 20px -3px rgba(17, 94, 89, 0.45);
            background: linear-gradient(135deg, #10b981 0%, #0f766e 50%, #134e4a 100%);
        }

        .btn-gradient-earthy:active {
            transform: translateY(-1px) scale(0.99);
        }

        .btn-gradient-earthy .btn-arrow-icon {
            transition: transform 0.25s ease;
        }

        .btn-gradient-earthy:hover .btn-arrow-icon {
            transform: translateX(5px);
        }

        /* Tombol Aksi Sekunder Terpusat */
        .btn-action-secondary-earthy {
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            color: #334155;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 10px 22px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.25s ease;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }

        .btn-action-secondary-earthy:hover {
            background: #ecfdf5;
            border-color: #86efac;
            color: #065f46;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
        }

        /* -------------------------------------------------------------
           3. CONTENT SECTION: PALET WARNA SOFT GREY & SOFT SAGE GREEN
        ------------------------------------------------------------- */
        
        /* A. Alur Pelaporan Pemanfaatan Alsintan (Latar Belakang Soft Grey #EAEFEA) */
        .section-workflow-grey {
            background-color: var(--bg-soft-grey);
            padding: 95px 0 50px 0;
            border-top: 1px solid #dbe4dc;
        }

        .section-header-center {
            text-align: center;
            max-width: 760px;
            margin: 0 auto 55px auto;
        }

        .section-badge-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--gov-green-primary);
            background-color: #ffffff;
            padding: 7px 18px;
            border-radius: 50px;
            margin-bottom: 16px;
            border: 1.5px solid #16a34a;
            box-shadow: 0 2px 10px rgba(22, 163, 74, 0.12);
        }

        .section-main-heading {
            font-size: 2.25rem;
            font-weight: 800;
            color: var(--gov-text-dark);
            letter-spacing: -0.02em;
            margin-bottom: 14px;
        }

        .section-sub-heading {
            font-size: 1.05rem;
            color: var(--gov-text-muted);
            line-height: 1.65;
            margin: 0;
            font-weight: 500;
        }

        /* Alur Pelaporan Step Boxes */
        .workflow-step-box {
            text-align: center;
            padding: 34px 24px;
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #dbe4dc;
            box-shadow: 0 12px 30px -6px rgba(11, 41, 23, 0.08);
            height: 100%;
            transition: all 0.3s ease;
        }

        .workflow-step-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 42px -6px rgba(11, 41, 23, 0.14);
            border-color: #b9ccbd;
        }

        .workflow-top-icon {
            font-size: 34px;
            color: var(--gov-green-primary);
            margin-bottom: 14px;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .workflow-step-box:hover .workflow-top-icon {
            transform: scale(1.15) rotate(3deg);
        }

        .workflow-number-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--gov-green-soft);
            color: var(--gov-green-primary);
            font-weight: 800;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px auto;
            border: 2px solid var(--gov-green-border);
            box-shadow: 0 4px 10px rgba(34, 197, 94, 0.15);
        }

        .workflow-step-name {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 10px;
        }

        .workflow-step-desc {
            font-size: 0.9rem;
            color: #334155;
            line-height: 1.55;
            margin: 0;
        }

        .workflow-thin-arrow {
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gov-green-accent);
            font-size: 24px;
            opacity: 0.8;
        }

        /* B. Statistik Penggunaan: Kartu Mengambang (Floating) Tegas di atas Soft Grey #EAEFEA */
        .section-stats-grey {
            background-color: var(--bg-soft-grey);
            padding: 30px 0 95px 0;
            border-bottom: 1px solid #d4dfd6;
        }

        .stat-card-floating {
            background: #ffffff;
            border-radius: 20px;
            padding: 34px 28px;
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 20px 42px -8px rgba(11, 41, 23, 0.14), 0 6px 18px -3px rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            gap: 22px;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            height: 100%;
        }

        .stat-card-floating:hover {
            transform: translateY(-8px);
            box-shadow: 0 28px 55px -10px rgba(11, 41, 23, 0.20), 0 10px 24px -4px rgba(0, 0, 0, 0.08);
            border-color: #cbd5e1;
        }

        .stat-green-icon {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            background-color: #ecfdf5;
            color: var(--gov-green-primary);
            font-size: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1.5px solid #bbf7d0;
            box-shadow: 0 6px 16px rgba(34, 197, 94, 0.12);
        }

        .stat-big-number {
            font-size: 2.45rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
            margin-bottom: 4px;
            letter-spacing: -0.02em;
        }

        .stat-label-gray {
            font-size: 0.9rem;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        /* C. Bagian Peta Interaktif Web GIS (Latar Belakang Soft Sage Green #D4E0D7) */
        .section-gis-sage {
            background-color: var(--bg-soft-sage);
            padding: 95px 0;
            border-top: 1px solid #c5d4c9;
            border-bottom: 1px solid #c5d4c9;
        }

        .map-interactive-box {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 22px 50px -10px rgba(11, 41, 23, 0.16), 0 8px 22px -4px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .map-box-toolbar {
            padding: 18px 26px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        #landingWebGisMap {
            height: 520px;
            width: 100%;
            background-color: #e2e8f0;
            z-index: 10;
        }

        .map-legend-sidecard {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            padding: 22px;
            height: 100%;
        }

        .map-legend-header {
            font-size: 0.92rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .legend-row-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            background: #f8fafc;
            transition: all 0.2s ease;
        }

        .legend-row-item:hover {
            background: #f1f5f9;
        }

        .legend-pin-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            flex-shrink: 0;
            box-shadow: 0 0 0 3px rgba(0,0,0,0.06);
        }

        .legend-dot-green { background-color: #16a34a; }
        .legend-dot-orange { background-color: #ea580c; }
        .legend-dot-purple { background-color: #8b5cf6; }
        .legend-dot-blue { background-color: #0284c7; }

        .gis-custom-pin {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            color: #ffffff;
            font-size: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.35);
            border: 2px solid #ffffff;
        }

        /* D. Bagian Galeri Foto Lapangan (Latar Belakang Soft Grey #EAEFEA - Bergantian Dinamis) */
        .section-gallery-grey {
            background-color: var(--bg-soft-grey);
            padding: 95px 0;
            border-bottom: 1px solid #d4dfd6;
        }

        .gallery-grid-2x4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        @media (max-width: 991.98px) {
            .gallery-grid-2x4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 575.98px) {
            .gallery-grid-2x4 {
                grid-template-columns: 1fr;
            }
        }

        .gallery-photo-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #d4dfd6;
            overflow: hidden;
            box-shadow: 0 12px 30px -6px rgba(15, 61, 34, 0.09);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .gallery-photo-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 42px -8px rgba(15, 61, 34, 0.16);
            border-color: #b9ccbd;
        }

        .gallery-img-container {
            width: 100%;
            height: 180px;
            overflow: hidden;
            position: relative;
            background-color: #e2e8f0;
        }

        .gallery-img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .gallery-photo-card:hover .gallery-img-container img {
            transform: scale(1.06);
        }

        .gallery-badge-category {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(11, 41, 23, 0.9);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            backdrop-filter: blur(4px);
            letter-spacing: 0.3px;
        }

        .gallery-caption-body {
            padding: 16px 18px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #ffffff;
        }

        .gallery-photo-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
            line-height: 1.35;
        }

        .gallery-photo-location {
            font-size: 0.8rem;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            font-weight: 600;
        }

        /* E. Bagian Testimoni Pengguna (Latar Belakang Soft Sage Green #D4E0D7 - Transisi Rapi Menuju Footer) */
        .section-testimonials-sage {
            background-color: var(--bg-soft-sage);
            padding: 95px 0 105px 0;
            border-bottom: 1px solid #c5d4c9;
        }

        .testimonial-clean-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 38px 34px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 18px 40px -8px rgba(11, 41, 23, 0.12), 0 6px 16px -3px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all 0.3s ease;
        }

        .testimonial-clean-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 26px 50px -10px rgba(11, 41, 23, 0.18);
        }

        .testimonial-quote-icon {
            font-size: 26px;
            color: var(--gov-green-primary);
            margin-bottom: 16px;
        }

        .testimonial-quote-text {
            font-size: 0.98rem;
            color: #1e293b;
            line-height: 1.68;
            font-style: italic;
            margin-bottom: 26px;
            flex-grow: 1;
        }

        .testimonial-author-flex {
            display: flex;
            align-items: center;
            gap: 16px;
            border-top: 1px solid #f1f5f9;
            padding-top: 18px;
        }

        .testimonial-avatar-round {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--gov-green-soft);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            background-color: #e2e8f0;
            flex-shrink: 0;
        }

        .testimonial-author-name {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 2px 0;
        }

        .testimonial-author-role {
            font-size: 0.82rem;
            color: #475569;
            margin: 0;
            line-height: 1.35;
            font-weight: 500;
        }

        /* -------------------------------------------------------------
           4. FOOTER PANJANG HIJAU TUA SOLID (Sama dengan header)
        ------------------------------------------------------------- */
        .footer-deep-green {
            background-color: var(--gov-dark);
            color: #cbd5e1;
            font-size: 0.88rem;
            padding: 80px 0 35px 0;
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .footer-logo-bwi {
            height: 52px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .footer-logo-sinorma {
            height: 42px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .footer-col-title {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.02rem;
            letter-spacing: -0.01em;
            margin-bottom: 22px;
            position: relative;
            padding-bottom: 12px;
        }

        .footer-col-title::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 32px;
            height: 2.5px;
            background-color: var(--gov-green-accent);
            border-radius: 2px;
        }

        .footer-link-items {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-link-items li {
            margin-bottom: 12px;
        }

        .footer-link-items a {
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .footer-link-items a:hover {
            color: #ffffff;
            transform: translateX(4px);
        }

        .footer-info-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
            line-height: 1.5;
            color: #94a3b8;
        }

        .footer-info-row i {
            color: var(--gov-green-light);
            font-size: 15px;
            margin-top: 4px;
            flex-shrink: 0;
        }

        .footer-social-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            text-decoration: none;
            transition: all 0.25s ease;
            font-size: 15px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .footer-social-icon:hover {
            background: var(--gov-green-accent);
            color: #ffffff;
            transform: translateY(-2px);
        }

        .footer-divider-thin {
            border-color: rgba(255, 255, 255, 0.1);
            margin: 50px 0 30px 0;
        }

        .footer-bottom-bar {
            color: #94a3b8;
            font-size: 0.82rem;
            margin: 0;
        }
    </style>
</head>
<body>

    <!-- =============================================================
         1. HEADER NAVIGASI (Minimalis & Bersih: Identitas Instansi)
    ============================================================= -->
    <header class="header-solid-dark">
        <div class="container d-flex align-items-center">
            
            <!-- Sisi Kiri: Logo Pemkab Banyuwangi & Logo SINORMATANI -->
            <a href="{{ url('/') }}" class="header-brand-wrap">
                <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" class="header-logo-bwi">
                
                <div class="header-brand-divider"></div>
                
                <img src="/assets/images/logo-sinorma-crop.png" alt="Logo SINORMATANI" class="header-logo-sinorma">
                
                <div class="header-brand-text d-none d-md-block ms-1">
                    <div class="header-brand-title">Pemerintah Kabupaten Banyuwangi</div>
                    <div class="header-brand-sub">Dinas Pertanian dan Pangan &bull; SINORMATANI</div>
                </div>
            </a>

        </div>
    </header>

    <!-- =============================================================
         2. HERO SECTION (Latar Belakang Hijau Tua Solid + Overlay Geometris)
    ============================================================= -->
    <section class="hero-section-geo">
        
        <!-- Overlay Pola Geometris Halus: Kontur Lahan Pertanian, Petak Sawah, & Kisi Peta Geospasial -->
        <svg class="hero-geo-overlay" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%" viewBox="0 0 1440 900" preserveAspectRatio="none">
            <defs>
                <!-- Kisi Geospasial / Grid Koordinat Peta -->
                <pattern id="geoGrid" width="60" height="60" patternUnits="userSpaceOnUse">
                    <path d="M 60 0 L 0 0 0 60" fill="none" stroke="#4ade80" stroke-width="0.75" stroke-opacity="0.07" />
                    <circle cx="60" cy="0" r="1.5" fill="#4ade80" fill-opacity="0.15" />
                </pattern>
                
                <!-- Petak Sawah Geometris / Poligon Lahan Pertanian -->
                <pattern id="paddyPlots" width="160" height="160" patternUnits="userSpaceOnUse">
                    <path d="M 10,40 L 80,15 L 150,50 L 110,120 L 30,140 Z" fill="none" stroke="#22c55e" stroke-width="0.85" stroke-dasharray="5,5" stroke-opacity="0.08" />
                    <path d="M 80,15 L 110,120" fill="none" stroke="#22c55e" stroke-width="0.6" stroke-dasharray="3,3" stroke-opacity="0.05" />
                </pattern>
            </defs>
            
            <!-- Lapisan Grid & Petak Sawah -->
            <rect width="100%" height="100%" fill="url(#geoGrid)" />
            <rect width="100%" height="100%" fill="url(#paddyPlots)" />
            
            <!-- Kontur Lahan Pertanian (Garis Elevasi Geospasial Organik) -->
            <path d="M-100,100 C200,60 450,160 800,90 C1150,20 1350,140 1600,80" fill="none" stroke="#4ade80" stroke-width="1.8" stroke-opacity="0.14" />
            <path d="M-100,180 C180,140 480,240 820,170 C1160,100 1380,220 1600,160" fill="none" stroke="#4ade80" stroke-width="1.5" stroke-opacity="0.12" />
            <path d="M-100,270 C220,230 500,330 850,260 C1200,190 1400,310 1600,250" fill="none" stroke="#22c55e" stroke-width="1.4" stroke-opacity="0.10" />
            <path d="M-100,370 C240,330 520,430 880,360 C1240,290 1420,410 1600,350" fill="none" stroke="#22c55e" stroke-width="1.2" stroke-opacity="0.09" />
            <path d="M-100,480 C260,440 540,540 900,470 C1260,400 1440,520 1600,460" fill="none" stroke="#16a34a" stroke-width="1.2" stroke-opacity="0.08" />
            <path d="M-100,600 C280,560 560,660 920,590 C1280,520 1460,640 1600,580" fill="none" stroke="#16a34a" stroke-width="1.1" stroke-opacity="0.07" />
            <path d="M-100,720 C300,680 580,780 940,710 C1300,640 1480,760 1600,700" fill="none" stroke="#15803d" stroke-width="1.0" stroke-opacity="0.06" />

            <!-- Titik Koordinat Penanda Geospasial -->
            <circle cx="360" cy="140" r="4" fill="#facc15" fill-opacity="0.4" />
            <circle cx="360" cy="140" r="9" fill="none" stroke="#facc15" stroke-width="1" stroke-opacity="0.25" />
            <circle cx="980" cy="230" r="4" fill="#4ade80" fill-opacity="0.4" />
            <circle cx="980" cy="230" r="9" fill="none" stroke="#4ade80" stroke-width="1" stroke-opacity="0.25" />
            <circle cx="1240" cy="120" r="3.5" fill="#facc15" fill-opacity="0.4" />
            <circle cx="180" cy="450" r="4" fill="#4ade80" fill-opacity="0.35" />
            <circle cx="180" cy="450" r="9" fill="none" stroke="#4ade80" stroke-width="1" stroke-opacity="0.2" />
            <circle cx="1320" cy="500" r="4" fill="#facc15" fill-opacity="0.35" />
        </svg>

        <div class="hero-content-wrapper">
            <div class="container text-center">
                
                <!-- Badge Sub-Sistem -->
                <div class="hero-badge-pill">
                    <i class="fas fa-seedling text-warning"></i>
                    <span>Sistem Monitoring Berbasis Geospasial & Audit Bantuan Pertanian</span>
                </div>
                
                <!-- Judul Besar Putih 'Sistem Informasi Monitoring Bantuan Pertanian (SINORMATANI)' -->
                <h1 class="hero-main-title">
                    Sistem Informasi Monitoring Bantuan Pertanian <span class="highlight-yellow">(SINORMATANI)</span>
                </h1>
                
                <!-- Teks Deskriptif Putih -->
                <p class="hero-description">
                    Portal terpadu Pemerintah Kabupaten Banyuwangi untuk monitoring real-time distribusi bantuan pertanian, verifikasi geospasial lahan garapan, audit kemiskinan (DTSEN), serta pelaporan pemanfaatan Alat dan Mesin Pertanian (Alsintan) secara akuntabel dan transparan.
                </p>

                <!-- KARTU UTAMA TERPUSAT (Centerpiece Card 2 - Portal Monitoring & Audit) -->
                <div class="row justify-content-center text-start mt-4 pt-2">
                    <div class="col-12 col-lg-9 col-xl-8">
                        <div class="gateway-card-floating gateway-card-centerpiece">
                            
                            <!-- Header Bagian Dalam Kartu: Ikon & Identitas Portal -->
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pb-3 mb-4 border-bottom" style="gap: 16px;">
                                <div class="d-flex align-items-center">
                                    <div class="gateway-icon-box mb-0 mr-3 me-3 flex-shrink-0">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>
                                        <div class="d-inline-flex align-items-center gap-2 mb-1">
                                            <span class="badge-portal-pill">PORTAL UTAMA &bull; AKSES TERPADU</span>
                                        </div>
                                        <h3 class="gateway-title-black m-0">Portal Monitoring &amp; Audit</h3>
                                        <p class="gateway-desc-black m-0 mt-1" style="font-size: 0.90rem;">
                                            Sistem Informasi Pengawasan Bantuan Pertanian &amp; Pelaporan Alsintan Banyuwangi
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 3 Fitur Unggulan Terpadu (Grid 3 Kolom Responsif) -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="feature-highlight-box h-100">
                                        <div class="feature-icon-title">
                                            <i class="fas fa-map-marked-alt text-emerald me-2"></i>
                                            <strong>Web GIS Spasial</strong>
                                        </div>
                                        <p class="feature-desc-text">
                                            Visualisasi spasial sebaran titik bantuan, LP2B, dan analisis kesenjangan per kecamatan.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="feature-highlight-box h-100">
                                        <div class="feature-icon-title">
                                            <i class="fas fa-balance-scale text-emerald me-2"></i>
                                            <strong>Audit DTSEN</strong>
                                        </div>
                                        <p class="feature-desc-text">
                                            Verifikasi silang data penerima manfaat terhadap desil ekonomi sasaran kemiskinan.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="feature-highlight-box h-100">
                                        <div class="feature-icon-title">
                                            <i class="fas fa-check-double text-emerald me-2"></i>
                                            <strong>Validasi Berita Acara</strong>
                                        </div>
                                        <p class="feature-desc-text">
                                            Persetujuan digital berita acara serah terima (BAST) dan monitoring fisik alsintan.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Pusat Tombol Aksi Terpusat (Centralized CTA Buttons) -->
                            <div class="centralized-action-box text-center pt-2">
                                
                                <!-- Tombol Aksi Utama Bergaya Modern dengan Gradasi Emerald-600 ke Teal-800 -->
                                <a href="{{ route('auth.login') }}" class="btn-gradient-earthy mb-3">
                                    <i class="fas fa-lock me-2"></i>
                                    <span>Masuk ke Portal Monitoring (Login)</span>
                                    <i class="fas fa-arrow-right ms-2 btn-arrow-icon"></i>
                                </a>

                                <!-- Kumpulan Tombol Terpusat: Layanan Pelaporan Alsintan Mandiri & QR Code -->
                                <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-2 w-100">
                                    <a href="{{ route('alsintan.public.create') }}" class="btn-action-secondary-earthy">
                                        <i class="fas fa-tractor text-success me-2"></i>
                                        <span>Buka Form Laporan Alsintan (Publik)</span>
                                    </a>
                                    
                                    <button type="button" class="btn-action-secondary-earthy" data-bs-toggle="modal" data-bs-target="#qrCodeModal">
                                        <i class="fas fa-qrcode text-success me-2"></i>
                                        <span>Tampilkan QR Code Form</span>
                                    </button>
                                </div>

                                <div class="text-center mt-3 pt-1">
                                    <small class="text-muted" style="font-size: 0.78rem;">
                                        <i class="fas fa-shield-alt text-success me-1"></i> Akses Terpadu Aparatur &bull; Dinas Pertanian dan Pangan Kabupaten Banyuwangi
                                    </small>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =============================================================
         3. CONTENT SECTION: PALET WARNA SOFT GREY & SOFT SAGE GREEN
    ============================================================= -->

    <!-- A. ALUR PELAPORAN PEMANFAATAN ALSINTAN (Latar Belakang Soft Grey #EAEFEA) -->
    <section class="section-workflow-grey">
        <div class="container">
            
            <div class="section-header-center">
                <div class="section-badge-tag">
                    <i class="fas fa-project-diagram"></i>
                    <span>Panduan Pengguna</span>
                </div>
                <h2 class="section-main-heading">Alur Pelaporan Pemanfaatan Alsintan</h2>
                <p class="section-sub-heading">
                    Tiga langkah terstruktur bagi kelompok tani dan petugas penyuluh untuk melaporkan pemanfaatan mesin pertanian secara berkala dan akurat.
                </p>
            </div>

            <div class="row g-4 align-items-center justify-content-center">
                
                <!-- LANGKAH 1 -->
                <div class="col-lg-3 col-md-4">
                    <div class="workflow-step-box">
                        <div class="workflow-top-icon">
                            <i class="fas fa-camera"></i>
                        </div>
                        <div class="workflow-number-circle">1</div>
                        <h4 class="workflow-step-name">Dokumentasi di Lahan</h4>
                        <p class="workflow-step-desc">
                            Ambil foto unit alsintan saat sedang beroperasi di lahan sawah. Pastikan fitur lokasi/GPS ponsel aktif agar geotag terekam otomatis.
                        </p>
                    </div>
                </div>

                <!-- Panah Penghubung 1 -> 2 -->
                <div class="col-lg-1 d-none d-lg-flex workflow-thin-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>

                <!-- LANGKAH 2 -->
                <div class="col-lg-3 col-md-4">
                    <div class="workflow-step-box">
                        <div class="workflow-top-icon">
                            <i class="fas fa-file-pen"></i>
                        </div>
                        <div class="workflow-number-circle">2</div>
                        <h4 class="workflow-step-name">Isi Formulir Mandiri</h4>
                        <p class="workflow-step-desc">
                            Buka formulir online tanpa login. Pilih wilayah dan kelompok tani, lalu masukkan luas garapan (Ha), kondisi unit, serta biaya sewa.
                        </p>
                    </div>
                </div>

                <!-- Panah Penghubung 2 -> 3 -->
                <div class="col-lg-1 d-none d-lg-flex workflow-thin-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>

                <!-- LANGKAH 3 -->
                <div class="col-lg-3 col-md-4">
                    <div class="workflow-step-box">
                        <div class="workflow-top-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="workflow-number-circle">3</div>
                        <h4 class="workflow-step-name">Verifikasi Dinas</h4>
                        <p class="workflow-step-desc">
                            Laporan langsung tersinkronisasi ke dashboard pengawas Dinas Pertanian untuk divalidasi dan dijadikan acuan evaluasi bantuan.
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- B. BAGIAN STATISTIK PENGGUNAAN (Kartu Mengambang / Floating Tegas di atas Soft Grey #EAEFEA) -->
    <section class="section-stats-grey">
        <div class="container">
            
            <div class="section-header-center mb-4">
                <div class="section-badge-tag">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistik Penggunaan</span>
                </div>
                <h3 class="section-main-heading" style="font-size: 1.95rem;">Capaian Data & Pengawasan Bantuan</h3>
                <p class="section-sub-heading">Rekapitulasi berkala basis data petani, kelompok tani terdaftar, dan pelaporan alsintan aktif di Kabupaten Banyuwangi.</p>
            </div>

            <div class="row g-4">
                
                <!-- KARTU STATISTIK 1: Total Petani -->
                <div class="col-md-4">
                    <div class="stat-card-floating">
                        <div class="stat-green-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="stat-big-number">{{ number_format($totalPetani ?? 4, 0, ',', '.') }}</div>
                            <div class="stat-label-gray">Total Petani Terdata</div>
                        </div>
                    </div>
                </div>

                <!-- KARTU STATISTIK 2: Kelompok Tani -->
                <div class="col-md-4">
                    <div class="stat-card-floating">
                        <div class="stat-green-icon">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div>
                            <div class="stat-big-number">{{ number_format($totalPoktan ?? 4, 0, ',', '.') }}</div>
                            <div class="stat-label-gray">Kelompok Tani (Poktan/UPJA)</div>
                        </div>
                    </div>
                </div>

                <!-- KARTU STATISTIK 3: Laporan Pemanfaatan Alsintan -->
                <div class="col-md-4">
                    <div class="stat-card-floating">
                        <div class="stat-green-icon">
                            <i class="fas fa-tractor"></i>
                        </div>
                        <div>
                            <div class="stat-big-number">{{ number_format($totalAlsintan ?? 3, 0, ',', '.') }}</div>
                            <div class="stat-label-gray">Laporan Pemanfaatan Alsintan</div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- C. PETA INTERAKTIF SEBARAN BANTUAN (Latar Belakang Soft Sage Green #D4E0D7 - Focal Point Berdimensi) -->
    <section class="section-gis-sage">
        <div class="container">
            
            <!-- Header Peta GIS -->
            <div class="section-header-center mb-5">
                <div class="section-badge-tag">
                    <i class="fas fa-map-location-dot"></i>
                    <span>Sebaran Spasial Geografis</span>
                </div>
                <h2 class="section-main-heading">Peta Interaktif Sebaran Bantuan Pertanian</h2>
                <p class="section-sub-heading">
                    Eksplorasi digital sebaran bantuan alsintan, benih unggul, irigasi perpompaan, dan pupuk organik di Kabupaten Banyuwangi dengan kontrol zoom dan legenda interaktif.
                </p>
            </div>

            <!-- Wadah Peta Web GIS Putih Bersih di Tengah Latar Belakang Sage Green -->
            <div class="map-interactive-box">
                
                <div class="map-box-toolbar">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold">
                            <i class="fas fa-satellite me-1"></i> Web GIS Banyuwangi
                        </span>
                        <span class="text-muted small d-none d-sm-inline">
                            &bull; Proyeksi Geografis WGS84 & Koordinat Lapangan
                        </span>
                    </div>
                    
                    <div>
                        <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="resetMapCenter()">
                            <i class="fas fa-crosshairs me-1"></i> Pusatkan Banyuwangi
                        </button>
                    </div>
                </div>

                <div class="row g-0">
                    
                    <!-- Area Peta (Dominan Layar) -->
                    <div class="col-lg-9 col-12">
                        <div id="landingWebGisMap"></div>
                    </div>

                    <!-- Legenda Interaktif di Samping Peta -->
                    <div class="col-lg-3 col-12">
                        <div class="map-legend-sidecard">
                            <div class="map-legend-header">
                                <i class="fas fa-layer-group text-success"></i>
                                <span>Legenda Bantuan</span>
                            </div>
                            
                            <div class="legend-row-item" style="cursor: pointer;" onclick="filterMapCategory('alsintan')">
                                <span class="legend-pin-dot legend-dot-green"></span>
                                <div>
                                    <div class="text-dark">Alat & Mesin Pertanian</div>
                                    <small class="text-muted">Traktor, Pompa, Transplanter</small>
                                </div>
                            </div>

                            <div class="legend-row-item" style="cursor: pointer;" onclick="filterMapCategory('benih')">
                                <span class="legend-pin-dot legend-dot-orange"></span>
                                <div>
                                    <div class="text-dark">Benih Padi & Jagung</div>
                                    <small class="text-muted">Inpari 32, Varietas Unggul</small>
                                </div>
                            </div>

                            <div class="legend-row-item" style="cursor: pointer;" onclick="filterMapCategory('irigasi')">
                                <span class="legend-pin-dot legend-dot-purple"></span>
                                <div>
                                    <div class="text-dark">Irigasi Perpompaan</div>
                                    <small class="text-muted">Subak & Jaringan Tersier</small>
                                </div>
                            </div>

                            <div class="legend-row-item" style="cursor: pointer;" onclick="filterMapCategory('pupuk')">
                                <span class="legend-pin-dot legend-dot-blue"></span>
                                <div>
                                    <div class="text-dark">Pupuk Organik & Hayati</div>
                                    <small class="text-muted">Pemulihan Kesuburan Lahan</small>
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 mt-3 border">
                                <small class="text-muted d-block mb-1"><strong>Status Data:</strong></small>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="fas fa-check-circle me-1"></i> Terverifikasi Lapangan
                                </span>
                                <small class="text-muted d-block mt-2" style="font-size: 0.76rem;">
                                    Klik pin pada peta untuk melihat detail kelompok tani penerima dan lokasi desa.
                                </small>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </section>

    <!-- D. GALERI FOTO LAPANGAN (Latar Belakang Soft Grey #EAEFEA - Bergantian Dinamis) -->
    <section class="section-gallery-grey">
        <div class="container">
            
            <div class="section-header-center mb-4">
                <div class="section-badge-tag">
                    <i class="fas fa-images"></i>
                    <span>Dokumentasi Lapangan</span>
                </div>
                <h2 class="section-main-heading">Galeri Foto Lapangan Alsintan</h2>
                <p class="section-sub-heading">
                    Dokumentasi nyata operasional alsintan, panen raya, dan pendampingan petugas penyuluh di wilayah Kabupaten Banyuwangi.
                </p>
            </div>

            <div class="gallery-grid-2x4">
                
                <!-- Foto 1 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Traktor TR4</span>
                        <img src="https://images.unsplash.com/photo-1592982537447-7440770cbfc9?q=80&w=700&auto=format&fit=crop" alt="Traktor Roda 4 di Sawah">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Olah Tanah Traktor Roda 4</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Poktan Makmur, Kec. Rogojampi
                        </p>
                    </div>
                </div>

                <!-- Foto 2 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Panen Raya</span>
                        <img src="https://images.unsplash.com/photo-1500937386664-56d1dfef3854?q=80&w=700&auto=format&fit=crop" alt="Panen Padi Organik">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Panen Raya Padi Organik</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Gapoktan Subur, Kec. Singojuruh
                        </p>
                    </div>
                </div>

                <!-- Foto 3 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Transplanter</span>
                        <img src="https://images.unsplash.com/photo-1595974482597-4b8da8879bc5?q=80&w=700&auto=format&fit=crop" alt="Rice Transplanter">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Tanam Modern Rice Transplanter</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Poktan Sri Rejeki, Kec. Genteng
                        </p>
                    </div>
                </div>

                <!-- Foto 4 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Pompanisasi</span>
                        <img src="https://images.unsplash.com/photo-1589923188900-85dae523342b?q=80&w=700&auto=format&fit=crop" alt="Pompa Air Irigasi">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Pompa Irigasi Pengairan Sawah</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Subak Tirto, Kec. Kabat
                        </p>
                    </div>
                </div>

                <!-- Foto 5 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Smart Farming</span>
                        <img src="https://images.unsplash.com/photo-1586771107445-d3ca888129ff?q=80&w=700&auto=format&fit=crop" alt="Drone Pertanian">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Aplikasi Pupuk Drone Sprayer</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Demplot Padi, Kec. Cluring
                        </p>
                    </div>
                </div>

                <!-- Foto 6 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Harvester</span>
                        <img src="https://images.unsplash.com/photo-1594771804886-a933bb2d609b?q=80&w=700&auto=format&fit=crop" alt="Combine Harvester">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Panen Cepat Combine Harvester</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> UPJA Tani Jaya, Kec. Glenmore
                        </p>
                    </div>
                </div>

                <!-- Foto 7 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">Benih Unggul</span>
                        <img src="https://images.unsplash.com/photo-1574943320219-553eb213f72d?q=80&w=700&auto=format&fit=crop" alt="Distribusi Benih Padi">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Penyaluran Benih Bersertifikat</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> BPP Wilayah, Kec. Gambiran
                        </p>
                    </div>
                </div>

                <!-- Foto 8 -->
                <div class="gallery-photo-card">
                    <div class="gallery-img-container">
                        <span class="gallery-badge-category">PPL Dinas</span>
                        <img src="https://images.unsplash.com/photo-1628352081506-83c43123ed6d?q=80&w=700&auto=format&fit=crop" alt="Penyuluh Lapangan">
                    </div>
                    <div class="gallery-caption-body">
                        <div class="gallery-photo-title">Monitoring Lapangan Petugas PPL</div>
                        <p class="gallery-photo-location">
                            <i class="fas fa-map-marker-alt text-success"></i> Dinas Pertanian, Kec. Giri
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- E. TESTIMONI PENGGUNA (Latar Belakang Soft Sage Green #D4E0D7 - Transisi Rapi Menuju Footer) -->
    <section class="section-testimonials-sage">
        <div class="container">
            
            <div class="section-header-center">
                <div class="section-badge-tag">
                    <i class="fas fa-comments"></i>
                    <span>Suara Pengguna</span>
                </div>
                <h2 class="section-main-heading">Testimoni Pengguna & Petugas Lapangan</h2>
                <p class="section-sub-heading">
                    Kesan para ketua kelompok tani dan petugas penyuluh pertanian dalam memanfaatkan kemudahan sistem pelaporan SINORMATANI.
                </p>
            </div>

            <div class="row g-4 justify-content-center">
                
                <!-- TESTIMONI 1 -->
                <div class="col-lg-5 col-md-6">
                    <div class="testimonial-clean-card">
                        <div class="testimonial-quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-quote-text">
                            "Dengan adanya portal SINORMATANI, pelaporan penggunaan traktor dan pompa air dari dinas jadi sangat mudah. Cukup foto langsung dari sawah dengan HP, data lokasi dan luas lahan langsung terdata tanpa perlu bolak-balik ke kantor dinas."
                        </p>
                        <div class="testimonial-author-flex">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=150&auto=format&fit=crop" alt="H. Sugiono" class="testimonial-avatar-round">
                            <div>
                                <h5 class="testimonial-author-name">H. Sugiono</h5>
                                <p class="testimonial-author-role">Ketua Gapoktan Makmur Sejahtera &bull; Kec. Rogojampi</p>
                                <div class="text-warning small mt-1">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TESTIMONI 2 -->
                <div class="col-lg-5 col-md-6">
                    <div class="testimonial-clean-card">
                        <div class="testimonial-quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-quote-text">
                            "Sistem ini membantu kami memantau pemanfaatan bantuan secara transparan. Gap analisis dan peta sebaran memudahkan kami melihat kelompok mana yang paling aktif dan mana yang masih membutuhkan pendampingan mesin pertanian."
                        </p>
                        <div class="testimonial-author-flex">
                            <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=150&auto=format&fit=crop" alt="Siti Rahmawati, S.P." class="testimonial-avatar-round">
                            <div>
                                <h5 class="testimonial-author-name">Siti Rahmawati, S.P.</h5>
                                <p class="testimonial-author-role">Koordinator Penyuluh Pertanian (PPL) &bull; Kec. Genteng</p>
                                <div class="text-warning small mt-1">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- =============================================================
         4. FOOTER PANJANG HIJAU TUA SOLID (Sama dengan header)
    ============================================================= -->
    <footer class="footer-deep-green">
        <div class="container">
            
            <div class="row g-5">
                
                <!-- KOLOM 1: Identitas Resmi & Kontak Dinas -->
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" class="footer-logo-bwi">
                        <div class="vr" style="background-color: rgba(255,255,255,0.2); height: 42px;"></div>
                        <img src="/assets/images/logo-sinorma-crop.png" alt="Logo SINORMATANI" class="footer-logo-sinorma">
                    </div>
                    
                    <h5 class="text-white fw-bold mb-1">PEMERINTAH KABUPATEN BANYUWANGI</h5>
                    <p class="text-success fw-semibold small mb-3">DINAS PERTANIAN DAN PANGAN</p>
                    
                    <div class="footer-info-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Jl. Jaksa Agung Suprapto No. 80, Penganjuran, Mojopanggung, Kec. Giri, Kabupaten Banyuwangi, Jawa Timur 68425</span>
                    </div>
                    
                    <div class="footer-info-row">
                        <i class="fas fa-envelope"></i>
                        <span>dispertabanyuwangi@gmail.com</span>
                    </div>

                    <div class="footer-info-row">
                        <i class="fas fa-phone-alt"></i>
                        <span>(0333) 424119 &bull; Fax: (0333) 424120</span>
                    </div>
                </div>

                <!-- KOLOM 2: Tautan Layanan Utama -->
                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-col-title">Layanan Sistem</h6>
                    <ul class="footer-link-items">
                        <li>
                            <a href="{{ route('alsintan.public.create') }}">
                                <i class="fas fa-chevron-right text-success small"></i> Form Alsintan
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('auth.login') }}">
                                <i class="fas fa-chevron-right text-success small"></i> Login Petugas
                            </a>
                        </li>
                        <li>
                            <a href="#" data-bs-toggle="modal" data-bs-target="#qrCodeModal">
                                <i class="fas fa-chevron-right text-success small"></i> QR Code Form
                            </a>
                        </li>
                        <li>
                            <a href="https://banyuwangikab.go.id" target="_blank">
                                <i class="fas fa-chevron-right text-success small"></i> Portal Banyuwangi
                            </a>
                        </li>
                        <li>
                            <a href="https://pertanian.go.id" target="_blank">
                                <i class="fas fa-chevron-right text-success small"></i> Kementan RI
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- KOLOM 3: Kepatuhan & Regulasi -->
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-col-title">Regulasi & Maklumat</h6>
                    <p class="small text-slate-400 mb-3" style="line-height: 1.6;">
                        Pengelolaan sistem SINORMATANI berpedoman pada prinsip akuntabilitas dan kerahasiaan data sesuai ketentuan perundang-undangan:
                    </p>
                    <ul class="footer-link-items small">
                        <li>
                            <span class="text-light">
                                <i class="fas fa-shield-alt text-warning me-1"></i> UU No. 27/2022 (Perlindungan Data Pribadi)
                            </span>
                        </li>
                        <li>
                            <span class="text-light">
                                <i class="fas fa-balance-scale text-warning me-1"></i> Standar Pemanfaatan Alsintan Kementan
                            </span>
                        </li>
                        <li>
                            <span class="text-light">
                                <i class="fas fa-database text-warning me-1"></i> Kebijakan Satu Data Pertanian Daerah
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- KOLOM 4: Pusat Informasi & Sosial Media -->
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-col-title">Pusat Informasi</h6>
                    <p class="small text-slate-400 mb-3" style="line-height: 1.6;">
                        Kanal komunikasi resmi Dinas Pertanian dan Pangan Kabupaten Banyuwangi:
                    </p>
                    
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <a href="https://www.instagram.com/dispertabwi/" target="_blank" class="footer-social-icon" title="Instagram Resmi">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://banyuwangikab.go.id" target="_blank" class="footer-social-icon" title="Website Pemkab">
                            <i class="fas fa-globe"></i>
                        </a>
                        <a href="mailto:dispertabanyuwangi@gmail.com" class="footer-social-icon" title="Email Dinas">
                            <i class="fas fa-envelope"></i>
                        </a>
                        <a href="https://wa.me/6281234567890" target="_blank" class="footer-social-icon" title="WhatsApp Center">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>

                    <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);">
                        <small class="text-white fw-bold d-block mb-1">
                            <i class="fas fa-clock text-warning me-1"></i> Jam Layanan Kantor
                        </small>
                        <small class="text-slate-400 d-block">Senin – Kamis : 07.00 - 15.30 WIB</small>
                        <small class="text-slate-400 d-block">Jumat : 07.00 - 15.00 WIB</small>
                    </div>
                </div>

            </div>

            <hr class="footer-divider-thin">

            <!-- Baris Bawah Hak Cipta -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center footer-bottom-bar">
                <div>
                    &copy; {{ date('Y') }} <strong>Dinas Pertanian dan Pangan Kabupaten Banyuwangi</strong>. Hak Cipta Dilindungi Undang-Undang.
                </div>
                <div class="mt-2 mt-md-0 d-flex align-items-center gap-3">
                    <span>Sistem Informasi Monitoring Bantuan Pertanian (SINORMATANI)</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">v2.4 Production</span>
                </div>
            </div>

        </div>
    </footer>

    <!-- =============================================================
         MODAL SCAN QR CODE FORM MANDIRI
    ============================================================= -->
    <div class="modal fade" id="qrCodeModal" tabindex="-1" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold" id="qrCodeModalLabel">
                        <i class="fas fa-qrcode text-success me-2"></i> QR Code Form Laporan Alsintan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4 px-4">
                    <p class="text-muted small mb-3">
                        Arahkan kamera smartphone pengelola Poktan atau petugas PPL untuk langsung membuka formulir pelaporan pemanfaatan alsintan di lahan sawah:
                    </p>
                    
                    <!-- QR Code Generator Image -->
                    <div class="d-inline-block p-3 bg-white border rounded-3 shadow-sm mb-3">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode(url('/laporanalsintan')) }}&margin=10" 
                             alt="QR Code Laporan Alsintan" 
                             class="img-fluid" 
                             style="width: 220px; height: 220px;">
                    </div>

                    <div class="input-group mb-2">
                        <input type="text" class="form-control text-center font-monospace small bg-light" id="inputFormUrl" value="{{ url('/laporanalsintan') }}" readonly>
                        <button class="btn btn-success fw-bold px-3" type="button" id="btnCopyUrl" onclick="copyFormLink()">
                            <i class="fas fa-copy me-1"></i> Salin
                        </button>
                    </div>
                    <small class="text-muted d-block" style="font-size: 0.78rem;">
                        Tautan ini dapat dibagikan langsung melalui WhatsApp grup Poktan tanpa memerlukan login akun.
                    </small>
                </div>
                <div class="modal-footer border-top-0 pt-0 pb-4 justify-content-center">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- =============================================================
         SCRIPTS: Bootstrap 5, Leaflet JS, SweetAlert2
    ============================================================= -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Salin Tautan Form Alsintan
        function copyFormLink() {
            const urlInput = document.getElementById('inputFormUrl');
            if (urlInput) {
                urlInput.select();
                urlInput.setSelectionRange(0, 99999);
                navigator.clipboard.writeText(urlInput.value).then(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Tautan Berhasil Disalin!',
                        text: 'Link form pelaporan alsintan siap dibagikan ke WhatsApp kelompok tani / PPL.',
                        timer: 2500,
                        showConfirmButton: false
                    });
                }).catch(function() {
                    document.execCommand('copy');
                    alert('Tautan berhasil disalin: ' + urlInput.value);
                });
            }
        }

        // =============================================================
        // Inisialisasi Peta Interaktif Leaflet Web GIS Banyuwangi
        // =============================================================
        let mapInstance = null;
        let markersLayer = null;

        const banyuwangiCenter = [-8.2192, 114.3692];

        // Titik Data Sebaran Bantuan Pertanian Contoh di Wilayah Banyuwangi
        const bantuanLocations = [
            {
                lat: -8.3050,
                lng: 114.2950,
                type: 'alsintan',
                title: 'Bantuan Traktor Roda 4 (TR4)',
                poktan: 'Poktan Makmur Sejahtera',
                desa: 'Kec. Rogojampi',
                color: '#16a34a',
                icon: 'fa-tractor'
            },
            {
                lat: -8.3650,
                lng: 114.1500,
                type: 'benih',
                title: 'Bantuan Benih Padi Unggul Inpari 32',
                poktan: 'Poktan Sri Rejeki',
                desa: 'Kec. Genteng',
                color: '#ea580c',
                icon: 'fa-seedling'
            },
            {
                lat: -8.2600,
                lng: 114.3300,
                type: 'irigasi',
                title: 'Pompa Air Irigasi 3 Inch',
                poktan: 'Poktan Subak Tirto Rahayu',
                desa: 'Kec. Kabat',
                color: '#8b5cf6',
                icon: 'fa-water'
            },
            {
                lat: -8.3200,
                lng: 114.2400,
                type: 'pupuk',
                title: 'Pupuk Organik & Hayati Cair',
                poktan: 'Gapoktan Subur Makmur',
                desa: 'Kec. Singojuruh',
                color: '#0284c7',
                icon: 'fa-leaf'
            },
            {
                lat: -8.4200,
                lng: 114.2200,
                type: 'alsintan',
                title: 'Combine Harvester Padi',
                poktan: 'UPJA Tani Mandiri',
                desa: 'Kec. Cluring',
                color: '#16a34a',
                icon: 'fa-tractor'
            },
            {
                lat: -8.3000,
                lng: 114.0500,
                type: 'alsintan',
                title: 'Hand Traktor Roda 2',
                poktan: 'Poktan Sumber Asri',
                desa: 'Kec. Glenmore',
                color: '#16a34a',
                icon: 'fa-tractor'
            },
            {
                lat: -8.4000,
                lng: 114.1400,
                type: 'benih',
                title: 'Benih Jagung Hibrida',
                poktan: 'Poktan Mulyo Tani',
                desa: 'Kec. Gambiran',
                color: '#ea580c',
                icon: 'fa-seedling'
            },
            {
                lat: -8.1900,
                lng: 114.3500,
                type: 'irigasi',
                title: 'Pompa Air Listrik Subak',
                poktan: 'Poktan Giri Makmur',
                desa: 'Kec. Giri',
                color: '#8b5cf6',
                icon: 'fa-water'
            }
        ];

        document.addEventListener('DOMContentLoaded', function () {
            // Inisialisasi Map
            mapInstance = L.map('landingWebGisMap', {
                center: banyuwangiCenter,
                zoom: 10,
                scrollWheelZoom: false
            });

            // Tile Layer OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &bull; Disperta Banyuwangi',
                maxZoom: 18
            }).addTo(mapInstance);

            markersLayer = L.layerGroup().addTo(mapInstance);

            renderMarkers('all');
        });

        function createPinIcon(color, iconClass) {
            return L.divIcon({
                className: 'custom-leaflet-marker',
                html: `
                    <div class="gis-custom-pin" style="background-color: ${color};">
                        <i class="fas ${iconClass}"></i>
                    </div>
                `,
                iconSize: [34, 34],
                iconAnchor: [17, 17],
                popupAnchor: [0, -18]
            });
        }

        function renderMarkers(filterType) {
            if (!markersLayer) return;
            markersLayer.clearLayers();

            bantuanLocations.forEach(item => {
                if (filterType === 'all' || item.type === filterType) {
                    const markerIcon = createPinIcon(item.color, item.icon);
                    const marker = L.marker([item.lat, item.lng], { icon: markerIcon });
                    
                    const popupContent = `
                        <div style="min-width: 200px; font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="badge" style="background-color: ${item.color}; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 4px; margin-bottom: 6px; display: inline-block;">
                                ${item.desa}
                            </span>
                            <h6 style="font-weight: 700; margin: 4px 0 6px 0; font-size: 13px; color: #0f172a;">${item.title}</h6>
                            <p style="margin: 0; font-size: 12px; color: #475569;">
                                <i class="fas fa-users text-success me-1"></i> ${item.poktan}
                            </p>
                        </div>
                    `;
                    marker.bindPopup(popupContent);
                    markersLayer.addLayer(marker);
                }
            });
        }

        function filterMapCategory(category) {
            renderMarkers(category);
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'Filter Peta Diterapkan',
                text: 'Kategori: ' + category.toUpperCase(),
                showConfirmButton: false,
                timer: 1800
            });
        }

        function resetMapCenter() {
            if (mapInstance) {
                mapInstance.setView(banyuwangiCenter, 10);
                renderMarkers('all');
            }
        }
    </script>
</body>
</html>
