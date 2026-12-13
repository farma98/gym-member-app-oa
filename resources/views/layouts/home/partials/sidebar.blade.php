<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <svg width="26px" height="26px" viewBox="0 0 26 26" version="1.1" xmlns="http://www.w3.org/2000/svg"
                    xmlns:xlink="http://www.w3.org/1999/xlink">
                    <title>{{ $title }}</title>
                    <defs>
                        <linearGradient x1="50%" y1="0%" x2="50%" y2="100%"
                            id="linearGradient-1">
                            <stop stop-color="#5A8DEE" offset="0%"></stop>
                            <stop stop-color="#699AF9" offset="100%"></stop>
                        </linearGradient>
                        <linearGradient x1="0%" y1="0%" x2="100%" y2="100%"
                            id="linearGradient-2">
                            <stop stop-color="#FDAC41" offset="0%"></stop>
                            <stop stop-color="#E38100" offset="100%"></stop>
                        </linearGradient>
                    </defs>
                    <g id="Pages" stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                        <g id="Login---V2" transform="translate(-667.000000, -290.000000)">
                            <g id="Login" transform="translate(519.000000, 244.000000)">
                                <g id="Logo" transform="translate(148.000000, 42.000000)">
                                    <g id="icon" transform="translate(0.000000, 4.000000)">
                                        <path
                                            d="M13.8863636,4.72727273 C18.9447899,4.72727273 23.0454545,8.82793741 23.0454545,13.8863636 C23.0454545,18.9447899 18.9447899,23.0454545 13.8863636,23.0454545 C8.82793741,23.0454545 4.72727273,18.9447899 4.72727273,13.8863636 C4.72727273,13.5423509 4.74623858,13.2027679 4.78318172,12.8686032 L8.54810407,12.8689442 C8.48567157,13.19852 8.45300462,13.5386269 8.45300462,13.8863636 C8.45300462,16.887125 10.8856023,19.3197227 13.8863636,19.3197227 C16.887125,19.3197227 19.3197227,16.887125 19.3197227,13.8863636 C19.3197227,10.8856023 16.887125,8.45300462 13.8863636,8.45300462 C13.5386269,8.45300462 13.19852,8.48567157 12.8689442,8.54810407 L12.8686032,4.78318172 C13.2027679,4.74623858 13.5423509,4.72727273 13.8863636,4.72727273 Z"
                                            id="Combined-Shape" fill="#4880EA"></path>
                                        <path
                                            d="M13.5909091,1.77272727 C20.4442608,1.77272727 26,7.19618701 26,13.8863636 C26,20.5765403 20.4442608,26 13.5909091,26 C6.73755742,26 1.18181818,20.5765403 1.18181818,13.8863636 C1.18181818,13.540626 1.19665566,13.1982714 1.22574292,12.8598734 L6.30410592,12.859962 C6.25499466,13.1951893 6.22958398,13.5378796 6.22958398,13.8863636 C6.22958398,17.8551125 9.52536149,21.0724191 13.5909091,21.0724191 C17.6564567,21.0724191 20.9522342,17.8551125 20.9522342,13.8863636 C20.9522342,9.91761479 17.6564567,6.70030817 13.5909091,6.70030817 C13.2336969,6.70030817 12.8824272,6.72514561 12.5388136,6.77314791 L12.5392575,1.81561642 C12.8859498,1.78721495 13.2366963,1.77272727 13.5909091,1.77272727 Z"
                                            id="Combined-Shape2" fill="url(#linearGradient-1)"></path>
                                        <rect id="Rectangle" fill="url(#linearGradient-2)" x="0" y="0"
                                            width="7.68181818" height="7.68181818"></rect>
                                    </g>
                                </g>
                            </g>
                        </g>
                    </g>
                </svg>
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
                    <div data-i18n="Membership">Membership <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_transaction', 'a_read'))
            <li class="menu-item {{ $page == 'membership_payment' ? 'active' : '' }}">
                <a href="{{ route('membership_payment') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-chart"></i>
                    <div data-i18n="Payment">Payment <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_attandence', 'a_read'))
            <li class="menu-item {{ $page == 'attandence' ? 'active' : '' }}">
                <a href="{{ route('attandence') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-qr"></i>
                    <div data-i18n="Attandence">Attandence <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_review', 'a_read'))
            <li class="menu-item {{ $page == 'gym_review' ? 'active' : '' }}">
                <a href="{{ route('gym_review') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-star"></i>
                    <div data-i18n="Gym Review">Gym Review <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_notification', 'a_read'))
            <li class="menu-item {{ $page == 'notification' ? 'active' : '' }}">
                <a href="{{ route('notification') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-bell"></i>
                    <div data-i18n="Notification">Notification <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            </li>
        @endif
        @if (isAllowedAccess('gym_report', 'a_read'))
            <li class="menu-item {{ $page == 'report' ? 'active' : '' }}">
                <a href="{{ route('report') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file"></i>
                    <div data-i18n="Report">Report <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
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
                            <div data-i18n="Province">Province <i class="menu-icon tf-icons bx bx-badge-check"></i>
                            </div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_city', 'a_read'))
                    <li class="menu-item {{ $page == 'city' ? 'active' : '' }}">
                        <a href="{{ route('city') }}" class="menu-link">
                            <div data-i18n="City">City <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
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
                            <div data-i18n="Area">Area <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_gym_staff', 'a_read'))
                    <li class="menu-item {{ $page == 'staff' ? 'active' : '' }}">
                        <a href="{{ route('gym_staff') }}" class="menu-link">
                            <div data-i18n="Staff">Staff <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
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
                            <div data-i18n="Plan">Plan <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_package_gym', 'a_read'))
                    <li class="menu-item {{ $page == 'plan_gym' ? 'active' : '' }}">
                        <a href="{{ route('plan_gym') }}" class="menu-link">
                            <div data-i18n="Gym">Gym <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_gym_profit', 'a_read'))
                    <li class="menu-item {{ $page == 'profit_gym' ? 'active' : '' }}">
                        <a href="{{ route('profit_gym') }}" class="menu-link">
                            <div data-i18n="Profit">Profit <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_profit_transaction', 'a_read'))
                    <li class="menu-item {{ $page == 'profit_transaction' ? 'active' : '' }}">
                        <a href="{{ route('profit_transaction') }}" class="menu-link">
                            <div data-i18n="Profit Transaction">Profit Transaction <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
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
                    <div data-i18n="Payment Method">Payment Method <i
                            class="menu-icon tf-icons bx bx-badge-check"></i>
                    </div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('md_management_user', 'a_read') || isAllowedAccess('md_management_role', 'a_read'))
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
                            <div data-i18n="User">User <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('md_management_role', 'a_read'))
                    <li class="menu-item {{ $page == 'role' ? 'active' : '' }}">
                        <a href="{{ route('role') }}" class="menu-link">
                            <div data-i18n="Role">Role <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>

        <li class="menu-item {{ $submenu == 'setting' ? 'open' : '' }}">
            @if (isAllowedAccess('md_setting_menu', 'a_read') || isAllowedAccess('setting_system', 'a_read'))
                <a href="#" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div data-i18n="Settings">Setting <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                </a>
            @endif
            <ul class="menu-sub">
                @if (isAllowedAccess('md_setting_menu', 'a_read'))
                    <li class="menu-item {{ $page == 'menu' ? 'active' : '' }}">
                        <a href="{{ route('menu') }}" class="menu-link">
                            <div data-i18n="Menu">Menu <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
                @if (isAllowedAccess('setting_system', 'a_read'))
                    <li class="menu-item {{ $page == 'system' ? 'active' : '' }}">
                        <a href="{{ route('setting') }}" class="menu-link">
                            <div data-i18n="System">System <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
                        </a>
                    </li>
                @endif
            </ul>
        </li>

        @if (isAllowedAccess('log_history', 'a_read'))
            <li class="menu-item {{ $page == 'audit_log' ? 'active' : '' }}">
                <a href="{{ route('audit_log') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-crop"></i>
                    <div data-i18n="Log History">Log History <i class="menu-icon tf-icons bx bx-badge-check"></i>
                    </div>
                </a>
            </li>
        @endif

        @if (isAllowedAccess('profile', 'a_read'))
            <li class="menu-item {{ $page == 'profile' ? 'active' : '' }}">
                <a href="{{ route('profile') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user-circle"></i>
                    <div data-i18n="Profile">Profile <i class="menu-icon tf-icons bx bx-badge-check"></i></div>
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
