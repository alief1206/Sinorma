<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas - SINORMATANI Pemkab Banyuwangi</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">
    
    <!-- Bootstrap CSS -->
    <link href="{{ url('assets/styles/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ url('assets/styles/toastr.min.css') }}" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gov-green-dark: #0f3d22;
            --gov-green-primary: #15803d;
            --gov-green-light: #22c55e;
            --gov-gold: #eab308;
        }

        /* 1. Base Body with Solid Fallback & Hardware-Accelerated Isolated Background */
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #0b2917; /* Solid fallback tanpa blur glitch */
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            color: #1e293b;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Dedicated fixed background layer to prevent full-screen repaint & tearing */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(11, 41, 23, 0.94) 0%, rgba(21, 128, 61, 0.88) 100%),
                        url("/assets/images/bg-sinorma.jpg") center/cover no-repeat;
            z-index: -1;
            transform: translateZ(0);
            -webkit-transform: translateZ(0);
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            will-change: transform;
            pointer-events: none;
        }

        /* 2. Login Card with GPU Acceleration & Anti-Flicker */
        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 460px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.4);
            position: relative;
            z-index: 1;

            /* Hardware acceleration: isolate layer on GPU to eliminate flickering */
            transform: translateZ(0);
            -webkit-transform: translateZ(0);
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            perspective: 1000px;
            will-change: transform, opacity;

            animation: fadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translate3d(0, 10px, 0);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        .login-header {
            background-color: #f8fafc;
            padding: 28px 24px 20px 24px;
            text-align: center;
            border-bottom: 1px solid #edf2f7;
            position: relative;
        }

        .logo-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 14px;
        }

        .logo-bwi {
            height: 48px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 3px rgba(0,0,0,0.1));
        }

        .logo-divider {
            width: 1.5px;
            height: 38px;
            background-color: #cbd5e1;
        }

        .logo-sinorma {
            height: 34px;
            width: auto;
            object-fit: contain;
        }

        .brand-gov-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--gov-green-primary);
            letter-spacing: 0.6px;
            margin-bottom: 2px;
            line-height: 1.2;
        }

        .brand-dept-title {
            font-size: 0.76rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 2px;
            letter-spacing: 0.3px;
        }

        .brand-sys-title {
            font-size: 0.70rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 0;
        }

        .login-body {
            padding: 28px 28px 24px 28px;
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }

        .input-group-text {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
            font-size: 0.9rem;
        }

        /* 3. Targeted transitions to prevent repaint loops */
        .form-control {
            border-color: #e2e8f0;
            font-size: 0.88rem;
            padding: 10px 14px;
            border-radius: 8px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--gov-green-primary);
            box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.15);
        }

        /* Fix autofill repaint loop & background glitch */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #ffffff inset !important;
            -webkit-text-fill-color: #1e293b !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .btn-login {
            background: linear-gradient(135deg, #15803d 0%, #0f3d22 100%);
            border: none;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.92rem;
            padding: 11px 16px;
            border-radius: 8px;
            width: 100%;
            transition: background 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 4px 12px rgba(21, 128, 61, 0.25);
            transform: translateZ(0);
            -webkit-transform: translateZ(0);
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #166534 0%, #0b2917 100%);
            color: #ffffff;
            transform: translate3d(0, -1px, 0);
            box-shadow: 0 6px 16px rgba(21, 128, 61, 0.35);
        }

        .btn-toggle-pwd {
            border-color: #e2e8f0;
            background-color: #f8fafc;
            color: #64748b;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .btn-toggle-pwd:hover {
            color: var(--gov-green-primary);
            background-color: #edf2f7;
        }

        .security-notice {
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.45;
            text-align: center;
            margin-top: 18px;
        }

        .alsintan-shortcut {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 12px 14px;
            text-align: center;
            margin-top: 20px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #64748b;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            margin-top: 14px;
            transition: color 0.15s ease;
        }
        .back-link:hover {
            color: var(--gov-green-primary);
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="login-card" style="will-change: transform, opacity; -webkit-backface-visibility: hidden; backface-visibility: hidden; transform: translateZ(0);">
        
        <!-- Header Instansi Resmi -->
        <div class="login-header">
            <div class="logo-group">
                <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" class="logo-bwi">
                <div class="logo-divider"></div>
                <img src="/assets/images/logo-sinorma-crop.png" alt="Logo SINORMATANI" class="logo-sinorma">
            </div>
            
            <h6 class="brand-gov-title">PEMERINTAH KABUPATEN BANYUWANGI</h6>
            <h5 class="brand-dept-title">DINAS PERTANIAN DAN PANGAN</h5>
            <p class="brand-sys-title">Sistem Informasi Monitoring Bantuan Pertanian (SINORMATANI)</p>
        </div>

        <!-- Form Login -->
        <div class="login-body">
            
            <div class="mb-3 text-center">
                <span class="badge badge-light px-3 py-1 font-weight-bold" style="color: #15803d; background-color: #dcfce7; border: 1px solid #bbf7d0; font-size: 0.76rem; border-radius: 20px;">
                    <i class="fas fa-lock mr-1"></i> PORTAL LOGIN PEGAWAI / APARATUR
                </span>
            </div>

            <form id="formLogin" onsubmit="return false;">
                
                <!-- Email Input -->
                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope text-muted mr-1"></i> Alamat Email Dinas
                    </label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-at"></i></span>
                        </div>
                        <input type="email" id="email" name="email" class="form-control" placeholder="nama@banyuwangikab.go.id" required autofocus>
                    </div>
                </div>

                <!-- Password Input with Toggle Eye -->
                <div class="form-group mb-4">
                    <label for="password" class="form-label d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-key text-muted mr-1"></i> Kata Sandi</span>
                    </label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        </div>
                        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-toggle-pwd" id="btnTogglePassword" title="Tampilkan / Sembunyikan Kata Sandi">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Login Button -->
                <button type="button" class="btn btn-login mb-2" id="btnLogin">
                    <i class="fas fa-sign-in-alt mr-1"></i> Masuk ke Sistem
                </button>

            </form>

            <!-- Maklumat Keamanan (Security Notice) -->
            <div class="security-notice">
                <i class="fas fa-shield-alt text-success mr-1"></i>
                <strong>Sistem Terbatas:</strong> Hanya dapat diakses oleh aparatur berwenang Pemerintah Kabupaten Banyuwangi. Segala aktivitas akses tercatat dan dipantau sesuai peraturan perundang-undangan.
            </div>

            <!-- Pintasan Cepat ke Form Alsintan Mandiri -->
            <div class="alsintan-shortcut">
                <div class="small font-weight-bold text-dark mb-1">
                    Petugas Lapangan / Pengelola Poktan?
                </div>
                <a href="{{ route('alsintan.public.create') }}" class="btn btn-sm btn-outline-success font-weight-bold" style="border-radius: 20px; padding: 4px 14px;">
                    <i class="fas fa-tractor mr-1"></i> Form Laporan Alsintan &rarr;
                </a>
            </div>

            <!-- Kembali ke Beranda -->
            <div class="text-center mt-3">
                <a href="{{ url('/') }}" class="back-link">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda Depan
                </a>
            </div>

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

            // 1. Bersihkan token lama/basi saat membuka halaman login untuk mencegah infinite redirect loop
            const tokenKey = '{{ config("app.api_token", "sinorma-access-token") }}';
            Cookies.remove(tokenKey, { path: '/' });
            Cookies.remove('sinorma-access-token', { path: '/' });

            // 2. Toggle Lihat / Sembunyikan Password
            $('#btnTogglePassword').on('click', function() {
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
                const originalHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');

                const url = `{{ route('api.login') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res && res.status) {
                        const isHttps = window.location.protocol === 'https:';
                        const cookieOpts = {
                            expires: 10, // 10 hari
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
                        btn.prop('disabled', false).html(originalHtml);
                    }
                }, (xhr, status, err) => {
                    btn.prop('disabled', false).html(originalHtml);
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
