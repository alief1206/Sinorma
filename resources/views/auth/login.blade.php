<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas - SINORMATANI Pemkab Banyuwangi</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">
    
    <!-- Bootstrap CSS & Toastr -->
    <link href="{{ url('assets/styles/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ url('assets/styles/toastr.min.css') }}" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gov-green-dark: #0f3d22;
            --gov-green-primary: #15803d;
            --gov-green-light: #22c55e;
            --gov-green-deep: #14532d;
            --bg-sage-light: #EDF2EE;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #EDF2EE;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
            color: #1e293b;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 18% 15%, rgba(187, 247, 208, 0.40) 0%, transparent 48%),
                        radial-gradient(circle at 82% 85%, rgba(167, 243, 208, 0.35) 0%, transparent 45%),
                        radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.50) 0%, transparent 70%),
                        linear-gradient(135deg, rgba(246, 249, 246, 0.94) 0%, rgba(237, 242, 238, 0.92) 50%, rgba(225, 238, 228, 0.94) 100%),
                        url("/assets/images/bg-sinorma.jpg") center/cover no-repeat;
            z-index: -1;
            pointer-events: none;
        }

        /* Login Card: Proporsional, Elegan & Rapi */
        .login-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 45px -12px rgba(15, 61, 34, 0.12),
                        0 8px 24px -4px rgba(15, 61, 34, 0.06),
                        0 0 0 1px rgba(22, 101, 52, 0.06);
            width: 100%;
            max-width: 430px;
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.9);
            position: relative;
            z-index: 1;
            padding: 36px 32px 28px 32px;
            animation: fadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 28px 20px 22px 20px;
                border-radius: 20px;
                max-width: 100%;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translate3d(0, 14px, 0) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0) scale(1);
            }
        }

        .logo-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .logo-bwi {
            height: 44px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.08));
        }

        .logo-divider {
            width: 1.5px;
            height: 34px;
            background-color: #cbd5e1;
        }

        .logo-sinorma {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .gov-sub-title {
            font-size: 0.78rem;
            font-weight: 800;
            color: #15803d;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .dept-title {
            font-size: 0.88rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: 0.3px;
            margin-bottom: 3px;
            text-transform: uppercase;
        }

        .system-sub {
            font-size: 0.70rem;
            color: #64748b;
            margin-bottom: 14px;
            line-height: 1.35;
        }

        .portal-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #15803d;
            font-size: 0.70rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding: 5px 14px;
            border-radius: 50px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .form-label-custom {
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Modern Input Styling */
        .input-custom-wrap {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            transition: all 0.2s ease;
            overflow: hidden;
        }

        .input-custom-wrap:focus-within {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
        }

        .input-icon-lead {
            padding: 10px 0 10px 14px;
            color: #94a3b8;
            font-size: 0.90rem;
            display: flex;
            align-items: center;
        }

        .form-control-custom {
            border: none;
            outline: none;
            background: transparent;
            padding: 10px 12px;
            font-size: 0.86rem;
            color: #1e293b;
            width: 100%;
        }

        .form-control-custom::placeholder {
            color: #94a3b8;
        }

        .btn-eye-toggle {
            border: none;
            border-left: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #64748b;
            padding: 10px 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            font-size: 0.85rem;
        }

        .btn-eye-toggle:hover {
            background: #f1f5f9;
            color: #15803d;
        }

        /* Tombol Masuk ke Sistem Hijau Tua Elegan */
        .btn-submit-login {
            background-color: #14532d;
            border: none;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.90rem;
            padding: 12px 18px;
            border-radius: 12px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
            margin-bottom: 14px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(20, 83, 45, 0.28);
            cursor: pointer;
        }

        .btn-submit-login:hover {
            background-color: #0f3d22;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(20, 83, 45, 0.38);
            color: #ffffff;
        }

        .btn-submit-login:disabled {
            opacity: 0.75;
            cursor: not-allowed;
            transform: none;
        }

        /* Kotak Info Sistem Terbatas */
        .notice-restricted-box {
            border: 1px dashed #cbd5e1;
            background-color: #f8fafc;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 0.70rem;
            color: #64748b;
            line-height: 1.45;
            text-align: center;
            margin-bottom: 14px;
        }

        .notice-restricted-box strong {
            color: #1e293b;
        }

        /* Shortcut Box Alsintan di Bawah Tombol Login */
        .alsintan-shortcut-card {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 14px;
            padding: 12px 14px;
            text-align: center;
            margin-bottom: 16px;
        }

        .alsintan-shortcut-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .btn-alsintan-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background-color: #ffffff;
            border: 1.5px solid #22c55e;
            color: #15803d;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 6px 18px;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(34, 197, 94, 0.12);
        }

        .btn-alsintan-pill:hover {
            background-color: #15803d;
            border-color: #15803d;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(21, 128, 61, 0.25);
        }

        .back-link-bottom {
            display: block;
            text-align: center;
            color: #64748b;
            font-size: 0.76rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .back-link-bottom:hover {
            color: #15803d;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="login-card">
        
        <!-- Header Logo & Identitas Pertanian Banyuwangi -->
        <div class="text-center">
            <div class="logo-group">
                <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" class="logo-bwi">
                <div class="logo-divider"></div>
                <img src="/assets/images/logo-sinorma-crop.png" alt="Logo SINORMATANI" class="logo-sinorma">
            </div>
            
            <div class="gov-sub-title">PEMERINTAH KABUPATEN BANYUWANGI</div>
            <div class="dept-title">DINAS PERTANIAN DAN PANGAN</div>
            <div class="system-sub">Sistem Informasi Monitoring Bantuan Pertanian (SINORMATANI)</div>
            
            <div class="portal-badge">
                <i class="fas fa-lock"></i> PORTAL LOGIN PEGAWAI / APARATUR
            </div>
        </div>

        <!-- Form Login -->
        <form id="formLogin" onsubmit="return false;">
            
            <!-- Email Input -->
            <div class="mb-3">
                <label for="email" class="form-label-custom">
                    <i class="fas fa-envelope text-secondary"></i> Alamat Email Dinas
                </label>
                <div class="input-custom-wrap">
                    <span class="input-icon-lead"><i class="fas fa-at"></i></span>
                    <input type="email" id="email" name="email" class="form-control-custom" placeholder="nama@banyuwangikab.go.id" required autofocus>
                </div>
            </div>

            <!-- Password Input with Toggle Eye -->
            <div class="mb-2">
                <label for="password" class="form-label-custom">
                    <i class="fas fa-key text-secondary"></i> Kata Sandi
                </label>
                <div class="input-custom-wrap">
                    <span class="input-icon-lead"><i class="fas fa-lock"></i></span>
                    <input type="password" id="password" name="password" class="form-control-custom" placeholder="••••••••" required>
                    <button type="button" class="btn-eye-toggle" id="btnTogglePassword" title="Lihat/Sembunyikan Sandi" tabindex="-1">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Tombol Masuk ke Sistem -->
            <button type="button" class="btn-submit-login" id="btnLogin">
                <i class="fas fa-sign-in-alt" id="btnIcon"></i>
                <span id="btnText">Masuk ke Sistem</span>
            </button>

        </form>

        <!-- Kotak Info Sistem Terbatas -->
        <div class="notice-restricted-box">
            <i class="fas fa-shield-alt text-success me-1"></i>
            <strong>Sistem Terbatas:</strong> Hanya dapat diakses oleh aparatur berwenang Pemerintah Kabupaten Banyuwangi. Segala aktivitas akses tercatat dan dipantau sesuai peraturan perundang-undangan.
        </div>

        <!-- Shortcut Form Laporan Alsintan (Dipindahkan ke Bawah Tombol Login Sesuai Mockup) -->
        <div class="alsintan-shortcut-card">
            <div class="alsintan-shortcut-label">Petugas Lapangan / Pengelola Poktan?</div>
            <a href="{{ route('alsintan.public.create') }}" class="btn-alsintan-pill">
                <i class="fas fa-tractor text-success"></i>
                <span>Form Laporan Alsintan &rarr;</span>
            </a>
        </div>

        <!-- Link Kembali ke Beranda Depan -->
        <div>
            <a href="{{ url('/') }}" class="back-link-bottom">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda Depan
            </a>
        </div>

    </div>

    <!-- Scripts -->
    <script src="{{ url('assets/scripts/jquery-3.6.1.min.js') }}"></script>
    <script src="{{ url('assets/scripts/popper.min.js') }}"></script>
    <script src="{{ url('assets/scripts/bootstrap.min.js') }}"></script>
    <script src="{{ url('assets/scripts/toastr.min.js') }}"></script>
    <script src="{{ url('assets/scripts/jquery-cookie.min.js') }}"></script>
    <script src="{{ url('assets/scripts/helper-api.js') }}"></script>

    <script>
        $(document).ready(function() {

            // 1. Bersihkan token lama/basi saat membuka halaman login
            const tokenKey = '{{ config("app.api_token", "sinorma-access-token") }}';
            Cookies.remove(tokenKey, { path: '/' });
            Cookies.remove('sinorma-access-token', { path: '/' });

            // 2. Toggle Lihat / Sembunyikan Password
            $('#btnTogglePassword').on('click', function(e) {
                e.preventDefault();
                const pwdInput = $('#password');
                const icon = $('#toggleIcon');
                if (pwdInput.attr('type') === 'password') {
                    pwdInput.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    pwdInput.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });

            // 3. Trigger submit saat menekan tombol "Enter"
            $('#email, #password').on('keydown', function(e) {
                if (e.key === 'Enter' || e.which === 13) {
                    e.preventDefault();
                    $('#btnLogin').trigger('click');
                }
            });

            // 4. Logika Login
            $('#btnLogin').on('click', function(e) {
                const email = $.trim($('[name=email]').val());
                const password = $('[name=password]').val();

                if (!email) {
                    toastr.warning('Silakan masukkan alamat email dinas Anda.');
                    $('[name=email]').focus();
                    return;
                }
                if (!password) {
                    toastr.warning('Silakan masukkan kata sandi Anda.');
                    $('[name=password]').focus();
                    return;
                }

                const data = {
                    email: email,
                    password: password
                };

                const btn = $(this);
                const btnText = $('#btnText');
                const btnIcon = $('#btnIcon');
                const originalText = btnText.text();

                btn.prop('disabled', true);
                btnIcon.attr('class', 'fas fa-spinner fa-spin');
                btnText.text('Memverifikasi...');

                const url = `{{ route('api.login') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res && res.status) {
                        const isHttps = window.location.protocol === 'https:';
                        const cookieOpts = {
                            expires: 10,
                            path: '/',
                            secure: isHttps,
                            sameSite: 'Lax'
                        };
                        const tokenKey = '{{ config("app.api_token", "sinorma-access-token") }}';
                        Cookies.set(tokenKey, res.data.token, cookieOpts);
                        Cookies.set('sinorma-access-token', res.data.token, cookieOpts);

                        toastr.success('Login berhasil! Mengalihkan ke dashboard...');
                        
                        setTimeout(function() {
                            const userRole = res.data.user.role;
                            if (userRole == 1) {
                                window.location.href = "{{ route('dashboard.index') }}";
                            } else if (userRole == 2) {
                                window.location.href = "{{ route('dashboard.data-support') }}";
                            } else {
                                window.location.href = "{{ route('dashboard.index') }}";
                            }
                        }, 500);

                    } else {
                        toastr.error(res.message || 'Login gagal. Periksa kembali email dan password.');
                        btn.prop('disabled', false);
                        btnIcon.attr('class', 'fas fa-sign-in-alt');
                        btnText.text(originalText);
                    }
                }, (xhr, status, err) => {
                    btn.prop('disabled', false);
                    btnIcon.attr('class', 'fas fa-sign-in-alt');
                    btnText.text(originalText);
                    const res = xhr.responseJSON;
                    if (res && res.message) {
                        toastr.error(res.message);
                    } else {
                        toastr.error('Terjadi kesalahan pada server. Silakan coba lagi.');
                    }
                });
            });

        });
    </script>
</body>
</html>
