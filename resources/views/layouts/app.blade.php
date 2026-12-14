<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HelmCraft Studio')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/helmcraft.css') }}">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
    @stack('head')
</head>
<body>
    <a href="#konten-utama" class="skip-link">Langsung ke konten utama</a>

    @php
        $isOrders = request()->is('helmcraft') || request()->is('helmcraft/*/edit');
        $isCreate = request()->is('helmcraft/create');
        $isMonitoring = request()->is('monitoring');
        $currentUser = auth()->user();
        $userInitial = $currentUser ? strtoupper(substr($currentUser->name, 0, 1)) : 'T';
    @endphp

    <header class="topbar">
        <div class="topbar-inner">
            <a href="/helmcraft" class="brand-mark">
                <span class="brand-emblem" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 15a8 8 0 1 1 16 0v3H4v-3Z" />
                        <path d="M12 11h7" />
                    </svg>
                </span>
                <span class="brand-name">HelmCraft</span>
                <span class="brand-sub">Studio Cat Helm & Telemetri</span>
            </a>

            <div class="topbar-right">
                <span class="user-chip" title="{{ $currentUser ? $currentUser->name : 'Tamu' }}">
                    <span class="user-dot" aria-hidden="true">{{ $userInitial }}</span>
                    <span class="user-chip-name">{{ $currentUser ? $currentUser->name : 'Tamu' }}</span>
                </span>
                <button
                    type="button"
                    id="topbarOrbitTrigger"
                    class="topbar-orbit-trigger"
                    aria-expanded="false"
                    aria-controls="orbitalMenuPlanets"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" />
                        <ellipse cx="12" cy="12" rx="10" ry="4.5" transform="rotate(-25 12 12)" />
                    </svg>
                    <span>Menu</span>
                </button>
            </div>
        </div>
    </header>

    <main id="konten-utama" class="main-content">
        @yield('content')
    </main>

    <div id="orbitalScrim" class="orbital-scrim" aria-hidden="true"></div>

    <div id="orbitalRingsLayer" class="orbital-rings-layer" aria-hidden="true">
        <svg class="orbital-rings" viewBox="0 0 360 360" fill="none">
            <circle cx="180" cy="180" r="114" stroke="#B8ACE6" stroke-width="1.5" stroke-dasharray="5 6" />
            <circle cx="180" cy="180" r="168" stroke="#9CC4E8" stroke-width="1.2" stroke-dasharray="3 8" />
        </svg>
    </div>

    <nav id="orbitalDock" class="orbital-dock" aria-label="Menu navigasi orbital">
        <ul id="orbitalMenuPlanets" class="orbital-planets" aria-hidden="true">
            <li class="orbital-planet-slot">
                <a
                    href="/helmcraft"
                    class="orbital-planet-btn planet-sage {{ $isOrders ? 'is-active' : '' }}"
                    @if($isOrders) aria-current="page" @endif
                    tabindex="-1"
                >
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="16" rx="3" />
                        <path d="M8 9h8M8 13h8M8 17h5" />
                    </svg>
                    <span>Pesanan</span>
                </a>
            </li>

            <li class="orbital-planet-slot">
                <a
                    href="/helmcraft/create"
                    class="orbital-planet-btn planet-peach {{ $isCreate ? 'is-active' : '' }}"
                    @if($isCreate) aria-current="page" @endif
                    tabindex="-1"
                >
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    <span>Tambah</span>
                </a>
            </li>

            <li class="orbital-planet-slot">
                <a
                    href="/monitoring"
                    class="orbital-planet-btn planet-sky {{ $isMonitoring ? 'is-active' : '' }}"
                    @if($isMonitoring) aria-current="page" @endif
                    tabindex="-1"
                >
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 13h4l3-7 4 12 3-5h4" />
                    </svg>
                    <span>Monitoring</span>
                </a>
            </li>

            <li class="orbital-planet-slot">
                @if ($currentUser)
                    <form action="/logout" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="orbital-planet-btn planet-rose" tabindex="-1">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="/login" class="orbital-planet-btn planet-lavender" tabindex="-1">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                        </svg>
                        <span>Masuk</span>
                    </a>
                @endif
            </li>
        </ul>

        <button
            type="button"
            id="orbitalHubBtn"
            class="orbital-hub"
            aria-expanded="false"
            aria-controls="orbitalMenuPlanets"
            aria-label="Buka menu navigasi orbital"
        >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="3" />
                <ellipse cx="12" cy="12" rx="10" ry="4.5" transform="rotate(-25 12 12)" />
                <ellipse cx="12" cy="12" rx="10" ry="4.5" transform="rotate(35 12 12)" />
            </svg>
            <span id="orbitalHubLabel" class="orbital-hub-label">Menu</span>
        </button>
    </nav>

    <script>
        (function () {
            const dock = document.getElementById('orbitalDock');
            const hubBtn = document.getElementById('orbitalHubBtn');
            const hubLabel = document.getElementById('orbitalHubLabel');
            const topTrigger = document.getElementById('topbarOrbitTrigger');
            const scrim = document.getElementById('orbitalScrim');
            const ringsLayer = document.getElementById('orbitalRingsLayer');
            const planetList = document.getElementById('orbitalMenuPlanets');
            const planetControls = planetList ? Array.from(planetList.querySelectorAll('a, button')) : [];

            let isOpen = false;
            let lastOpener = hubBtn;

            function setOrbitalState(nextOpen, opener) {
                isOpen = nextOpen;
                if (opener) lastOpener = opener;

                dock.classList.toggle('is-open', isOpen);
                scrim.classList.toggle('is-open', isOpen);
                ringsLayer.classList.toggle('is-open', isOpen);
                scrim.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
                planetList.setAttribute('aria-hidden', isOpen ? 'false' : 'true');

                hubBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                hubBtn.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi orbital' : 'Buka menu navigasi orbital');
                hubLabel.textContent = isOpen ? 'Tutup' : 'Menu';

                if (topTrigger) {
                    topTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                }

                planetControls.forEach(function (ctrl) {
                    ctrl.setAttribute('tabindex', isOpen ? '0' : '-1');
                });

                if (isOpen && planetControls[0]) {
                    window.setTimeout(function () { planetControls[0].focus(); }, 80);
                } else if (!isOpen && lastOpener && typeof lastOpener.focus === 'function') {
                    lastOpener.focus();
                }
            }

            if (hubBtn) {
                hubBtn.addEventListener('click', function () {
                    setOrbitalState(!isOpen, hubBtn);
                });
            }

            if (topTrigger) {
                topTrigger.addEventListener('click', function () {
                    setOrbitalState(!isOpen, topTrigger);
                });
            }

            if (scrim) {
                scrim.addEventListener('click', function () {
                    if (isOpen) setOrbitalState(false);
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && isOpen) {
                    setOrbitalState(false);
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
