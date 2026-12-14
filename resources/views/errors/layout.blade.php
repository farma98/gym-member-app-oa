<!DOCTYPE html>
<html lang="id">

<head>
    @php
        $appName = config('app.name', 'GMA — Gym Member App');
        $cssPath = public_path('assets/css/landing.css');
        $cssVersion = file_exists($cssPath) ? filemtime($cssPath) : '1';
        $errorCode = trim($__env->yieldContent('code', '404'));
        $errorIcon = trim($__env->yieldContent('icon', 'bx-error-circle'));
        $badgeId = trim($__env->yieldContent('badge_id', 'Kesalahan Sistem'));
        $badgeEn = trim($__env->yieldContent('badge_en', 'System Notice'));
        $titleId = trim($__env->yieldContent('title_id', 'Terjadi Kesalahan'));
        $titleEn = trim($__env->yieldContent('title_en', 'Something Went Wrong'));
        $descId = trim($__env->yieldContent('description_id', 'Silakan kembali ke beranda atau coba beberapa saat lagi.'));
        $descEn = trim($__env->yieldContent('description_en', 'Please return to the home page or try again shortly.'));
        $actionMode = trim($__env->yieldContent('action_mode', 'back'));
        $detailMsg = trim($__env->yieldContent('detail', ''));
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $errorCode }} — {{ $titleId }} | {{ $appName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon/favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}">
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('landing-theme');
                var theme = (savedTheme === 'light' || savedTheme === 'dark') ? savedTheme : 'dark';
                document.documentElement.setAttribute('data-theme', theme);

                var savedLang = localStorage.getItem('landing-lang');
                var lang = (savedLang === 'en' || savedLang === 'id') ? savedLang : 'id';
                document.documentElement.setAttribute('lang', lang);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'dark');
                document.documentElement.setAttribute('lang', 'id');
            }
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v={{ $cssVersion }}">
</head>

