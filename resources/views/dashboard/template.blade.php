<!doctype html>

<html class="no-js h-100" lang="en">



<head>

    <meta charset="utf-8">

    <meta http-equiv="x-ua-compatible" content="ie=edge">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sinorma - @yield('title')</title>

    <meta name="description" content="Sinorma">

    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">



    <!-- 1. Font & Icons -->

    <link href="https://use.fontawesome.com/releases/v5.0.6/css/all.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />



    <!-- 2. Framework CSS Core (Bootstrap 4 & Shards Dashboard) -->

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">

    <link rel="stylesheet" id="main-stylesheet" data-version="1.1.0" href="{{ url('assets/styles/shards-dashboards.1.1.0.min.css') }}">

    <link rel="stylesheet" href="{{ url('assets/styles/extras.1.1.0.min.css') }}">

    <link rel="stylesheet" href="{{ url('assets/styles/accents/danger.1.1.0.css') }}">



    <!-- 3. Plugin CSS (DataTables, Select2, Leaflet + MarkerCluster + Fullscreen, dll) -->

    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.bootstrap4.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />

    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />

    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />

    

    <!-- ⚡ UPDATE CDN FULLSCREEN CSS (jsDelivr) -->

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-fullscreen/dist/leaflet.fullscreen.css" />

    

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" />

    <link rel="stylesheet" href="{{ url('assets/styles/toastr.min.css') }}">

    <link rel="stylesheet" href="{{ url('assets/styles/sweetalert2.css') }}">

    <link rel="stylesheet" href="{{ url('assets/styles/file-upload.css') }}">



    <!-- CSS Custom: Header Transparan Floating & Penyesuaian Layout -->

    <style>

        /* ════════════════════════════════════════════════════
           1. TOP NAVBAR SOLID PUTIH MODERN (STANDAR SAAS)
           ════════════════════════════════════════════════════ */
        .main-navbar,
        div.main-navbar {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e2e8f0 !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04) !important;
            position: sticky !important;
            top: 0;
            left: 0;
            right: 0;
            width: 100% !important;
            z-index: 1025;
            min-height: 60px;
        }

        .main-navbar nav.navbar {
            background: #ffffff !important;
            border: none !important;
            min-height: 60px;
            display: flex !important;
            align-items: center !important;
        }

        .main-navbar .navbar-nav {
            border-left: 1px solid #f1f5f9 !important;
            display: flex;
            align-items: center;
        }

        .main-navbar .nav-link {
            padding-top: 0.75rem !important;
            padding-bottom: 0.75rem !important;
            color: #334155 !important;
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .main-navbar .nav-link:hover {
            color: #0d9488 !important;
        }

        .main-navbar__search {
            transition: padding-left 0.3s ease;
        }

        body.sidebar-closed .main-navbar__search {
            padding-left: 62px !important;
        }

        /* ════════════════════════════════════════════════════

           2. SIDEBAR TOGGLE & SLIDE ANIMATION

           ════════════════════════════════════════════════════ */

        .main-sidebar,

        aside.main-sidebar {

            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;

            z-index: 1070;

        }



        .main-content,

        main.main-content {

            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1), max-width 0.3s cubic-bezier(0.4, 0, 0.2, 1), flex 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;

        }



        /* Floating Toggle Button (Muncul saat Sidebar Tertutup ke Samping Kiri) */

        .btn-floating-sidebar-toggle {

            position: fixed;

            top: 12px;

            left: 14px;

            z-index: 1060;

            width: 36px;

            height: 36px;

            border-radius: 8px;

            background: #ffffff;

            border: 1px solid #cbd5e1;

            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);

            display: none;

            align-items: center;

            justify-content: center;

            color: #334155;

            cursor: pointer;

            transition: all 0.2s ease;

        }

        .btn-floating-sidebar-toggle:hover {

            background: #0d9488;

            color: #ffffff;

            border-color: #0d9488;

            transform: scale(1.05);

        }



        @media (min-width: 768px) {

            /* 1. Default (Sidebar TERBUKA: Lebar Otomatis min 240px & max 280px) */

            .main-sidebar,

            aside.main-sidebar {

                width: max-content !important;

                min-width: 240px !important;

                max-width: 280px !important;

                transform: translateX(0);

                box-shadow: 0 0 15px rgba(0, 0, 0, 0.04) !important;

            }



            /* 2. GESER KONTEN UTAMA SECARA FLEKSIBEL SESUAI LEBAR AKTUAL SIDEBAR */

            .main-content,

            main.main-content {

                margin-left: var(--sidebar-actual-width, 255px) !important;

                width: calc(100% - var(--sidebar-actual-width, 255px)) !important;

                max-width: calc(100% - var(--sidebar-actual-width, 255px)) !important;

                flex: 0 0 calc(100% - var(--sidebar-actual-width, 255px)) !important;

                padding-top: 0 !important;

            }



            /* 3. Saat Sidebar DITUTUP (Menutup ke samping kiri) */

            body.sidebar-closed .main-sidebar,

            body.sidebar-closed aside.main-sidebar {

                transform: translateX(-100%) !important;

                box-shadow: none !important;

            }



            body.sidebar-closed .main-content,

            body.sidebar-closed main.main-content {

                margin-left: 0 !important;

                width: 100% !important;

                max-width: 100% !important;

                flex: 0 0 100% !important;

            }



            body.sidebar-closed .btn-floating-sidebar-toggle {

                display: flex !important;

            }



            /* Tata Letak Item Menu Sidebar: Flex, Teks Auto & Badge Rapi */

            .main-sidebar .nav .nav-item .nav-link {

                padding: 0.65rem 0.95rem !important;

                font-size: 0.83rem !important;

                display: flex !important;

                align-items: center !important;

            }



            .main-sidebar .nav .nav-item .nav-link > span:not(.sidebar-badge-pill) {

                white-space: nowrap !important;

                overflow: hidden !important;

                text-overflow: ellipsis !important;

                flex: 1 1 auto !important;

                min-width: 0 !important;

            }



            .main-sidebar .nav .nav-item .nav-link i {

                margin-right: 10px !important;

                flex-shrink: 0 !important;

            }



            .sidebar-badge-pill {

                flex-shrink: 0 !important;

                margin-left: 8px !important;

                white-space: nowrap !important;

            }

        }



        @media (max-width: 767.98px) {

            .btn-floating-sidebar-toggle {

                display: flex !important;

            }

            .main-sidebar {

                transform: translateX(-100%);

            }

            .main-sidebar.open {

                transform: translateX(0) !important;

            }

        }



        /* 4. TINGGIKAN BOX PETA LEAFLET */

        #map-bantuan {

            height: 580px !important;

            min-height: 500px !important;

            border-radius: 8px !important;

        }

    

        /* ════════════════════════════════════════════════════

           5. STANDARISASI MODERN UI: BADGES, STAT CARDS & TABLES

           ════════════════════════════════════════════════════ */

        /* Soft Pill Badges */

        .badge-soft-success {

            background-color: #dcfce7 !important;

            color: #15803d !important;

            border: 1px solid #bbf7d0 !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }

        .badge-soft-warning {

            background-color: #fef9c3 !important;

            color: #854d0e !important;

            border: 1px solid #fef08a !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }

        .badge-soft-danger {

            background-color: #fee2e2 !important;

            color: #991b1b !important;

            border: 1px solid #fecaca !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }

        .badge-soft-info {

            background-color: #e0f2fe !important;

            color: #0369a1 !important;

            border: 1px solid #bae6fd !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }

        .badge-soft-primary {

            background-color: #ede9fe !important;

            color: #5b21b6 !important;

            border: 1px solid #ddd6fe !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }

        .badge-soft-secondary {

            background-color: #f1f5f9 !important;

            color: #475569 !important;

            border: 1px solid #e2e8f0 !important;

            font-weight: 600 !important;

            padding: 4px 10px !important;

            border-radius: 50rem !important;

            font-size: 0.78rem !important;

            display: inline-flex;

            align-items: center;

            gap: 4px;

        }



        /* Modern KPI Hero Cards */

        .hero-metric-card {

            border: none !important;

            border-radius: 12px !important;

            transition: all 0.25s ease-in-out !important;

            overflow: hidden;

            position: relative;

            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);

            background: #ffffff;

        }

        .hero-metric-card:hover {

            transform: translateY(-3px);

            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.09) !important;

        }

        .hero-metric-icon {

            width: 48px;

            height: 48px;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 22px;

            flex-shrink: 0;

        }

        .hero-metric-value {

            font-size: 1.55rem;

            font-weight: 800;

            line-height: 1.2;

            letter-spacing: -0.5px;

            color: #1e293b;

        }

        .hero-metric-title {

            font-size: 0.78rem;

            text-transform: uppercase;

            letter-spacing: 0.5px;

            font-weight: 700;

            color: #64748b;

            margin-bottom: 2px;

        }

        .hero-metric-badge {

            font-size: 0.72rem;

            font-weight: 600;

            display: inline-flex;

            align-items: center;

            padding: 2px 8px;

            border-radius: 20px;

        }



        /* Modern Table Card */

        .card-modern {

            border: none !important;

            border-radius: 12px !important;

            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04) !important;

            overflow: hidden;

            background: #ffffff;

        }

        .card-modern .card-header {

            background-color: #ffffff !important;

            border-bottom: 1px solid #f1f5f9 !important;

            padding: 1rem 1.25rem !important;

        }

        .table-modern {

            border-collapse: separate !important;

            border-spacing: 0 !important;

            width: 100% !important;

        }

        .table-modern thead th {

            background: #f8fafc !important;

            color: #475569 !important;

            font-size: 0.8rem !important;

            text-transform: uppercase !important;

            letter-spacing: 0.6px !important;

            font-weight: 700 !important;

            border-top: none !important;

            border-bottom: 1px solid #e2e8f0 !important;

            padding: 12px 14px !important;

            white-space: nowrap;

        }

        .table-modern tbody tr {

            transition: background-color 0.15s ease;

        }

        .table-modern tbody tr:hover {

            background-color: #f8fafc !important;

        }

        .table-modern tbody td {

            padding: 11px 14px !important;

            vertical-align: middle !important;

            border-bottom: 1px solid #f1f5f9 !important;

            font-size: 0.88rem !important;

        }



        /* Action Buttons */

        .btn-action-circle {

            width: 32px;

            height: 32px;

            padding: 0;

            border-radius: 50%;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            font-size: 13px;

            transition: all 0.2s ease;

            box-shadow: 0 2px 4px rgba(0,0,0,0.06);

        }

        .btn-action-circle:hover {

            transform: scale(1.08);

        }


        /* ════════════════════════════════════════════════════
           6. STANDARISASI MODERN SELECT2 & FORM FILTER
           ════════════════════════════════════════════════════ */
        /* Card Filter Modern Bersih */
        .card-filter-modern {
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            background: #ffffff !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03) !important;
            overflow: hidden;
        }

        /* Label Filter Seragam & Tegas */
        .filter-label-clean {
            font-size: 11px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            color: #334155 !important;
            margin-bottom: 4px !important;
            display: flex;
            align-items: center;
        }

        /* Kontainer Select2 (Single & Multi) - RAMPING 38px PRESISI */
        .select2-container .select2-selection--multiple,
        .select2-container .select2-selection--single {
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            min-height: 38px !important;
            background-color: #ffffff !important;
            transition: all 0.2s ease-in-out !important;
            box-sizing: border-box !important;
        }

        /* Single Select Ramping 38px */
        .select2-container .select2-selection--single {
            height: 38px !important;
            padding: 0 10px !important;
            display: flex !important;
            align-items: center !important;
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 0 !important;
            color: #334155 !important;
            font-size: 13px !important;
            font-weight: 500 !important;
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            top: 1px !important;
            right: 8px !important;
        }

        /* Multi Select Ramping 38px */
        .select2-container .select2-selection--multiple {
            min-height: 38px !important;
            max-height: 76px !important;
            padding: 2px 6px !important;
            display: flex !important;
            align-items: center !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }

        .select2-container .select2-selection--multiple::-webkit-scrollbar {
            width: 4px;
        }

        .select2-container .select2-selection--multiple::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .select2-container .select2-selection--multiple .select2-selection__rendered {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            line-height: 1 !important;
            overflow: hidden !important;
        }

        /* Efek Focus Select2 (Aksen Teal Lembut) */
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--multiple,
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #0d9488 !important;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15) !important;
            outline: none !important;
        }

        /* Badge / Pill Pilihan Multi-Select (Teal Soft Pill - Ultra Compact) */
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #f0fdfa !important;
            border: 1px solid #99f6e4 !important;
            color: #0f766e !important;
            border-radius: 5px !important;
            padding: 1px 7px !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            margin: 2px 4px 2px 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            height: 22px !important;
            line-height: 20px !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #0d9488 !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            margin-right: 4px !important;
            border: none !important;
            background: transparent !important;
            line-height: 1 !important;
            transition: color 0.15s ease !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #e11d48 !important;
        }

        /* Input pencarian di dalam Select2 Multi */
        .select2-container .select2-search--inline {
            flex-grow: 1 !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .select2-container .select2-search--inline .select2-search__field {
            margin: 2px 0 !important;
            font-size: 12.5px !important;
            color: #334155 !important;
            height: 22px !important;
            line-height: 22px !important;
            font-family: inherit !important;
            max-width: 100% !important;
            width: 100% !important;
            min-width: 30px !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            padding: 0 !important;
            border: none !important;
        }

        /* Dropdown Hasil Pencarian Select2 */
        .select2-dropdown {
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important;
            overflow: hidden !important;
            z-index: 1065 !important;
        }

        .select2-container--default .select2-results__option {
            padding: 7px 12px !important;
            font-size: 13px !important;
            color: #334155 !important;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #0d9488 !important;
            color: #ffffff !important;
        }

        .select2-container--default .select2-results__option[aria-selected="true"] {
            background-color: #f0fdfa !important;
            color: #0f766e !important;
            font-weight: 600 !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__clear,
        .select2-container--default .select2-selection--single .select2-selection__clear {
            color: #94a3b8 !important;
            font-size: 15px !important;
            margin-right: 6px !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__clear:hover,
        .select2-container--default .select2-selection--single .select2-selection__clear:hover {
            color: #e11d48 !important;
        }
    </style>



    <!-- Stack Style untuk Injeksi CSS Khusus dari Blade Child -->

    @stack('styles')

</head>



<body class="h-100">

    <!-- Tombol Buka/Tutup Sidebar (Muncul saat Sidebar Ditutup atau di Layar Kecil) -->

    <button type="button" class="btn-floating-sidebar-toggle btn-toggle-sidebar" title="Buka Menu Samping">

        <i class="fas fa-bars"></i>

    </button>

    <div class="container-fluid">

        <div class="row">

            @yield('print')



            @include('dashboard.sidebar')



            <main class="main-content col-lg-10 col-md-9 col-sm-12 p-0 offset-lg-2 offset-md-3">

                <!-- Main Navbar (Transparan & Floating) -->

                <div class="main-navbar sticky-top bg-white">

                    <nav class="navbar align-items-stretch navbar-light flex-md-nowrap p-0">

                        

                        <!-- 1. BAGIAN KIRI: Breadcrumb Halaman Dinamis -->
                        <div class="main-navbar__search w-100 d-none d-md-flex d-lg-flex align-items-center pl-4">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb m-0 p-0 bg-transparent align-items-center" style="font-size: 13px;">
                                    <li class="breadcrumb-item">
                                        <a href="{{ url('/dashboard') }}" class="text-secondary d-inline-flex align-items-center font-weight-medium" style="text-decoration: none; color: #64748b;">
                                            <i class="fas fa-home mr-1.5" style="color: #94a3b8; font-size: 12px;"></i>
                                            <span>Utama</span>
                                        </a>
                                    </li>
                                    <li class="breadcrumb-item active d-inline-flex align-items-center" aria-current="page">
                                        <span class="badge px-2.5 py-1 font-weight-bold" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; font-size: 12px; border-radius: 6px;">
                                            @yield('title', 'Dashboard')
                                        </span>
                                    </li>
                                </ol>
                            </nav>
                        </div>

                        <!-- 2. BAGIAN KANAN: Profil & Logo Banyuwangi -->

                        <ul class="navbar-nav border-left flex-row ml-auto">

                            <li class="nav-item dropdown">

                                <a class="nav-link dropdown-toggle text-nowrap px-3" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">

                                    

                                    <!-- Menampilkan Logo Banyuwangi -->

                                    <img class="user-avatar mr-2" src="/images/logo-banyuwangi.png" alt="Logo Banyuwangi" style="width: 35px; height: 35px; object-fit: contain;">

                                    

                                    <span class="d-none d-md-inline-block">{{ $user->name ?? 'Admin' }}</span>

                                </a>

                                <div class="dropdown-menu dropdown-menu-small">

                                    <a class="dropdown-item" href="#" data-toggle="modal" data-target="#profile">

                                        <i class="material-icons">&#xE7FD;</i> Profile

                                    </a>

                                    <div class="dropdown-divider"></div>

                                    <a class="dropdown-item text-danger btn-logout" href="javascript:void(0)">

                                        <i class="material-icons text-danger">&#xE879;</i> Logout

                                    </a>

                                </div>

                            </li>

                        </ul>

                        <nav class="nav">

                            <a href="#" class="nav-link nav-link-icon toggle-sidebar d-md-inline d-lg-none text-center border-left" data-toggle="collapse" data-target=".header-navbar" aria-expanded="false" aria-controls="header-navbar">

                                <i class="material-icons">&#xE5D2;</i>

                            </a>

                        </nav>

                    </nav>

                </div>



                @yield('content')



                <!-- Footer -->

                <footer class="main-footer d-flex p-2 px-3 bg-white border-top">

                    <ul class="nav">

                        <li class="nav-item">

                            <a class="nav-link" href="{{ url('') }}">Home</a>

                        </li>

                        <li class="nav-item">

                            <a class="nav-link" href="{{ route('dashboard.about') }}">Tentang Sistem &amp; Metodologi</a>

                        </li>

                    </ul>

                    <span class="copyright ml-auto my-auto mr-2">Copyright © {{ date('Y') }}

                        <a href="https://www.instagram.com/dispertabwi/?hl=id" target="_blank" rel="noopener noreferrer">Dispertapang & ITernity-ITC</a>

                    </span>

                </footer>

            </main>

        </div>

    </div>



    <!-- ========================================== -->

    <!-- SCRIPT LOADER (SESUAI URUTAN SEHARUSNYA)  -->

    <!-- ========================================== -->



    <!-- 1. jQuery DULU (Tunggal & Utama) -->

    <script src="{{ url('assets/scripts/jquery-3.6.1.min.js') }}"></script>



    <!-- 2. Popper.js & Bootstrap 4 Bundle -->

    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js" integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49" crossorigin="anonymous"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-Fy6S3B9q64WdZWQUiU+q4/2Lc9npb8tCaSX9FK7E8HnRr0Jz8D6OP9dO5Vg3Q9ct" crossorigin="anonymous"></script>



    <!-- 3. DataTables Core JS -->

    <script src="https://cdn.datatables.net/2.0.7/js/dataTables.js"></script>



    <!-- 4. DataTables Bootstrap Integration JS -->

    <script src="https://cdn.datatables.net/2.0.7/js/dataTables.bootstrap4.min.js"></script>



    <!-- 5. Select2 JS -->

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>



    <!-- 6. Chart.js & Shards UI Extensions -->

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.1/Chart.min.js"></script>

    <script src="https://unpkg.com/shards-ui@latest/dist/js/shards.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sharrre/2.0.1/jquery.sharrre.min.js"></script>

    <script src="{{ url('assets/scripts/extras.1.1.0.min.js') }}"></script>

    <script src="{{ url('assets/scripts/shards-dashboards.1.1.0.min.js') }}"></script>



    <!-- 7. Leaflet (Peta / GIS) + MarkerCluster + Fullscreen Plugin -->

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

    <script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>

    

    <!-- ⚡ UPDATE CDN FULLSCREEN JS (jsDelivr) -->

    <script src="https://cdn.jsdelivr.net/npm/leaflet-fullscreen/dist/Leaflet.fullscreen.min.js"></script>



    <!-- 8. jQuery Cookie (Harus SEBELUM getAuthorization & helper-api.js) -->

    <script src="{{ url('assets/scripts/jquery-cookie.min.js') }}"></script>



    <!-- 9. Global Variable & Auth Helper -->

    <script>

        function get_api_url() {

            return "<?php echo url('api/'); ?>";

        }

        var BASE_URL = "{{ url('') }}";



        function getAuthorization() {

            var tokenName = "{{ config('app.api_token', 'sinorma-access-token') }}";

            var token = Cookies.get(tokenName) || Cookies.get('sinorma-access-token');

            return token ? "Bearer " + token : "";

        }

    </script>



    <!-- 10. helper-api.js -->

    <script src="{{ url('assets/scripts/helper-api.js') }}"></script>



    <!-- 11. Toastr & SweetAlert2 -->

    <script src="{{ url('assets/scripts/toastr.min.js') }}"></script>

    <script src="{{ url('assets/scripts/sweetalert2.js') }}"></script>



    <!-- 12. Utilities & Extra Libraries -->

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

    <script src="{{ url('assets/scripts/file-upload.js') }}"></script>

    <script async defer src="https://buttons.github.io/buttons.js"></script>



    <!-- Injeksi Script dari Halaman Anak -->

    @stack('script')
    @stack('scripts')



    <!-- 13. System Global Scripts (Logout & DataTable Fix) -->

    <script>

        $(document).ready(function() {

            // Matikan alert browser popup bawaan DataTables (https://datatables.net/tn/7)

            if (typeof $.fn !== 'undefined' && typeof $.fn.dataTable !== 'undefined') {

                $.fn.dataTable.ext.errMode = 'none';

            }



            // Tangani error 401 (Unauthorized) / sesi token expired secara elegan

            $(document).ajaxError(function(event, jqXHR, ajaxSettings, thrownError) {

                if (jqXHR.status === 401) {

                    if (!window.sessionExpiredModalShown) {

                        window.sessionExpiredModalShown = true;

                        if (typeof Swal !== 'undefined') {

                            Swal.fire({

                                icon: 'warning',

                                title: 'Sesi Telah Berakhir',

                                text: 'Sesi login Anda telah kedaluwarsa atau belum terverifikasi. Silakan login kembali.',

                                confirmButtonColor: '#15803d',

                                confirmButtonText: 'Login Kembali'

                            }).then(() => {

                                window.location.href = "{{ route('auth.login') }}";

                            });

                        } else {

                            window.location.href = "{{ route('auth.login') }}";

                        }

                    }

                }

            });



            // Fix Style Tombol DataTables

            function change_datatable_button() {

                $('.dt-button').removeClass("dt-button");

            }

            change_datatable_button();



            // Inisialisasi State Sidebar dari LocalStorage (Default: Terbuka)

            (function() {

                if ($(window).width() >= 768) {

                    var savedState = localStorage.getItem('sinorma_sidebar_state');

                    if (savedState === 'closed') {

                        $('body').addClass('sidebar-closed');

                    }

                }

            })();



            // Handler Buka / Tutup Sidebar ke Samping Kiri

            $(document).on('click', '.btn-toggle-sidebar', function (e) {

                e.preventDefault();

                if ($(window).width() >= 768) {

                    $('body').toggleClass('sidebar-closed');

                    var isClosed = $('body').hasClass('sidebar-closed');

                    localStorage.setItem('sinorma_sidebar_state', isClosed ? 'closed' : 'open');

                    

                    // Invalidate Leaflet maps agar resize lancar tanpa glitch

                    setTimeout(function() {

                        if (typeof globalMap !== 'undefined' && globalMap) {

                            globalMap.invalidateSize();

                        }

                        if (typeof map !== 'undefined' && map) {

                            map.invalidateSize();

                        }

                    }, 320);

                } else {

                    $('.main-sidebar').toggleClass('open');

                }

            });



            // Sinkronisasi Dinamis Lebar Aktual Sidebar ke Konten Utama (Min 240px, Max 280px)

            function syncSidebarWidth() {

                if ($(window).width() >= 768) {

                    var $sidebar = $('.main-sidebar');

                    if ($sidebar.length && !$('body').hasClass('sidebar-closed')) {

                        var actualWidth = $sidebar.outerWidth();

                        if (actualWidth >= 240 && actualWidth <= 285) {

                            document.documentElement.style.setProperty('--sidebar-actual-width', actualWidth + 'px');

                        } else if (actualWidth < 240) {

                            document.documentElement.style.setProperty('--sidebar-actual-width', '240px');

                        } else if (actualWidth > 280) {

                            document.documentElement.style.setProperty('--sidebar-actual-width', '280px');

                        }

                    }

                }

            }

            syncSidebarWidth();

            $(window).on('resize', syncSidebarWidth);



            // Handler Event Logout Global

            $(document).on('click', '.btn-logout', function(e) {

                e.preventDefault();



                Swal.fire({

                    title: 'Logout?',

                    text: 'Anda ingin melakukan logout!',

                    icon: 'warning',

                    showCancelButton: true,

                    confirmButtonColor: '#3085d6',

                    cancelButtonColor: '#d33',

                    confirmButtonText: 'Ya, logout!',

                    cancelButtonText: 'Tidak'

                }).then((result) => {

                    if (result.isConfirmed) {

                        apiRequest("POST", "{{ route('api.logout') }}", {}, function(req) {

                            var pesan = req.message;

                            if (req.error == true) {

                                Swal.fire('Gagal melakukan logout!', pesan, 'error');

                            } else {

                                var tokenName = "{{ config('app.api_token', 'sinorma-access-token') }}";

                                Cookies.remove(tokenName, { path: '/' });

                                Cookies.remove("sinorma-access-token", { path: '/' });

                                window.location.href = "{{ route('auth.login') }}";

                            }

                        }, function(xhr, status, err) {

                            window.location.href = "{{ route('auth.login') }}";

                        });

                    }

                });

            });

        });

    </script>

</body>



</html>