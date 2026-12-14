<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                @if (!empty($appSetting?->st_logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($appSetting->st_logo))
                    <img src="{{ asset('storage/' . $appSetting->st_logo) }}" alt="{{ $appSetting->st_name ?? 'GMA' }}"
                        style="height: 28px; width: auto; max-width: 34px; border-radius: 6px; object-fit: contain;" />
                @else
                    <span class="gma-brand-badge"><i class="bx bx-dumbbell"></i></span>
                @endif
            </span>
            <span class="app-brand-text demo menu-text fw-bold ms-2">GMA</span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="bx menu-toggle-icon d-none d-xl-block fs-4 align-middle"></i>
            <i class="bx bx-x d-block d-xl-none bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-divider mt-0"></div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        @if (isAllowedAccess('dashboard', 'a_read'))
            <li class="menu-item {{ $page == 'dashboard' ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-home-circle"></i>
                    <div data-i18n="Dashboard">Dashboard</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_membership', 'a_read'))
            <li class="menu-item {{ $page == 'membership' ? 'active' : '' }}">
                <a href="{{ route('membership') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-group"></i>
                    <div data-i18n="Membership">Membership</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_transaction', 'a_read'))
            <li class="menu-item {{ $page == 'membership_payment' ? 'active' : '' }}">
                <a href="{{ route('membership_payment') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-chart"></i>
                    <div data-i18n="Payment">Payment</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_attandence', 'a_read'))
            <li class="menu-item {{ $page == 'attandence' ? 'active' : '' }}">
                <a href="{{ route('attandence') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-qr"></i>
                    <div data-i18n="Attandence">Attandence</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_review', 'a_read'))
            <li class="menu-item {{ $page == 'gym_review' ? 'active' : '' }}">
                <a href="{{ route('gym_review') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-star"></i>
                    <div data-i18n="Gym Review">Gym Review</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_notification', 'a_read'))
            <li class="menu-item {{ $page == 'notification' ? 'active' : '' }}">
                <a href="{{ route('notification') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-bell"></i>
                    <div data-i18n="Notification">Notification</div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_report', 'a_read'))
            <li class="menu-item {{ $page == 'report' ? 'active' : '' }}">
                <a href="{{ route('report') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file"></i>
                    <div data-i18n="Report">Report</div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('md_province', 'a_read') || isAllowedAccess('md_city', 'a_read'))
            <li class="menu-header small text-uppercase"><span class="menu-header-text">Master Data</span></li>
        @endif
        <li class="menu-item {{ $submenu == 'location' ? 'open' : '' }}">
            @if (isAllowedAccess('md_province', 'a_read') || isAllowedAccess('md_city', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-location-plus"></i>
                    <div data-i18n="Location">Location</div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_province', 'a_read'))
                    <li class="menu-item {{ $page == 'province' ? 'active' : '' }}">
                        <a href="{{ route('province') }}" class="menu-link">
                            <div data-i18n="Province">Province
                            </div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_city', 'a_read'))
                    <li class="menu-item {{ $page == 'city' ? 'active' : '' }}">
                        <a href="{{ route('city') }}" class="menu-link">
                            <div data-i18n="City">City</div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>
        <li class="menu-item {{ $submenu == 'gym' ? 'open' : '' }}">
            @if (isAllowedAccess('md_gym_area', 'a_read') || isAllowedAccess('md_gym_staff', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-dumbbell"></i>
                    <div data-i18n="Gym">Gym</div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_gym_area', 'a_read'))
                    <li class="menu-item {{ $page == 'area' ? 'active' : '' }}">
                        <a href="{{ route('gym') }}" class="menu-link">
                            <div data-i18n="Area">Area</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_gym_staff', 'a_read'))
                    <li class="menu-item {{ $page == 'staff' ? 'active' : '' }}">
                        <a href="{{ route('gym_staff') }}" class="menu-link">
                            <div data-i18n="Staff">Staff</div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>
        <li class="menu-item {{ $submenu == 'package' ? 'open' : '' }}">
            @if (isAllowedAccess('md_package_plan', 'a_read') ||
                    isAllowedAccess('md_package_gym', 'a_read') ||
                    isAllowedAccess('md_gym_profit', 'a_read') ||
                    isAllowedAccess('md_profit_transaction', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-folder"></i>
                    <div data-i18n="Package">Package</div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_package_plan', 'a_read'))
                    <li class="menu-item {{ $page == 'plan' ? 'active' : '' }}">
                        <a href="{{ route('plan') }}" class="menu-link">
                            <div data-i18n="Plan">Plan</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_package_gym', 'a_read'))
                    <li class="menu-item {{ $page == 'plan_gym' ? 'active' : '' }}">
                        <a href="{{ route('plan_gym') }}" class="menu-link">
                            <div data-i18n="Gym">Gym</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_gym_profit', 'a_read'))
                    <li class="menu-item {{ $page == 'profit_gym' ? 'active' : '' }}">
                        <a href="{{ route('profit_gym') }}" class="menu-link">
                            <div data-i18n="Profit">Profit</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_profit_transaction', 'a_read'))
                    <li class="menu-item {{ $page == 'profit_transaction' ? 'active' : '' }}">
                        <a href="{{ route('profit_transaction') }}" class="menu-link">
                            <div data-i18n="Profit Transaction">Profit Transaction</div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>
        @if (isAllowedAccess('md_payment_method', 'a_read'))
            <li class="menu-item">
                <a href="{{ route('payment_method') }}"
                    class="menu-link {{ $page == 'payment_method' ? 'active' : '' }}">
                    <i class="menu-icon tf-icons bx bx-wallet"></i>
                    <div data-i18n="Payment Method">Payment Method</div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('md_management_user', 'a_read') ||
                isAllowedAccess('md_management_role', 'a_read') ||
                isAllowedAccess('download_apk', 'a_read'))
            <li class="menu-header small text-uppercase"><span class="menu-header-text">Lainnya</span></li>
        @endif
        <li class="menu-item {{ $submenu == 'management' ? 'open' : '' }}">
            @if (isAllowedAccess('md_management_user', 'a_read') || isAllowedAccess('md_management_role', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Management">Management</div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_management_user', 'a_read'))
                    <li class="menu-item {{ $page == 'user' ? 'active' : '' }}">
                        <a href="{{ route('user') }}" class="menu-link">
                            <div data-i18n="User">User</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_management_role', 'a_read'))
                    <li class="menu-item {{ $page == 'role' ? 'active' : '' }}">
                        <a href="{{ route('role') }}" class="menu-link">
                            <div data-i18n="Role">Role</div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>

        <li class="menu-item {{ $submenu == 'setting' ? 'open' : '' }}">
            @if (isAllowedAccess('md_setting_menu', 'a_read') || isAllowedAccess('setting_system', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div data-i18n="Settings">Setting</div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_setting_menu', 'a_read'))
                    <li class="menu-item {{ $page == 'menu' ? 'active' : '' }}">
                        <a href="{{ route('menu') }}" class="menu-link">
                            <div data-i18n="Menu">Menu</div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('setting_system', 'a_read'))
                    <li class="menu-item {{ $page == 'system' ? 'active' : '' }}">
                        <a href="{{ route('setting') }}" class="menu-link">
                            <div data-i18n="System">System</div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>

        @if (isAllowedAccess('log_history', 'a_read'))
            <li class="menu-item {{ $page == 'audit_log' ? 'active' : '' }}">
                <a href="{{ route('audit_log') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-crop"></i>
                    <div data-i18n="Log History">Log History
                    </div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('download_apk', 'a_read'))
            <li class="menu-item {{ $page == 'download_apk' ? 'active' : '' }}">
                <a href="{{ route('download_apk') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bxl-android"></i>
                    <div data-i18n="Download APK">Download APK</div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('profile', 'a_read'))
            <li class="menu-item {{ $page == 'profile' ? 'active' : '' }}">
                <a href="{{ route('profile') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user-circle"></i>
                    <div data-i18n="Profile">Profile</div>
                </a>
            </li>
        @endif

        <li class="menu-item" x-data="logoutHandler()">
            <a class="menu-link" href="javascript:void(0);" @click.prevent="logout()">
                <i class="menu-icon tf-icons bx bx-log-out"></i>
                <div data-i18n="Logout">Logout</div>
            </a>
        </li>
    </ul>
</aside>
