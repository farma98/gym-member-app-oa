<nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="container-fluid">
        <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
            <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                <i class="bx bx-menu bx-sm"></i>
            </a>
        </div>

        <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
            <ul class="navbar-nav flex-row align-items-center ms-auto">
                <!-- Action Alerts Bell -->
                @php
                    $alerts = $navbarAlerts ?? ['pending_payments' => 0, 'pending_reviews' => 0, 'pending_profits' => 0, 'total' => 0];
                @endphp
                <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-2">
                    <a class="nav-link dropdown-toggle hide-arrow position-relative" href="javascript:void(0);"
                        data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
                        title="Notifikasi Tindakan Admin">
                        <i class="bx bx-bell bx-sm"></i>
                        @if ($alerts['total'] > 0)
                            <span class="badge bg-danger rounded-pill badge-notifications">{{ $alerts['total'] }}</span>
                        @endif
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end py-0" style="min-width: 310px;">
                        <li class="dropdown-menu-header border-bottom">
                            <div class="dropdown-header d-flex align-items-center py-3">
                                <h6 class="text-body mb-0 me-auto">Perlu Tindakan</h6>
                                <span class="badge rounded-pill {{ $alerts['total'] > 0 ? 'bg-label-danger' : 'bg-label-secondary' }}">
                                    {{ $alerts['total'] }} item
                                </span>
                            </div>
                        </li>
                        <li class="dropdown-notifications-list scrollable-container">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item list-group-item-action dropdown-notifications-item">
                                    <a href="{{ route('membership_payment') }}" class="d-flex align-items-center text-body">
                                        <div class="flex-shrink-0 me-3">
                                            <span class="avatar-initial rounded-circle bg-label-warning p-2">
                                                <i class="bx bx-credit-card"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0 small">Payment Pending</h6>
                                            <small class="text-muted">Menunggu verifikasi pembayaran</small>
                                        </div>
                                        <span class="badge {{ $alerts['pending_payments'] > 0 ? 'bg-warning' : 'bg-label-secondary' }}">
                                            {{ $alerts['pending_payments'] }}
                                        </span>
                                    </a>
                                </li>
                                <li class="list-group-item list-group-item-action dropdown-notifications-item">
                                    <a href="{{ route('gym_review') }}" class="d-flex align-items-center text-body">
                                        <div class="flex-shrink-0 me-3">
                                            <span class="avatar-initial rounded-circle bg-label-info p-2">
                                                <i class="bx bx-star"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0 small">Review Belum Di-approve</h6>
                                            <small class="text-muted">Moderasi ulasan member gym</small>
                                        </div>
                                        <span class="badge {{ $alerts['pending_reviews'] > 0 ? 'bg-info' : 'bg-label-secondary' }}">
                                            {{ $alerts['pending_reviews'] }}
                                        </span>
                                    </a>
                                </li>
                                <li class="list-group-item list-group-item-action dropdown-notifications-item">
                                    <a href="{{ route('profit_transaction') }}" class="d-flex align-items-center text-body">
                                        <div class="flex-shrink-0 me-3">
                                            <span class="avatar-initial rounded-circle bg-label-danger p-2">
                                                <i class="bx bx-transfer"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0 small">Profit Sharing Pending</h6>
                                            <small class="text-muted">Payout mitra gym menunggu proses</small>
                                        </div>
                                        <span class="badge {{ $alerts['pending_profits'] > 0 ? 'bg-danger' : 'bg-label-secondary' }}">
                                            {{ $alerts['pending_profits'] }}
                                        </span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="dropdown-menu-footer border-top text-center py-2">
                            <a href="{{ route('notification') }}" class="small text-primary fw-semibold">
                                Kelola Broadcast Notifikasi
                            </a>
                        </li>
                    </ul>
                </li>
                <!--/ Action Alerts Bell -->

                <!-- Quick links  -->
                <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown me-2 me-xl-0">
                    <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown"
                        data-bs-auto-close="outside" aria-expanded="false">
                        <i class="bx bx-grid-alt bx-sm"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end py-0">
                        <div class="dropdown-menu-header border-bottom">
                            <div class="dropdown-header d-flex align-items-center py-3">
                                <h5 class="text-body mb-0 me-auto">Shortcuts</h5>
                            </div>
                        </div>
                        <div class="dropdown-shortcuts-list scrollable-container">
                            <div class="row row-bordered overflow-visible g-0">
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-success rounded-circle mb-2">
                                        <i class="bx bx-qr-scan fs-4"></i>
                                    </span>
                                    <a href="{{ route('attandence') }}" class="stretched-link">Attendance</a>
                                    <small class="text-muted mb-0">Scan QR Check-in</small>
                                </div>
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-primary rounded-circle mb-2">
                                        <i class="bx bx-file fs-4"></i>
                                    </span>
                                    <a href="{{ route('report') }}" class="stretched-link">Report</a>
                                    <small class="text-muted mb-0">Excel &amp; Cetak PDF</small>
                                </div>
                            </div>
                            <div class="row row-bordered overflow-visible g-0">
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-warning rounded-circle mb-2">
                                        <i class="bx bx-credit-card fs-4"></i>
                                    </span>
                                    <a href="{{ route('membership_payment') }}" class="stretched-link">Payment</a>
                                    <small class="text-muted mb-0">Verifikasi Transaksi</small>
                                </div>
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-info rounded-circle mb-2">
                                        <i class="bx bx-transfer fs-4"></i>
                                    </span>
                                    <a href="{{ route('profit_transaction') }}" class="stretched-link">Profit</a>
                                    <small class="text-muted mb-0">Bagi Hasil Mitra</small>
                                </div>
                            </div>
                            <div class="row row-bordered overflow-visible g-0">
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-secondary rounded-circle mb-2">
                                        <i class="bx bx-bell fs-4"></i>
                                    </span>
                                    <a href="{{ route('notification') }}" class="stretched-link">Notification</a>
                                    <small class="text-muted mb-0">Broadcast Member</small>
                                </div>
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-secondary rounded-circle mb-2">
                                        <i class="bx bx-globe fs-4"></i>
                                    </span>
                                    <a href="{{ route('landing') }}" target="_blank" class="stretched-link">Landing Page</a>
                                    <small class="text-muted mb-0">Halaman Promosi</small>
                                </div>
                            </div>
                            <div class="row row-bordered overflow-visible g-0">
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-secondary rounded-circle mb-2">
                                        <i class="bx bx-user fs-4"></i>
                                    </span>
                                    <a href="{{ route('user') }}" class="stretched-link">Users</a>
                                    <small class="text-muted mb-0">Kelola Akun</small>
                                </div>
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon bg-label-secondary rounded-circle mb-2">
                                        <i class="bx bx-cog fs-4"></i>
                                    </span>
                                    <a href="{{ route('setting') }}" class="stretched-link">Setting</a>
                                    <small class="text-muted mb-0">Konfigurasi Sistem</small>
                                </div>
                            </div>
                            @if (isAllowedAccess('download_apk', 'a_read'))
                                <div class="row row-bordered overflow-visible g-0">
                                    <div class="dropdown-shortcuts-item col">
                                        <span class="dropdown-shortcuts-icon bg-label-success rounded-circle mb-2">
                                            <i class="bx bxl-android fs-4"></i>
                                        </span>
                                        <a href="{{ route('download_apk') }}" class="stretched-link">Download APK</a>
                                        <small class="text-muted mb-0">Aplikasi Android GMA</small>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </li>
                <!-- Quick links -->

                <!-- User -->
                <li class="nav-item navbar-dropdown dropdown-user dropdown">
                    <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                        <div class="avatar avatar-online">
                            <img src="{{ Session::get('user') && Session::get('user')->photo
                                ? asset('storage/' . Session::get('user')->photo)
                                : asset('assets/img/default-user.png') }}"
                                alt="User Photo" class="rounded-circle" />
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="#">
                                <div class="d-flex">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="avatar avatar-online">
                                            <img src="{{ Session::get('user') && Session::get('user')->photo
                                                ? asset('storage/' . Session::get('user')->photo)
                                                : asset('assets/img/default-user.png') }}"
                                                alt="User Photo" class="rounded-circle" />
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="fw-semibold d-block lh-1">{{ Session::get('user')->name }}</span>
                                        <small>{{ Session::get('user')->role_name }}</small>
                                    </div>
                                </div>
                            </a>
                        </li>
                        <li>
                            <div class="dropdown-divider"></div>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile') }}">
                                <i class="bx bx-user me-2"></i>
                                <span class="align-middle">Profile</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('setting') }}">
                                <i class="bx bx-cog me-2"></i>
                                <span class="align-middle">Setting</span>
                            </a>
                        </li>
                        <li>
                            <div class="dropdown-divider"></div>
                        </li>
                        <li x-data="logoutHandler()">
                            <a class="dropdown-item" href="javascript:void(0);" @click.prevent="logout()">
                                <i class="bx bx-power-off me-2"></i>
                                <span class="align-middle">Log Out</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <!--/ User -->
            </ul>
        </div>
    </div>
</nav>
