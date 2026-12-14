<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin | HelmCraft Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/helmcraft.css') }}">
</head>
<body>
    <a href="#form-login" class="skip-link">Langsung ke formulir masuk</a>

    <div class="auth-page">
        <section class="auth-banner" aria-label="Identitas HelmCraft Studio">
            <div class="brand-mark">
                <span class="brand-emblem" style="background: #FFFFFF;" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 15a8 8 0 1 1 16 0v3H4v-3Z" />
                        <path d="M12 11h7" />
                    </svg>
                </span>
                <span class="brand-name" style="color: var(--pastel-lavender-ink);">HelmCraft</span>
            </div>

            <div style="max-width: 440px;">
                <h1>Studio Cat Helm & Pantauan API</h1>
                <p style="margin: 14px 0 0; font-size: 0.95rem; opacity: 0.9;">
                    Atur antrean pengecatan, lacak progres pengerjaan helm, dokumentasi foto, dan pantau telemetri REST API dalam satu ruang kerja.
                </p>
            </div>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div class="swatch-strip" aria-hidden="true">
                    <div class="swatch-chip" style="background: var(--pastel-peach); color: var(--pastel-peach-ink); border-color: var(--pastel-peach-line);">
                        Antri
                    </div>
                    <div class="swatch-chip" style="background: var(--pastel-sky); color: var(--pastel-sky-ink); border-color: var(--pastel-sky-line);">
                        Proses
                    </div>
                    <div class="swatch-chip" style="background: var(--pastel-sage); color: var(--pastel-sage-ink); border-color: var(--pastel-sage-line);">
                        Selesai
                    </div>
                </div>

                <div>
                    <a href="/monitoring" class="btn btn-secondary">Buka Monitoring API</a>
                </div>
            </div>
        </section>

        <main id="form-login" class="auth-form-pane">
            <div class="auth-card">
                <div>
                    <h2 style="margin: 0; font-family: var(--font-display); font-size: 1.6rem;">Masuk Admin Studio</h2>
                    <p style="margin: 4px 0 0; color: var(--ink-muted); font-size: 0.88rem;">
                        Gunakan akun admin yang terdaftar untuk mengelola data pesanan.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="/login" method="POST" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf

                    <div class="field">
                        <label for="email" class="field-label">Email Admin <span class="field-required">*</span></label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            placeholder="admin@helmcraft.test"
                            required
                            class="input input-mono @error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password" class="field-label">Kata Sandi <span class="field-required">*</span></label>
                        <div class="password-wrap">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                required
                                class="input input-mono @error('password') is-invalid @enderror"
                            >
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                class="password-toggle"
                                aria-pressed="false"
                                aria-controls="password"
                            >
                                Tampilkan
                            </button>
                        </div>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 4px;">
                        Masuk ke Daftar Pesanan
                    </button>
                </form>

                @if (app()->isLocal())
                    <div class="alert alert-info" style="flex-direction: column; align-items: flex-start; gap: 8px; padding: 12px 14px;">
                        <div style="font-size: 0.82rem;">
                            <strong>Akun pengembangan lokal:</strong><br>
                            <span class="input-mono" style="font-size: 0.8rem;">admin@helmcraft.test</span> / <span class="input-mono" style="font-size: 0.8rem;">password123</span>
                        </div>
                        <button type="button" id="fillDemoBtn" class="btn btn-secondary btn-sm">
                            Isi Kredensial Demo Lokal
                        </button>
                    </div>
                @endif
            </div>
        </main>
    </div>

    <script>
        (function () {
            const passInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            if (passInput && toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passInput.type === 'password';
                    passInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                });
            }

            const fillBtn = document.getElementById('fillDemoBtn');
            const emailInput = document.getElementById('email');
            if (fillBtn && emailInput && passInput) {
                fillBtn.addEventListener('click', function () {
                    emailInput.value = 'admin@helmcraft.test';
                    passInput.value = 'password123';
                    emailInput.focus();
                });
            }
        })();
    </script>
</body>
</html>
