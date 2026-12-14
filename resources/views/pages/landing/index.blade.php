<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $brand->name }} — Akses Multi-Gym Dalam Satu Membership</title>
    <meta name="description" content="{{ $brand->description }}">
    @if (!empty($brand->favicon_url))
        <link rel="icon" href="{{ $brand->favicon_url }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon/favicon.svg') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
    @endif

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
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}">
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>

<body x-data="landingPage()" x-init="init()" x-cloak>
    {{-- Navbar --}}
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="{{ route('landing') }}" class="brand-logo">
                @if (!empty($brand->logo_url))
                    <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" style="height:34px; width:auto; border-radius:8px; object-fit:contain;">
                @else
                    <span class="brand-badge"><i class="bx bx-dumbbell"></i></span>
                @endif
                <span>{{ $brand->name }}</span>
            </a>

            <ul class="nav-links">
                <li><a href="#fitur" x-text="t('navFeatures')">Fitur</a></li>
                <li><a href="#gym-rekanan" x-text="t('navGyms')">Gym Rekanan</a></li>
                <li><a href="#paket" x-text="t('navPlans')">Paket</a></li>
                <li><a href="#cara-kerja" x-text="t('navHowItWorks')">Cara Kerja</a></li>
                <li><a href="#testimoni" x-text="t('navTestimonials')">Testimoni</a></li>
                <li><a href="#faq" x-text="t('navFaq')">FAQ</a></li>
            </ul>

            <div class="nav-right">
                {{-- Dropdown Gabungan Bahasa & Light/Dark Mode --}}
                <div class="prefs-dropdown" @click.outside="prefsOpen = false" @keydown.escape.window="prefsOpen = false">
                    <button
                        type="button"
                        class="prefs-trigger"
                        @click="prefsOpen = !prefsOpen"
                        aria-haspopup="true"
                        :aria-expanded="prefsOpen"
                        :aria-label="t('prefsAria')"
                    >
                        <i class="bx bx-globe prefs-trigger-globe" aria-hidden="true"></i>
                        <span class="prefs-lang-code" x-text="lang.toUpperCase()">ID</span>
                        <span class="prefs-sep" aria-hidden="true"></span>
                        <i class="bx prefs-trigger-theme" :class="theme === 'dark' ? 'bx-moon' : 'bx-sun'" aria-hidden="true"></i>
                        <i class="bx bx-chevron-down prefs-chevron" :class="prefsOpen && 'open'" aria-hidden="true"></i>
                    </button>

                    <div class="prefs-menu" x-show="prefsOpen" x-transition.opacity.duration.150ms>
                        <div class="prefs-section-label" x-text="t('appearanceLabel')">Tampilan</div>
                        <div class="prefs-theme-row">
                            <div>
                                <div class="prefs-theme-title" x-text="t('themeModeTitle')">Tema Warna</div>
                                <div class="prefs-theme-sub" x-text="theme === 'dark' ? t('darkMode') : t('lightMode')">Mode Gelap</div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                class="theme-switch"
                                :aria-checked="theme === 'dark'"
                                :aria-label="theme === 'dark' ? t('switchToLight') : t('switchToDark')"
                                :title="theme === 'dark' ? t('switchToLight') : t('switchToDark')"
                                @click="toggleTheme()"
                            >
                                <span class="theme-switch-thumb" aria-hidden="true"></span>
                                <span class="theme-switch-icon sun" aria-hidden="true"><i class="bx bx-sun"></i></span>
                                <span class="theme-switch-icon moon" aria-hidden="true"><i class="bx bx-moon"></i></span>
                            </button>
                        </div>

                        <div class="prefs-divider"></div>

                        <div class="prefs-section-label" x-text="t('languageLabel')">Bahasa</div>
                        <div class="lang-options" role="radiogroup" :aria-label="t('languageLabel')">
                            <button
                                type="button"
                                class="lang-option"
                                :class="lang === 'id' && 'active'"
                                role="radio"
                                :aria-checked="lang === 'id'"
                                @click="setLang('id')"
                            >
                                <span class="lang-option-left">
                                    <span class="lang-badge">ID</span>
                                    <span>Bahasa Indonesia</span>
                                </span>
                                <i class="bx bx-check lang-check" x-show="lang === 'id'" aria-hidden="true"></i>
                            </button>
                            <button
                                type="button"
                                class="lang-option"
                                :class="lang === 'en' && 'active'"
                                role="radio"
                                :aria-checked="lang === 'en'"
                                @click="setLang('en')"
                            >
                                <span class="lang-option-left">
                                    <span class="lang-badge">EN</span>
                                    <span>English</span>
                                </span>
                                <i class="bx bx-check lang-check" x-show="lang === 'en'" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="nav-actions">
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-wa btn-sm">
                        <i class="bx bxl-whatsapp"></i> <span x-text="t('navConsult')">Konsultasi</span>
                    </a>
                    @if (session('user'))
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">
                            <i class="bx bx-grid-alt"></i> <span x-text="t('navDashboard')">Dashboard</span>
                        </a>
                    @endif
                </div>

                <button class="menu-toggle" type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Toggle Menu">
                    <i class="bx" :class="mobileMenuOpen ? 'bx-x' : 'bx-menu'"></i>
                </button>
            </div>
        </div>

        <div class="mobile-menu" x-show="mobileMenuOpen" x-transition>
            <ul>
                <li><a href="#fitur" @click="mobileMenuOpen = false" x-text="t('navFeatures')">Fitur</a></li>
                <li><a href="#gym-rekanan" @click="mobileMenuOpen = false" x-text="t('navGyms')">Gym Rekanan</a></li>
                <li><a href="#paket" @click="mobileMenuOpen = false" x-text="t('navPlansFull')">Paket Membership</a></li>
                <li><a href="#cara-kerja" @click="mobileMenuOpen = false" x-text="t('navHowItWorks')">Cara Kerja</a></li>
                <li><a href="#testimoni" @click="mobileMenuOpen = false" x-text="t('navTestimonials')">Testimoni</a></li>
                <li><a href="#faq" @click="mobileMenuOpen = false" x-text="t('navFaq')">FAQ</a></li>
            </ul>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-wa btn-block">
                    <i class="bx bxl-whatsapp"></i> <span x-text="t('mobileWaConsult')">Konsultasi WhatsApp</span>
                </a>
                @if (session('user'))
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block" x-text="t('mobileDashboard')">Dashboard Admin</a>
                @endif
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="hero">
        <div class="hero-grid-pattern"></div>
        <div class="container hero-inner">
            <div>
                <div class="pill-tag">
                    <span class="pill-dot"></span>
                    <span x-text="t('heroBadge')">Platform Keanggotaan Multi-Gym #1</span>
                </div>
                <h1>
                    <span x-text="t('heroTitleStart')">Satu Membership,</span>
                    <span class="text-gradient" x-text="t('heroTitleAccent')">Bebas Latihan</span>
                    <span x-text="t('heroTitleEnd')">di Banyak Gym Terbaik.</span>
                </h1>
                <p class="hero-desc" x-show="lang === 'id'">
                    {{ $brand->description }} Pilih paket <strong>Duration</strong> atau <strong>Credit</strong> sesuai rutinitasmu, check-in instan pakai QR Code lewat aplikasi mobile.
                </p>
                <p class="hero-desc" x-show="lang === 'en'">
                    One flexible membership to access top partner gyms in your city. Choose a <strong>Duration</strong> or <strong>Credit</strong> plan that fits your routine, with instant QR Code check-in via mobile app.
                </p>

                <div class="hero-cta">
                    <a href="#download-app" class="btn btn-primary btn-lg">
                        <i class="bx bx-mobile-alt"></i> <span x-text="t('ctaDownload')">Download Aplikasi</span>
                    </a>
                    <a href="#paket" class="btn btn-secondary btn-lg">
                        <i class="bx bx-purchase-tag-alt"></i> <span x-text="t('ctaViewPlans')">Lihat Paket</span>
                    </a>
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-wa btn-lg">
                        <i class="bx bxl-whatsapp"></i> <span x-text="t('ctaAskAdmin')">Tanya Admin</span>
                    </a>
                </div>

                <div class="hero-stats">
                    <div>
                        <div class="stat-value">{{ $stats['total_gyms'] > 0 ? $stats['total_gyms'] . '+' : '10+' }}</div>
                        <div class="stat-label" x-text="t('statGyms')">Gym Rekanan Aktif</div>
                    </div>
                    <div>
                        <div class="stat-value">{{ $stats['total_plans'] > 0 ? $stats['total_plans'] : '4+' }}</div>
                        <div class="stat-label" x-text="t('statPlans')">Pilihan Paket Fleksibel</div>
                    </div>
                    <div>
                        <div class="stat-value">{{ $stats['avg_rating'] }} <i class="bx bxs-star" style="color: var(--amber); font-size: 1.35rem;"></i></div>
                        <div class="stat-label">
                            <span x-text="t('statRating')">Rating Member</span>@if ($stats['total_reviews'] > 0)<span x-text="' (' + {{ $stats['total_reviews'] }} + ' ' + t('reviewsUnit') + ')'"></span>@endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="phone-card">
                    <div class="pass-header">
                        <div>
                            <div style="font-size:0.76rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.08em;">Digital Member Pass</div>
                            <div style="font-weight:800; font-size:1.05rem;">GMA Active Access</div>
                        </div>
                        <span class="pass-chip"><i class="bx bxs-check-circle"></i> <span x-text="t('passActive')">Active</span></span>
                    </div>

                    <div class="qr-box">
                        <div class="qr-visual" aria-hidden="true">
                            <span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span>
                            <span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell accent"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span>
                            <span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span>
                            <span class="qr-cell off"></span><span class="qr-cell accent"></span><span class="qr-cell off"></span><span class="qr-cell accent"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell off"></span>
                            <span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell accent"></span><span class="qr-cell off"></span><span class="qr-cell"></span>
                            <span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell accent"></span><span class="qr-cell"></span>
                            <span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell off"></span><span class="qr-cell"></span><span class="qr-cell"></span><span class="qr-cell"></span>
                        </div>
                        <div style="font-size:0.78rem; font-weight:700; color:#0f172a;" x-text="t('qrTitle')">Scan QR di Resepsionis Gym</div>
                        <div style="font-size:0.72rem; color:#64748b;" x-text="t('qrSub')">Verifikasi token instan & aman</div>
                    </div>

                    <div class="pass-meta">
                        <div class="pass-meta-item">
                            <div class="pass-meta-label" x-text="t('passPlanType')">Tipe Paket</div>
                            <div class="pass-meta-val">Credit / Duration</div>
                        </div>
                        <div class="pass-meta-item">
                            <div class="pass-meta-label" x-text="t('passLocation')">Akses Lokasi</div>
                            <div class="pass-meta-val">Multi-Gym Pass</div>
                        </div>
                    </div>

                    <div style="display:flex; align-items:center; justify-content:space-between; font-size:0.8rem; color:var(--text-secondary);">
                        <span><i class="bx bx-shield-quarter" style="color:var(--emerald);"></i> OTP Verified Account</span>
                        <span><i class="bx bx-time-five" style="color:var(--lime);"></i> Real-time Check-in</span>
                    </div>

                    <div class="floating-badge top-right">
                        <span class="floating-icon"><i class="bx bx-qr-scan"></i></span>
                        <div>
                            <div style="font-weight:700;" x-text="t('floatCheckinTitle')">Check-in 3 Detik</div>
                            <div style="font-size:0.74rem; color:var(--text-secondary);" x-text="t('floatCheckinSub')">Tanpa kartu fisik</div>
                        </div>
                    </div>

                    <div class="floating-badge bottom-left">
                        <span class="floating-icon"><i class="bx bx-map-pin"></i></span>
                        <div>
                            <div style="font-weight:700;" x-text="t('floatSwitchTitle')">Fleksibel Pindah Gym</div>
                            <div style="font-size:0.74rem; color:var(--text-secondary);" x-text="t('floatSwitchSub')">Sesuai lokasi terdekat</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Keunggulan / Fitur --}}
    <section id="fitur" class="section section-alt">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow" x-text="t('featuresEyebrow')">Kenapa Memilih Kami</div>
                <h2 class="section-title" x-text="t('featuresTitle')">Semua yang Kamu Butuhkan untuk Latihan Lebih Konsisten</h2>
                <p class="section-subtitle" x-text="t('featuresSubtitle')">
                    Dirancang agar pengalaman nge-gym jauh lebih praktis, transparan, dan terintegrasi langsung dengan aplikasi mobile.
                </p>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bx bx-buildings"></i></div>
                    <h3 x-text="t('feat1Title')">Akses Banyak Gym</h3>
                    <p x-text="t('feat1Desc')">Tidak lagi terikat di 1 lokasi. Latihan di dekat rumah saat akhir pekan, atau di dekat kantor saat hari kerja.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="bx bx-credit-card-front"></i></div>
                    <h3 x-text="t('feat2Title')">Paket Credit & Duration</h3>
                    <p x-show="lang === 'id'">Pilih langganan bulanan (<strong>Duration</strong>) untuk latihan rutin, atau poin fleksibel (<strong>Credit</strong>) yang hanya terpotong saat datang.</p>
                    <p x-show="lang === 'en'">Choose a monthly subscription (<strong>Duration</strong>) for routine workouts, or flexible points (<strong>Credit</strong>) deducted only when you visit.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="bx bx-qr"></i></div>
                    <h3 x-text="t('feat3Title')">QR Check-in Instan</h3>
                    <p x-text="t('feat3Desc')">Setiap membership aktif otomatis mendapat QR Code unik untuk proses check-in dan check-out yang cepat di lokasi gym.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="bx bx-line-chart"></i></div>
                    <h3 x-text="t('feat4Title')">Riwayat & Rating Transparan</h3>
                    <p x-text="t('feat4Desc')">Pantau sisa kredit, masa aktif, histori kunjungan, serta lihat rating & ulasan terverifikasi dari member lain di aplikasi.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Showcase Gym Rekanan --}}
    <section id="gym-rekanan" class="section">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow" x-text="t('gymsEyebrow')">Jaringan Partner</div>
                <h2 class="section-title" x-text="t('gymsTitle')">Jelajahi Gym Rekanan Aktif</h2>
                <p class="section-subtitle" x-text="t('gymsSubtitle')">
                    Data lokasi gym, jam operasional, dan rating bintang diperbarui langsung secara real-time dari sistem kami.
                </p>
            </div>

            @if ($gyms->isNotEmpty())
                <div class="filter-bar">
                    <div class="filter-pills">
                        <button type="button" class="filter-pill" :class="selectedCity === 'ALL' && 'active'" @click="selectedCity = 'ALL'" x-text="t('allCities')">
                            Semua Kota
                        </button>
                        @foreach ($cities as $city)
                            <button type="button" class="filter-pill" :class="selectedCity === @js($city) && 'active'" @click="selectedCity = @js($city)">
                                {{ $city }}
                            </button>
                        @endforeach
                    </div>

                    <div class="search-input-wrap">
                        <i class="bx bx-search"></i>
                        <input type="text" class="search-input" :placeholder="t('searchGymPlaceholder')" placeholder="Cari nama gym atau area..." x-model="gymSearch">
                    </div>
                </div>

                <div class="gyms-grid">
                    <template x-for="gym in filteredGyms" :key="gym.id">
                        <article class="gym-card">
                            <div class="gym-thumb">
                                <template x-if="gym.photo_url">
                                    <img :src="gym.photo_url" :alt="gym.name" loading="lazy">
                                </template>
                                <template x-if="!gym.photo_url">
                                    <div class="gym-thumb-placeholder">
                                        <i class="bx bx-dumbbell"></i>
                                        <span style="font-size:0.8rem; font-weight:600;" x-text="gym.city"></span>
                                    </div>
                                </template>

                                <span class="gym-badge-open" :class="gym.is_open ? 'open' : 'closed'" x-text="gym.is_open ? t('gymOpen') : t('gymClosed')"></span>
                                <span class="gym-rating-pill">
                                    <i class="bx bxs-star"></i>
                                    <span x-text="gym.avg_rating"></span>
                                    <span style="color:var(--text-secondary); font-weight:500;" x-text="'(' + gym.total_reviews + ')'"></span>
                                </span>
                            </div>

                            <div class="gym-body">
                                <div class="gym-location">
                                    <i class="bx bx-map"></i>
                                    <span x-text="gym.city + ', ' + gym.province"></span>
                                </div>
                                <h3 x-text="gym.name"></h3>
                                <p class="gym-address" x-text="gym.address"></p>

                                <div class="gym-footer">
                                    <span><i class="bx bx-time"></i> <span x-text="gym.opening_time + ' - ' + gym.closing_time"></span></span>
                                    <button type="button" class="gym-detail-btn" @click="openGymModal(gym)">
                                        <span x-text="t('viewDetail')">Lihat Detail</span> <i class="bx bx-right-arrow-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>

                <div class="empty-state" x-show="filteredGyms.length === 0" style="margin-top:20px;">
                    <i class="bx bx-search-alt" style="font-size:2rem; color:var(--lime);"></i>
                    <p style="margin-top:8px;" x-text="t('gymSearchEmpty')">Tidak ditemukan gym rekanan yang cocok dengan filter pencarian Anda.</p>
                </div>
            @else
                <div class="empty-state">
                    <i class="bx bx-dumbbell" style="font-size:2.4rem; color:var(--lime);"></i>
                    <h3 style="margin:10px 0 6px; color:var(--text-primary);" x-text="t('gymEmptyTitle')">Daftar Gym Rekanan Segera Hadir</h3>
                    <p x-text="t('gymEmptyDesc')">Tim kami sedang menyiapkan lokasi gym terbaik di kota Anda. Hubungi admin untuk info terbaru.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- Pricing / Paket Membership --}}
    <section id="paket" class="section section-alt">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow" x-text="t('plansEyebrow')">Pilihan Paket</div>
                <h2 class="section-title" x-text="t('plansTitle')">Investasi Fleksibel untuk Gaya Hidup Sehatmu</h2>
                <p class="section-subtitle" x-show="lang === 'id'">
                    Pilih tipe <strong>Duration</strong> untuk akses rutin bulanan atau <strong>Credit</strong> untuk latihan sesuai jadwalmu.
                </p>
                <p class="section-subtitle" x-show="lang === 'en'">
                    Choose <strong>Duration</strong> for regular monthly access or <strong>Credit</strong> to train on your own schedule.
                </p>
            </div>

            @if ($plans->isNotEmpty())
                <div class="pricing-tabs">
                    <button type="button" class="filter-pill" :class="planFilter === 'all' && 'active'" @click="planFilter = 'all'" x-text="t('planAll')">
                        Semua Paket
                    </button>
                    <button type="button" class="filter-pill" :class="planFilter === 'duration' && 'active'" @click="planFilter = 'duration'" x-text="t('planDuration')">
                        Paket Duration
                    </button>
                    <button type="button" class="filter-pill" :class="planFilter === 'credit' && 'active'" @click="planFilter = 'credit'" x-text="t('planCredit')">
                        Paket Credit
                    </button>
                </div>

                <div class="pricing-grid">
                    <template x-for="plan in filteredPlans" :key="plan.id">
                        <div class="plan-card" :class="plan.is_popular && 'popular'">
                            <span class="popular-ribbon" x-show="plan.is_popular" x-text="t('mostPopular')">Paling Populer</span>

                            <span class="plan-type-tag" :class="plan.type">
                                <i class="bx" :class="plan.type === 'credit' ? 'bx-coin-stack' : 'bx-calendar-check'"></i>
                                <span x-text="plan.type === 'credit' ? 'Credit Plan' : 'Duration Plan'"></span>
                            </span>

                            <h3 x-text="plan.name"></h3>
                            <p class="plan-desc" x-text="plan.description"></p>

                            <div class="plan-price" x-text="plan.price_label"></div>
                            <div class="plan-price-sub">
                                <template x-if="plan.type === 'duration'">
                                    <span x-text="formatDurationSub(plan.duration_month || 1)"></span>
                                </template>
                                <template x-if="plan.type === 'credit'">
                                    <span x-text="formatCreditSub(plan.credit_amount, plan.valid_day || 30)"></span>
                                </template>
                            </div>

                            <ul class="plan-features">
                                <li>
                                    <i class="bx bxs-check-circle"></i>
                                    <span x-text="formatPlanGymAccess(plan.gym_count)"></span>
                                </li>
                                <li>
                                    <i class="bx bxs-check-circle"></i>
                                    <span x-text="t('planFeatQr')">QR Code digital aktif instan setelah konfirmasi</span>
                                </li>
                                <li>
                                    <i class="bx bxs-check-circle"></i>
                                    <span x-text="t('planFeatHistory')">Monitoring riwayat kunjungan di aplikasi mobile</span>
                                </li>
                                <template x-if="plan.gym_names.length > 0">
                                    <li>
                                        <i class="bx bxs-map"></i>
                                        <span x-text="t('planIncludes') + ': ' + plan.gym_names.join(', ') + (plan.gym_count > 4 ? ', ' + t('planEtc') : '')"></span>
                                    </li>
                                </template>
                            </ul>

                            <div class="plan-actions">
                                <a href="#download-app" class="btn btn-block" :class="plan.is_popular ? 'btn-primary' : 'btn-secondary'">
                                    <i class="bx bx-mobile-alt"></i> <span x-text="t('planCtaApp')">Daftar di Aplikasi</span>
                                </a>
                                <a :href="plan.wa_link" target="_blank" rel="noopener" class="btn btn-wa btn-block btn-sm">
                                    <i class="bx bxl-whatsapp"></i> <span x-text="t('planCtaWa')">Konsultasi Paket Ini</span>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            @else
                <div class="empty-state">
                    <i class="bx bx-purchase-tag" style="font-size:2.4rem; color:var(--lime);"></i>
                    <h3 style="margin:10px 0 6px; color:var(--text-primary);" x-text="t('planEmptyTitle')">Paket Membership Sedang Disiapkan</h3>
                    <p style="margin-bottom:18px;" x-text="t('planEmptyDesc')">Hubungi admin kami melalui WhatsApp untuk mendapatkan penawaran spesial pendaftaran awal.</p>
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="bx bxl-whatsapp"></i> <span x-text="t('contactAdmin')">Hubungi Admin</span>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- Cara Kerja --}}
    <section id="cara-kerja" class="section">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow" x-text="t('howEyebrow')">Cara Kerja</div>
                <h2 class="section-title" x-text="t('howTitle')">Mulai Latihan Hanya dalam 4 Langkah Mudah</h2>
                <p class="section-subtitle" x-text="t('howSubtitle')">
                    Proses registrasi hingga check-in pertama di gym dibuat serba cepat langsung dari smartphone kamu.
                </p>
            </div>

            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">01</div>
                    <h3 x-text="t('step1Title')">Download & Daftar</h3>
                    <p x-text="t('step1Desc')">Unduh aplikasi mobile GMA, daftar akun baru, dan verifikasi kode OTP 6 digit dari emailmu.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">02</div>
                    <h3 x-text="t('step2Title')">Pilih Paket & Gym</h3>
                    <p x-text="t('step2Desc')">Eksplorasi lokasi gym terdekat, cek rating member, lalu pilih paket Duration atau Credit yang sesuai.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">03</div>
                    <h3 x-text="t('step3Title')">Konfirmasi Pembayaran</h3>
                    <p x-text="t('step3Desc')">Selesaikan pembayaran dan unggah bukti transaksi. Admin akan mengaktifkan membership & QR Code-mu.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">04</div>
                    <h3 x-text="t('step4Title')">Scan QR & Latihan</h3>
                    <p x-text="t('step4Desc')">Datang ke gym rekanan, scan QR Code untuk check-in, dan nikmati latihan tanpa ribet!</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Testimoni Member --}}
    <section id="testimoni" class="section section-alt">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow" x-text="t('testiEyebrow')">Kata Member</div>
                <h2 class="section-title" x-text="t('testiTitle')">Pengalaman Nyata dari Komunitas Kami</h2>
                <p class="section-subtitle" x-text="t('testiSubtitle')">
                    Ulasan terverifikasi dari member aktif yang telah berlatih di berbagai gym rekanan kami.
                </p>
            </div>

            @if ($reviews->isNotEmpty())
                <div class="reviews-grid">
                    @foreach ($reviews as $review)
                        <div class="review-card">
                            <div class="stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="bx {{ $i <= (int) $review->gr_rating ? 'bxs-star' : 'bx-star' }}"></i>
                                @endfor
                            </div>
                            <p class="review-text">"{{ $review->gr_review }}"</p>
                            <div class="review-author">
                                <div class="avatar-circle">{{ strtoupper(substr($review->member_name, 0, 1)) }}</div>
                                <div>
                                    <div style="font-weight:700; font-size:0.94rem;">{{ $review->member_name }}</div>
                                    <div style="font-size:0.78rem; color:var(--text-secondary);">
                                        {{ $review->gym_name }}{{ $review->plan_name ? ' • ' . $review->plan_name : '' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="reviews-grid">
                    <div class="review-card">
                        <div class="stars">
                            <i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i>
                        </div>
                        <p class="review-text" x-text="t('review1Text')">"Praktis banget! Hari kerja bisa gym dekat kantor, pas weekend tinggal pindah ke gym dekat rumah pakai satu QR Code."</p>
                        <div class="review-author">
                            <div class="avatar-circle">R</div>
                            <div>
                                <div style="font-weight:700; font-size:0.94rem;">Raka Pratama</div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);" x-text="t('review1Meta')">Member Multi-Gym • Duration Plan</div>
                            </div>
                        </div>
                    </div>
                    <div class="review-card">
                        <div class="stars">
                            <i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i>
                        </div>
                        <p class="review-text" x-text="t('review2Text')">"Paket Credit cocok banget buat jadwal kerja yang padat. Kredit cuma terpotong saat benar-benar datang latihan."</p>
                        <div class="review-author">
                            <div class="avatar-circle">N</div>
                            <div>
                                <div style="font-weight:700; font-size:0.94rem;">Nadia Kusuma</div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);" x-text="t('review2Meta')">Member Aktif • Credit Plan</div>
                            </div>
                        </div>
                    </div>
                    <div class="review-card">
                        <div class="stars">
                            <i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i>
                        </div>
                        <p class="review-text" x-text="t('review3Text')">"Aplikasinya ringan, proses check-in cepat, dan riwayat kunjungan tercatat rapi. Membantu banget buat jaga konsistensi."</p>
                        <div class="review-author">
                            <div class="avatar-circle">D</div>
                            <div>
                                <div style="font-weight:700; font-size:0.94rem;">Dimas Saputra</div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);" x-text="t('review3Meta')">Member Aktif • Multi-Gym Access</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="section">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow">FAQ</div>
                <h2 class="section-title" x-text="t('faqTitle')">Pertanyaan yang Sering Diajukan</h2>
                <p class="section-subtitle" x-text="t('faqSubtitle')">
                    Masih ada pertanyaan lain? Tim kami siap membantu langsung lewat WhatsApp.
                </p>
            </div>

            <div class="faq-list">
                @foreach ($faqs as $idx => $faq)
                    <div class="faq-item" :class="openFaq === {{ $idx }} && 'open'">
                        <button type="button" class="faq-question" @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}">
                            <span x-text="lang === 'en' ? @js($faq['q_en'] ?? $faq['q']) : @js($faq['q'])">{{ $faq['q'] }}</span>
                            <i class="bx bx-chevron-down"></i>
                        </button>
                        <div class="faq-answer" x-show="openFaq === {{ $idx }}" x-transition x-text="lang === 'en' ? @js($faq['a_en'] ?? $faq['a']) : @js($faq['a'])">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Download App & Consultation CTA --}}
    <section id="download-app" class="section" style="padding-top: 20px;">
        <div class="container">
            <div class="cta-banner">
                <div>
                    <div class="section-eyebrow" x-text="t('ctaEyebrow')">Aplikasi Mobile GMA</div>
                    <h2 class="section-title" style="margin-bottom:12px;" x-text="t('ctaTitle')">Siap Mulai Transformasi Kebugaranmu Hari Ini?</h2>
                    <p class="section-subtitle" x-show="lang === 'id'">
                        Unduh aplikasi mobile {{ $brand->name }} untuk eksplorasi gym terdekat, kelola membership, dan scan QR Code check-in lebih praktis.
                    </p>
                    <p class="section-subtitle" x-show="lang === 'en'">
                        Download the {{ $brand->name }} mobile app to explore nearby gyms, manage your membership, and scan QR Codes for effortless check-in.
                    </p>

                    <div class="store-buttons">
                        <a href="{{ $brand->playstore_url ?: $waConsultUrl }}" target="_blank" rel="noopener" class="store-btn">
                            <i class="bx bxl-play-store"></i>
                            <div>
                                <span class="store-btn-sub" x-text="{{ $brand->playstore_url ? "t('storeGetOn')" : "t('storeComingSoon')" }}">{{ $brand->playstore_url ? 'Dapatkan di' : 'Segera / Dapatkan di' }}</span>
                                <span class="store-btn-title">Google Play</span>
                            </div>
                        </a>
                        <a href="{{ $brand->appstore_url ?: $waConsultUrl }}" target="_blank" rel="noopener" class="store-btn">
                            <i class="bx bxl-apple"></i>
                            <div>
                                <span class="store-btn-sub" x-text="{{ $brand->appstore_url ? "t('storeGetOn')" : "t('storeComingSoon')" }}">{{ $brand->appstore_url ? 'Dapatkan di' : 'Segera / Dapatkan di' }}</span>
                                <span class="store-btn-title">App Store</span>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="cta-consult-card">
                    <div style="font-size:0.8rem; font-weight:700; color:var(--lime); text-transform:uppercase; letter-spacing:0.08em; margin-bottom:8px;" x-text="t('consultEyebrow')">
                        Butuh Rekomendasi Paket?
                    </div>
                    <h3 style="font-size:1.25rem; margin-bottom:10px;" x-text="t('consultTitle')">Konsultasi Gratis via WhatsApp</h3>
                    <p style="font-size:0.88rem; color:var(--text-secondary); margin-bottom:20px;" x-text="t('consultDesc')">
                        Bingung pilih paket Credit atau Duration, atau ingin mendaftarkan gym Anda sebagai rekanan? Chat tim kami sekarang.
                    </p>
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-primary btn-block">
                        <i class="bx bxl-whatsapp"></i> <span x-text="t('chatAdmin') + ' ({{ $brand->phone }})'">Chat Admin ({{ $brand->phone }})</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a href="{{ route('landing') }}" class="brand-logo" style="margin-bottom:14px;">
                        @if (!empty($brand->logo_url))
                            <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" style="height:34px; width:auto; border-radius:8px; object-fit:contain;">
                        @else
                            <span class="brand-badge"><i class="bx bx-dumbbell"></i></span>
                        @endif
                        <span>{{ $brand->name }}</span>
                    </a>
                    <p x-show="lang === 'id'">{{ $brand->description }}</p>
                    <p x-show="lang === 'en'">One flexible membership to access top partner gyms in your city with fast QR Code check-in via mobile app.</p>
                </div>

                <div>
                    <h4 x-text="t('footerNav')">Navigasi</h4>
                    <ul>
                        <li><a href="#fitur" x-text="t('footerFeatures')">Fitur Unggulan</a></li>
                        <li><a href="#gym-rekanan" x-text="t('navGyms')">Gym Rekanan</a></li>
                        <li><a href="#paket" x-text="t('navPlansFull')">Paket Membership</a></li>
                        <li><a href="#cara-kerja" x-text="t('navHowItWorks')">Cara Kerja</a></li>
                        <li><a href="#faq" x-text="t('navFaq')">FAQ</a></li>
                    </ul>
                </div>

                <div>
                    <h4 x-text="t('footerAccess')">Akses Sistem</h4>
                    <ul>
                        <li><a href="#download-app" x-text="t('ctaDownload')">Download Aplikasi</a></li>
                        <li><a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" x-text="t('footerPartner')">Kemitraan Gym</a></li>
                        <li><a href="{{ route('login') }}" x-text="t('footerAdmin')">Portal Admin</a></li>
                    </ul>
                </div>

                <div>
                    <h4 x-text="t('footerContact')">Kontak Kami</h4>
                    <ul>
                        <li><i class="bx bx-map" style="color:var(--lime);"></i> {{ $brand->address }}</li>
                        <li><i class="bx bx-phone" style="color:var(--lime);"></i> {{ $brand->phone }}</li>
                        <li><i class="bx bx-envelope" style="color:var(--lime);"></i> {{ $brand->email }}</li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} {{ $brand->name }}. All rights reserved.</span>
                <span>Powered by GMA Multi-Gym Platform</span>
            </div>
        </div>
    </footer>

    {{-- Modal Detail Gym --}}
    <div class="modal-backdrop" x-show="activeGym !== null" x-transition.opacity @click.self="activeGym = null" @keydown.escape.window="activeGym = null">
        <div class="modal-panel" x-show="activeGym !== null" x-transition>
            <div class="gym-thumb" style="height:220px;">
                <template x-if="activeGym && activeGym.photo_url">
                    <img :src="activeGym.photo_url" :alt="activeGym.name">
                </template>
                <template x-if="activeGym && !activeGym.photo_url">
                    <div class="gym-thumb-placeholder">
                        <i class="bx bx-dumbbell"></i>
                    </div>
                </template>
                <button type="button" class="modal-close" @click="activeGym = null" :aria-label="t('closeLabel')">
                    <i class="bx bx-x"></i>
                </button>
            </div>

            <template x-if="activeGym">
                <div style="padding:24px;">
                    <div class="gym-location" style="margin-bottom:8px;">
                        <i class="bx bx-map"></i>
                        <span x-text="activeGym.city + ', ' + activeGym.province"></span>
                    </div>
                    <h3 style="font-size:1.35rem; margin-bottom:10px;" x-text="activeGym.name"></h3>
                    <p style="font-size:0.92rem; color:var(--text-secondary); margin-bottom:18px;" x-text="activeGym.description"></p>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px;">
                        <div class="pass-meta-item">
                            <div class="pass-meta-label" x-text="t('modalHours')">Jam Operasional</div>
                            <div class="pass-meta-val" x-text="activeGym.opening_time + ' - ' + activeGym.closing_time"></div>
                        </div>
                        <div class="pass-meta-item">
                            <div class="pass-meta-label" x-text="t('statRating')">Rating Member</div>
                            <div class="pass-meta-val">
                                <i class="bx bxs-star" style="color:var(--amber);"></i>
                                <span x-text="activeGym.avg_rating + ' (' + activeGym.total_reviews + ' ' + t('reviewsUnit') + ')'"></span>
                            </div>
                        </div>
                    </div>

                    <div style="font-size:0.86rem; color:var(--text-secondary); margin-bottom:22px;">
                        <strong style="color:var(--text-primary);" x-text="t('modalAddress') + ':'">Alamat:</strong>
                        <span x-text="activeGym.address"></span>
                    </div>

                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                        <a href="#paket" @click="activeGym = null" class="btn btn-primary" style="flex:1;">
                            <i class="bx bx-purchase-tag-alt"></i> <span x-text="t('ctaViewPlans')">Lihat Paket</span>
                        </a>
                        <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="btn btn-wa" style="flex:1;">
                            <i class="bx bxl-whatsapp"></i> <span x-text="t('modalAskGym')">Tanya Gym Ini</span>
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Floating WhatsApp Button --}}
    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener" class="wa-float" :title="t('waFloatTitle')" :aria-label="t('waFloatTitle')">
        <i class="bx bxl-whatsapp"></i>
    </a>

    <script>
        function landingPage() {
            const brandName = @json($brand->name);
            const translations = {
                id: {
                    pageTitle: brandName + ' — Akses Multi-Gym Dalam Satu Membership',
                    prefsAria: 'Pengaturan Bahasa dan Tampilan',
                    appearanceLabel: 'Tampilan',
                    themeModeTitle: 'Tema Warna',
                    darkMode: 'Mode Gelap',
                    lightMode: 'Mode Terang',
                    switchToLight: 'Beralih ke Light Mode',
                    switchToDark: 'Beralih ke Dark Mode',
                    languageLabel: 'Bahasa',
                    navFeatures: 'Fitur',
                    navGyms: 'Gym Rekanan',
                    navPlans: 'Paket',
                    navPlansFull: 'Paket Membership',
                    navHowItWorks: 'Cara Kerja',
                    navTestimonials: 'Testimoni',
                    navFaq: 'FAQ',
                    navConsult: 'Konsultasi',
                    navDashboard: 'Dashboard',
                    mobileWaConsult: 'Konsultasi WhatsApp',
                    mobileDashboard: 'Dashboard Admin',
                    heroBadge: 'Platform Keanggotaan Multi-Gym #1',
                    heroTitleStart: 'Satu Membership,',
                    heroTitleAccent: 'Bebas Latihan',
                    heroTitleEnd: 'di Banyak Gym Terbaik.',
                    ctaDownload: 'Download Aplikasi',
                    ctaViewPlans: 'Lihat Paket',
                    ctaAskAdmin: 'Tanya Admin',
                    statGyms: 'Gym Rekanan Aktif',
                    statPlans: 'Pilihan Paket Fleksibel',
                    statRating: 'Rating Member',
                    reviewsUnit: 'ulasan',
                    passActive: 'Active',
                    qrTitle: 'Scan QR di Resepsionis Gym',
                    qrSub: 'Verifikasi token instan & aman',
                    passPlanType: 'Tipe Paket',
                    passLocation: 'Akses Lokasi',
                    floatCheckinTitle: 'Check-in 3 Detik',
                    floatCheckinSub: 'Tanpa kartu fisik',
                    floatSwitchTitle: 'Fleksibel Pindah Gym',
                    floatSwitchSub: 'Sesuai lokasi terdekat',
                    featuresEyebrow: 'Kenapa Memilih Kami',
                    featuresTitle: 'Semua yang Kamu Butuhkan untuk Latihan Lebih Konsisten',
                    featuresSubtitle: 'Dirancang agar pengalaman nge-gym jauh lebih praktis, transparan, dan terintegrasi langsung dengan aplikasi mobile.',
                    feat1Title: 'Akses Banyak Gym',
                    feat1Desc: 'Tidak lagi terikat di 1 lokasi. Latihan di dekat rumah saat akhir pekan, atau di dekat kantor saat hari kerja.',
                    feat2Title: 'Paket Credit & Duration',
                    feat3Title: 'QR Check-in Instan',
                    feat3Desc: 'Setiap membership aktif otomatis mendapat QR Code unik untuk proses check-in dan check-out yang cepat di lokasi gym.',
                    feat4Title: 'Riwayat & Rating Transparan',
                    feat4Desc: 'Pantau sisa kredit, masa aktif, histori kunjungan, serta lihat rating & ulasan terverifikasi dari member lain di aplikasi.',
                    gymsEyebrow: 'Jaringan Partner',
                    gymsTitle: 'Jelajahi Gym Rekanan Aktif',
                    gymsSubtitle: 'Data lokasi gym, jam operasional, dan rating bintang diperbarui langsung secara real-time dari sistem kami.',
                    allCities: 'Semua Kota',
                    searchGymPlaceholder: 'Cari nama gym atau area...',
                    gymOpen: 'Buka',
                    gymClosed: 'Tutup',
                    viewDetail: 'Lihat Detail',
                    gymSearchEmpty: 'Tidak ditemukan gym rekanan yang cocok dengan filter pencarian Anda.',
                    gymEmptyTitle: 'Daftar Gym Rekanan Segera Hadir',
                    gymEmptyDesc: 'Tim kami sedang menyiapkan lokasi gym terbaik di kota Anda. Hubungi admin untuk info terbaru.',
                    plansEyebrow: 'Pilihan Paket',
                    plansTitle: 'Investasi Fleksibel untuk Gaya Hidup Sehatmu',
                    planAll: 'Semua Paket',
                    planDuration: 'Paket Duration',
                    planCredit: 'Paket Credit',
                    mostPopular: 'Paling Populer',
                    planFeatQr: 'QR Code digital aktif instan setelah konfirmasi',
                    planFeatHistory: 'Monitoring riwayat kunjungan di aplikasi mobile',
                    planIncludes: 'Termasuk',
                    planEtc: 'dll.',
                    planCtaApp: 'Daftar di Aplikasi',
                    planCtaWa: 'Konsultasi Paket Ini',
                    planEmptyTitle: 'Paket Membership Sedang Disiapkan',
                    planEmptyDesc: 'Hubungi admin kami melalui WhatsApp untuk mendapatkan penawaran spesial pendaftaran awal.',
                    contactAdmin: 'Hubungi Admin',
                    howEyebrow: 'Cara Kerja',
                    howTitle: 'Mulai Latihan Hanya dalam 4 Langkah Mudah',
                    howSubtitle: 'Proses registrasi hingga check-in pertama di gym dibuat serba cepat langsung dari smartphone kamu.',
                    step1Title: 'Download & Daftar',
                    step1Desc: 'Unduh aplikasi mobile GMA, daftar akun baru, dan verifikasi kode OTP 6 digit dari emailmu.',
                    step2Title: 'Pilih Paket & Gym',
                    step2Desc: 'Eksplorasi lokasi gym terdekat, cek rating member, lalu pilih paket Duration atau Credit yang sesuai.',
                    step3Title: 'Konfirmasi Pembayaran',
                    step3Desc: 'Selesaikan pembayaran dan unggah bukti transaksi. Admin akan mengaktifkan membership & QR Code-mu.',
                    step4Title: 'Scan QR & Latihan',
                    step4Desc: 'Datang ke gym rekanan, scan QR Code untuk check-in, dan nikmati latihan tanpa ribet!',
                    testiEyebrow: 'Kata Member',
                    testiTitle: 'Pengalaman Nyata dari Komunitas Kami',
                    testiSubtitle: 'Ulasan terverifikasi dari member aktif yang telah berlatih di berbagai gym rekanan kami.',
                    review1Text: '"Praktis banget! Hari kerja bisa gym dekat kantor, pas weekend tinggal pindah ke gym dekat rumah pakai satu QR Code."',
                    review1Meta: 'Member Multi-Gym • Duration Plan',
                    review2Text: '"Paket Credit cocok banget buat jadwal kerja yang padat. Kredit cuma terpotong saat benar-benar datang latihan."',
                    review2Meta: 'Member Aktif • Credit Plan',
                    review3Text: '"Aplikasinya ringan, proses check-in cepat, dan riwayat kunjungan tercatat rapi. Membantu banget buat jaga konsistensi."',
                    review3Meta: 'Member Aktif • Multi-Gym Access',
                    faqTitle: 'Pertanyaan yang Sering Diajukan',
                    faqSubtitle: 'Masih ada pertanyaan lain? Tim kami siap membantu langsung lewat WhatsApp.',
                    ctaEyebrow: 'Aplikasi Mobile GMA',
                    ctaTitle: 'Siap Mulai Transformasi Kebugaranmu Hari Ini?',
                    storeGetOn: 'Dapatkan di',
                    storeComingSoon: 'Segera / Dapatkan di',
                    consultEyebrow: 'Butuh Rekomendasi Paket?',
                    consultTitle: 'Konsultasi Gratis via WhatsApp',
                    consultDesc: 'Bingung pilih paket Credit atau Duration, atau ingin mendaftarkan gym Anda sebagai rekanan? Chat tim kami sekarang.',
                    chatAdmin: 'Chat Admin',
                    footerNav: 'Navigasi',
                    footerFeatures: 'Fitur Unggulan',
                    footerAccess: 'Akses Sistem',
                    footerPartner: 'Kemitraan Gym',
                    footerAdmin: 'Portal Admin',
                    footerContact: 'Kontak Kami',
                    closeLabel: 'Tutup',
                    modalHours: 'Jam Operasional',
                    modalAddress: 'Alamat',
                    modalAskGym: 'Tanya Gym Ini',
                    waFloatTitle: 'Konsultasi via WhatsApp',
                },
                en: {
                    pageTitle: brandName + ' — Multi-Gym Access in One Membership',
                    prefsAria: 'Language and Appearance Settings',
                    appearanceLabel: 'Appearance',
                    themeModeTitle: 'Color Theme',
                    darkMode: 'Dark Mode',
                    lightMode: 'Light Mode',
                    switchToLight: 'Switch to Light Mode',
                    switchToDark: 'Switch to Dark Mode',
                    languageLabel: 'Language',
                    navFeatures: 'Features',
                    navGyms: 'Partner Gyms',
                    navPlans: 'Plans',
                    navPlansFull: 'Membership Plans',
                    navHowItWorks: 'How It Works',
                    navTestimonials: 'Testimonials',
                    navFaq: 'FAQ',
                    navConsult: 'Consult',
                    navDashboard: 'Dashboard',
                    mobileWaConsult: 'WhatsApp Consultation',
                    mobileDashboard: 'Admin Dashboard',
                    heroBadge: '#1 Multi-Gym Membership Platform',
                    heroTitleStart: 'One Membership,',
                    heroTitleAccent: 'Train Freely',
                    heroTitleEnd: 'Across Top Gyms.',
                    ctaDownload: 'Download App',
                    ctaViewPlans: 'View Plans',
                    ctaAskAdmin: 'Ask Admin',
                    statGyms: 'Active Partner Gyms',
                    statPlans: 'Flexible Plan Options',
                    statRating: 'Member Rating',
                    reviewsUnit: 'reviews',
                    passActive: 'Active',
                    qrTitle: 'Scan QR at Gym Reception',
                    qrSub: 'Instant & secure token verification',
                    passPlanType: 'Plan Type',
                    passLocation: 'Location Access',
                    floatCheckinTitle: '3-Second Check-in',
                    floatCheckinSub: 'No physical card needed',
                    floatSwitchTitle: 'Switch Gyms Freely',
                    floatSwitchSub: 'Train at the nearest gym',
                    featuresEyebrow: 'Why Choose Us',
                    featuresTitle: 'Everything You Need to Train More Consistently',
                    featuresSubtitle: 'Designed to make your gym experience simpler, more transparent, and seamlessly integrated with our mobile app.',
                    feat1Title: 'Multi-Gym Access',
                    feat1Desc: 'No longer tied to a single location. Work out near home on weekends, or near your office on weekdays.',
                    feat2Title: 'Credit & Duration Plans',
                    feat3Title: 'Instant QR Check-in',
                    feat3Desc: 'Every active membership automatically gets a unique QR Code for fast check-in and check-out at partner gyms.',
                    feat4Title: 'Transparent History & Ratings',
                    feat4Desc: 'Track remaining credits, validity periods, visit logs, and verified ratings & reviews from fellow members in the app.',
                    gymsEyebrow: 'Partner Network',
                    gymsTitle: 'Explore Active Partner Gyms',
                    gymsSubtitle: 'Gym locations, operating hours, and star ratings are updated in real time directly from our system.',
                    allCities: 'All Cities',
                    searchGymPlaceholder: 'Search gym name or area...',
                    gymOpen: 'Open',
                    gymClosed: 'Closed',
                    viewDetail: 'View Details',
                    gymSearchEmpty: 'No partner gyms matched your search filter.',
                    gymEmptyTitle: 'Partner Gyms Coming Soon',
                    gymEmptyDesc: 'Our team is preparing the best gym locations in your city. Contact admin for the latest updates.',
                    plansEyebrow: 'Membership Plans',
                    plansTitle: 'Flexible Investment for Your Healthy Lifestyle',
                    planAll: 'All Plans',
                    planDuration: 'Duration Plans',
                    planCredit: 'Credit Plans',
                    mostPopular: 'Most Popular',
                    planFeatQr: 'Digital QR Code activates instantly after confirmation',
                    planFeatHistory: 'Monitor visit history in the mobile app',
                    planIncludes: 'Includes',
                    planEtc: 'etc.',
                    planCtaApp: 'Sign Up in App',
                    planCtaWa: 'Inquire About This Plan',
                    planEmptyTitle: 'Membership Plans Are Being Prepared',
                    planEmptyDesc: 'Contact our admin via WhatsApp to get special early registration offers.',
                    contactAdmin: 'Contact Admin',
                    howEyebrow: 'How It Works',
                    howTitle: 'Start Training in Just 4 Easy Steps',
                    howSubtitle: 'From sign-up to your very first gym check-in, everything is fast right from your smartphone.',
                    step1Title: 'Download & Sign Up',
                    step1Desc: 'Download the GMA mobile app, create a new account, and verify the 6-digit OTP sent to your email.',
                    step2Title: 'Choose Plan & Gym',
                    step2Desc: 'Explore nearby gym locations, check member ratings, and pick the Duration or Credit plan that fits you.',
                    step3Title: 'Confirm Payment',
                    step3Desc: 'Complete payment and upload your transfer proof. Admin will activate your membership & QR Code.',
                    step4Title: 'Scan QR & Train',
                    step4Desc: 'Arrive at any partner gym, scan your QR Code to check in, and enjoy a hassle-free workout!',
                    testiEyebrow: 'Member Stories',
                    testiTitle: 'Real Experiences from Our Community',
                    testiSubtitle: 'Verified reviews from active members training across our partner gyms.',
                    review1Text: '"Super convenient! I can hit the gym near my office on weekdays and switch to one near home on weekends with a single QR Code."',
                    review1Meta: 'Multi-Gym Member • Duration Plan',
                    review2Text: '"The Credit plan fits my busy work schedule perfectly. Credits are only deducted when I actually show up to train."',
                    review2Meta: 'Active Member • Credit Plan',
                    review3Text: '"Lightweight app, fast check-in, and neatly tracked visit history. Really helps me stay consistent."',
                    review3Meta: 'Active Member • Multi-Gym Access',
                    faqTitle: 'Frequently Asked Questions',
                    faqSubtitle: 'Still have questions? Our team is ready to help directly via WhatsApp.',
                    ctaEyebrow: 'GMA Mobile App',
                    ctaTitle: 'Ready to Start Your Fitness Transformation Today?',
                    storeGetOn: 'Get it on',
                    storeComingSoon: 'Coming Soon / Get it on',
                    consultEyebrow: 'Need Plan Recommendations?',
                    consultTitle: 'Free Consultation via WhatsApp',
                    consultDesc: 'Unsure whether to choose Credit or Duration, or want to register your gym as a partner? Chat with our team now.',
                    chatAdmin: 'Chat Admin',
                    footerNav: 'Navigation',
                    footerFeatures: 'Key Features',
                    footerAccess: 'Quick Links',
                    footerPartner: 'Gym Partnership',
                    footerAdmin: 'Admin Portal',
                    footerContact: 'Contact Us',
                    closeLabel: 'Close',
                    modalHours: 'Opening Hours',
                    modalAddress: 'Address',
                    modalAskGym: 'Ask About This Gym',
                    waFloatTitle: 'Consult via WhatsApp',
                },
            };

            return {
                theme: document.documentElement.getAttribute('data-theme') || 'dark',
                lang: document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'id',
                prefsOpen: false,
                mobileMenuOpen: false,
                selectedCity: 'ALL',
                gymSearch: '',
                planFilter: 'all',
                openFaq: 0,
                activeGym: null,
                gyms: @json($gyms),
                plans: @json($plans),

                init() {
                    document.title = this.t('pageTitle');
                },

                t(key) {
                    return (translations[this.lang] && translations[this.lang][key]) || translations.id[key] || key;
                },

                toggleTheme() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-theme', this.theme);
                    try {
                        localStorage.setItem('landing-theme', this.theme);
                    } catch (e) {}
                },

                setLang(nextLang) {
                    this.lang = nextLang === 'en' ? 'en' : 'id';
                    document.documentElement.setAttribute('lang', this.lang);
                    document.title = this.t('pageTitle');
                    try {
                        localStorage.setItem('landing-lang', this.lang);
                    } catch (e) {}
                    this.prefsOpen = false;
                },

                formatDurationSub(months) {
                    if (this.lang === 'en') {
                        return 'Valid for ' + months + ' ' + (months === 1 ? 'month' : 'months');
                    }
                    return 'Berlaku selama ' + months + ' bulan';
                },

                formatCreditSub(credits, days) {
                    if (this.lang === 'en') {
                        return credits + ' ' + (credits === 1 ? 'Credit' : 'Credits') + ' • Valid for ' + days + ' ' + (days === 1 ? 'day' : 'days');
                    }
                    return credits + ' Credit • Masa berlaku ' + days + ' hari';
                },

                formatPlanGymAccess(count) {
                    if (this.lang === 'en') {
                        return count > 0
                            ? 'Access to ' + count + ' active partner ' + (count === 1 ? 'gym' : 'gyms')
                            : 'Access to curated partner gym network';
                    }
                    return count > 0
                        ? 'Akses ke ' + count + ' gym rekanan aktif'
                        : 'Akses jaringan gym rekanan pilihan';
                },

                get filteredGyms() {
                    const q = this.gymSearch.trim().toLowerCase();
                    return this.gyms.filter((gym) => {
                        const matchCity = this.selectedCity === 'ALL' || gym.city === this.selectedCity;
                        const matchSearch = !q ||
                            gym.name.toLowerCase().includes(q) ||
                            gym.city.toLowerCase().includes(q) ||
                            gym.address.toLowerCase().includes(q);
                        return matchCity && matchSearch;
                    });
                },

                get filteredPlans() {
                    if (this.planFilter === 'all') return this.plans;
                    return this.plans.filter((plan) => plan.type === this.planFilter);
                },

                openGymModal(gym) {
                    this.activeGym = gym;
                },
            };
        }
    </script>
</body>

</html>