<body class="error-page">
    {{-- Navbar Selaras dengan Landing Page --}}
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="{{ url('/') }}" class="brand-logo">
                <span class="brand-badge"><i class="bx bx-dumbbell"></i></span>
                <span>{{ $appName }}</span>
            </a>

            <div class="nav-right">
                <div class="prefs-dropdown" id="errorPrefsDropdown">
                    <button
                        type="button"
                        class="prefs-trigger"
                        id="errorPrefsTrigger"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-label="Pengaturan Bahasa dan Tampilan"
                    >
                        <i class="bx bx-globe prefs-trigger-globe" aria-hidden="true"></i>
                        <span class="prefs-lang-code" id="errorLangCode">ID</span>
                        <span class="prefs-sep" aria-hidden="true"></span>
                        <i class="bx bx-moon prefs-trigger-theme" id="errorThemeIcon" aria-hidden="true"></i>
                        <i class="bx bx-chevron-down prefs-chevron" id="errorPrefsChevron" aria-hidden="true"></i>
                    </button>

                    <div class="prefs-menu is-hidden" id="errorPrefsMenu">
                        <div class="prefs-section-label" data-i18n="appearanceLabel">Tampilan</div>
                        <div class="prefs-theme-row">
                            <div>
                                <div class="prefs-theme-title" data-i18n="themeModeTitle">Tema Warna</div>
                                <div class="prefs-theme-sub" id="errorThemeSub">Mode Gelap</div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                class="theme-switch"
                                id="errorThemeSwitch"
                                aria-checked="true"
                                aria-label="Beralih ke Light Mode"
                            >
                                <span class="theme-switch-thumb" aria-hidden="true"></span>
                                <span class="theme-switch-icon sun" aria-hidden="true"><i class="bx bx-sun"></i></span>
                                <span class="theme-switch-icon moon" aria-hidden="true"><i class="bx bx-moon"></i></span>
                            </button>
                        </div>

                        <div class="prefs-divider"></div>

                        <div class="prefs-section-label" data-i18n="languageLabel">Bahasa</div>
                        <div class="lang-options" role="radiogroup" aria-label="Bahasa">
                            <button type="button" class="lang-option" data-lang-option="id" role="radio" aria-checked="true">
                                <span class="lang-option-left">
                                    <span class="lang-badge">ID</span>
                                    <span>Bahasa Indonesia</span>
                                </span>
                                <i class="bx bx-check lang-check" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="lang-option" data-lang-option="en" role="radio" aria-checked="false">
                                <span class="lang-option-left">
                                    <span class="lang-badge">EN</span>
                                    <span>English</span>
                                </span>
                                <i class="bx bx-check lang-check" style="display:none;" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Konten Utama Halaman Error --}}
    <main class="error-main">
        <div class="hero-grid-pattern"></div>

        <section class="error-card" role="alert">
            <div class="pill-tag" style="margin-bottom: 20px;">
                <span class="pill-dot"></span>
                <span data-i18n="badge">{{ $badgeId }}</span>
            </div>

            <div class="error-icon-wrap" aria-hidden="true">
                <i class="bx {{ $errorIcon }}"></i>
            </div>

            <div class="error-code text-gradient">{{ $errorCode }}</div>

            <h1 class="error-title" data-i18n="title">{{ $titleId }}</h1>
            <p class="error-desc" data-i18n="description">{{ $descId }}</p>

            @if ($detailMsg !== '')
                <div class="error-detail">
                    <i class="bx bx-info-circle" style="color: var(--lime); font-size: 1.05rem; flex-shrink: 0;"></i>
                    <span>{{ $detailMsg }}</span>
                </div>
            @endif

            <div class="error-actions">
                <a href="{{ url('/') }}" class="btn btn-primary">
                    <i class="bx bx-home-alt"></i>
                    <span data-i18n="backHome">Kembali ke Beranda</span>
                </a>

                @if ($actionMode === 'reload')
                    <button type="button" class="btn btn-secondary" onclick="window.location.reload()">
                        <i class="bx bx-refresh"></i>
                        <span data-i18n="reloadPage">Muat Ulang</span>
                    </button>
                @else
                    <button type="button" class="btn btn-secondary" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ url('/') }}'; }">
                        <i class="bx bx-arrow-back"></i>
                        <span data-i18n="prevPage">Halaman Sebelumnya</span>
                    </button>
                @endif
            </div>
        </section>
    </main>

    <footer class="error-footer">
        &copy; {{ date('Y') }} {{ $appName }} &bull; Powered by GMA Multi-Gym Platform
    </footer>

    <script>
        (function () {
            var appName = @json($appName);
            var errorCode = @json($errorCode);
            var dict = {
                id: {
                    badge: @json($badgeId),
                    title: @json($titleId),
                    description: @json($descId),
                    appearanceLabel: 'Tampilan',
                    themeModeTitle: 'Tema Warna',
                    darkMode: 'Mode Gelap',
                    lightMode: 'Mode Terang',
                    switchToLight: 'Beralih ke Light Mode',
                    switchToDark: 'Beralih ke Dark Mode',
                    languageLabel: 'Bahasa',
                    backHome: 'Kembali ke Beranda',
                    prevPage: 'Halaman Sebelumnya',
                    reloadPage: 'Muat Ulang',
                    prefsAria: 'Pengaturan Bahasa dan Tampilan'
                },
                en: {
                    badge: @json($badgeEn),
                    title: @json($titleEn),
                    description: @json($descEn),
                    appearanceLabel: 'Appearance',
                    themeModeTitle: 'Color Theme',
                    darkMode: 'Dark Mode',
                    lightMode: 'Light Mode',
                    switchToLight: 'Switch to Light Mode',
                    switchToDark: 'Switch to Dark Mode',
                    languageLabel: 'Language',
                    backHome: 'Back to Home',
                    prevPage: 'Previous Page',
                    reloadPage: 'Reload Page',
                    prefsAria: 'Language and Appearance Settings'
                }
            };

            var dropdown = document.getElementById('errorPrefsDropdown');
            var trigger = document.getElementById('errorPrefsTrigger');
            var menu = document.getElementById('errorPrefsMenu');
            var chevron = document.getElementById('errorPrefsChevron');
            var langCode = document.getElementById('errorLangCode');
            var themeIcon = document.getElementById('errorThemeIcon');
            var themeSub = document.getElementById('errorThemeSub');
            var themeSwitch = document.getElementById('errorThemeSwitch');
            var langButtons = document.querySelectorAll('[data-lang-option]');

            var currentTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
            var currentLang = document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'id';

            function renderUI() {
                var t = dict[currentLang] || dict.id;

                document.documentElement.setAttribute('data-theme', currentTheme);
                document.documentElement.setAttribute('lang', currentLang);
                document.title = errorCode + ' — ' + t.title + ' | ' + appName;

                if (langCode) langCode.textContent = currentLang.toUpperCase();
                if (trigger) trigger.setAttribute('aria-label', t.prefsAria);

                if (themeIcon) {
                    themeIcon.classList.toggle('bx-moon', currentTheme === 'dark');
                    themeIcon.classList.toggle('bx-sun', currentTheme === 'light');
                }
                if (themeSub) {
                    themeSub.textContent = currentTheme === 'dark' ? t.darkMode : t.lightMode;
                }
                if (themeSwitch) {
                    themeSwitch.setAttribute('aria-checked', currentTheme === 'dark' ? 'true' : 'false');
                    var label = currentTheme === 'dark' ? t.switchToLight : t.switchToDark;
                    themeSwitch.setAttribute('aria-label', label);
                    themeSwitch.setAttribute('title', label);
                }

                document.querySelectorAll('[data-i18n]').forEach(function (el) {
                    var key = el.getAttribute('data-i18n');
                    if (t[key]) el.textContent = t[key];
                });

                langButtons.forEach(function (btn) {
                    var isActive = btn.getAttribute('data-lang-option') === currentLang;
                    btn.classList.toggle('active', isActive);
                    btn.setAttribute('aria-checked', isActive ? 'true' : 'false');
                    var check = btn.querySelector('.lang-check');
                    if (check) check.style.display = isActive ? '' : 'none';
                });
            }

            function setMenuOpen(open) {
                if (!menu || !trigger || !chevron) return;
                menu.classList.toggle('is-hidden', !open);
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                chevron.classList.toggle('open', open);
            }

            if (trigger) {
                trigger.addEventListener('click', function () {
                    var isHidden = menu.classList.contains('is-hidden');
                    setMenuOpen(isHidden);
                });
            }

            if (themeSwitch) {
                themeSwitch.addEventListener('click', function () {
                    currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    try { localStorage.setItem('landing-theme', currentTheme); } catch (e) {}
                    renderUI();
                });
            }

            langButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    currentLang = btn.getAttribute('data-lang-option') === 'en' ? 'en' : 'id';
                    try { localStorage.setItem('landing-lang', currentLang); } catch (e) {}
                    renderUI();
                    setMenuOpen(false);
                });
            });

            document.addEventListener('click', function (e) {
                if (dropdown && !dropdown.contains(e.target)) {
                    setMenuOpen(false);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    setMenuOpen(false);
                }
            });

            renderUI();
        })();
    </script>
</body>

</html>
