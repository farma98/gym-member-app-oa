@extends('layouts.auth.index', ['title' => 'Login'])
@section('content')
    <div class="authentication-inner row m-0">
        <!-- /Left Text -->
        <div class="d-none d-lg-flex col-lg-7 col-xl-8 align-items-center">
            <div class="flex-row text-center mx-auto px-4">
                <img src="{{ asset('assets/img/pages/login-gma.svg') }}" alt="GMA Multi-Gym Membership Platform" width="520"
                    class="img-fluid authentication-cover-img mb-4" />
                <div class="mx-auto" style="max-width: 480px;">
                    <h3 class="fw-bold mb-2">Portal Operasional Multi-Gym</h3>
                    <p class="text-muted mb-0">
                        Kelola keanggotaan, verifikasi pembayaran, check-in QR Code, dan bagi hasil mitra gym dalam satu dashboard terpadu.
                    </p>
                </div>
            </div>
        </div>
        <!-- /Left Text -->

        <!-- Login -->
        <div class="d-flex col-12 col-lg-5 col-xl-4 align-items-center authentication-bg p-sm-5 p-4">
            <div class="w-px-400 mx-auto">
                <!-- Logo -->
                <div class="app-brand mb-4">
                    <a href="{{ route('landing') }}" class="app-brand-link gap-2 mb-2">
                        @if (!empty($appSetting?->st_logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($appSetting->st_logo))
                            <img src="{{ asset('storage/' . $appSetting->st_logo) }}" alt="{{ $appSetting->st_name ?? 'GMA' }}"
                                style="height: 34px; width: auto; border-radius: 8px; object-fit: contain;" />
                        @else
                            <span class="gma-brand-badge"><i class="bx bx-dumbbell"></i></span>
                        @endif
                        <span class="app-brand-text demo h3 mb-0 fw-bold">{{ $appSetting->st_name ?? 'GMA' }}</span>
                    </a>
                </div>
                <!-- /Logo -->
                <h4 class="mb-2 fw-bold">Selamat Datang di {{ $appSetting->st_name ?? 'Gym Member App' }}</h4>
                <p class="mb-4 text-muted">Masuk ke akun admin atau staf gym untuk mengelola operasional.</p>

                <div x-data="loginForm()">
                    <form @submit.prevent="submitForm" id="formLogin" class="mb-3">
                        <div id="errors-list">
                            <template x-for="(error, index) in errors" :key="index">
                                <div class="alert alert-danger" x-text="error"></div>
                            </template>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email or Username</label>
                            <input type="text" class="form-control" id="email" name="email"
                                placeholder="Enter your email or username" x-model="email" autofocus />
                        </div>

                        <div class="mb-3 form-password-toggle">
                            <div class="d-flex justify-content-between">
                                <label class="form-label" for="password">Password</label>
                                <a href="{{ route('landing') }}">
                                    <small><i class="bx bx-arrow-back"></i> Kembali ke Beranda</small>
                                </a>
                            </div>
                            <div class="input-group input-group-merge">
                                <input type="password" id="password" class="form-control" name="password"
                                    placeholder="••••••••••••" aria-describedby="password" x-model="password" />
                                <span class="input-group-text cursor-pointer" @click="togglePassword">
                                    <i :class="showPassword ? 'bx bx-show' : 'bx bx-hide'"></i>
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember-me" x-model="remember" />
                                <label class="form-check-label" for="remember-me"> Remember Me For 30 Days </label>
                            </div>
                        </div>

                        <button class="btn btn-primary d-grid w-100" type="submit" x-bind:disabled="loading">
                            <template x-if="loading">
                                <span class="spinner-border spinner-border-sm"></span>
                            </template>
                            <template x-if="!loading">
                                <span>Login</span>
                            </template>
                        </button>
                    </form>

                    @if (!empty($showLoginShortcuts) && !empty($loginShortcuts))
                        <div class="divider my-4">
                            <div class="divider-text">Pintasan Akun Demo</div>
                        </div>

                        <div class="d-grid gap-2">
                            @foreach ($loginShortcuts as $shortcut)
                                <button type="button"
                                    class="btn d-flex align-items-center justify-content-between text-start py-2 px-3"
                                    :class="email === @js($shortcut['email']) ? 'btn-outline-primary' : 'btn-outline-secondary'"
                                    @click="fillShortcut(@js($shortcut['email']), @js($shortcut['password']))"
                                    :disabled="loading">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge {{ $shortcut['badge'] }} p-2 rounded">
                                            <i class="bx {{ $shortcut['icon'] }}"></i>
                                        </span>
                                        <div>
                                            <div class="fw-semibold lh-1 mb-1">{{ $shortcut['label'] }}</div>
                                            <small class="text-muted">{{ $shortcut['email'] }}</small>
                                        </div>
                                    </div>
                                    <span class="badge bg-label-secondary">Isi</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="text-muted text-center small mt-2 mb-0">
                            Klik akun demo di atas untuk mengisi form login secara otomatis.
                        </p>
                    @endif
                </div>

            </div>
        </div>
        <!-- /Login -->
    </div>

    @include('pages.auth.js')
@endsection
