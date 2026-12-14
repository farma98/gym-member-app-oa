@extends('layouts.home.index', ['title' => $data['title'] ?? 'Download APK', 'submenu' => 'download_apk', 'page' => 'download_apk'])
@include('pages.home.download_apk.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="downloadApkManager()" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" />

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-4">
            {{-- Left Column: Primary Download Card + Upload Form --}}
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <span class="apk-hero-icon">
                                    <i class="bx bxl-android"></i>
                                </span>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h4 class="mb-0 fw-bold">{{ $apkInfo['app_name'] ?? 'Gym Member OA' }}</h4>
                                        @if ($apkInfo)
                                            <span class="badge bg-label-success">
                                                <i class="bx bx-check-circle me-1"></i>APK Siap Diunduh
                                            </span>
                                        @else
                                            <span class="badge bg-label-warning">
                                                <i class="bx bx-time-five me-1"></i>Belum Ada File APK
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-muted mb-0 mt-1 small">
                                        Aplikasi Android resmi untuk Member (Eksplorasi Gym, Membership, QR Pass) &amp; Admin/Staff (Scan QR Check-in).
                                    </p>
                                </div>
                            </div>
                        </div>

                        @if ($apkInfo)
                            <div class="row g-3 mb-4">
                                <div class="col-sm-6 col-md-3">
                                    <div class="apk-meta-tile">
                                        <div class="apk-meta-label">Versi</div>
                                        <div class="apk-meta-value">
                                            v{{ $apkInfo['version'] }}<span class="text-muted fw-normal">+{{ $apkInfo['build_number'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="apk-meta-tile">
                                        <div class="apk-meta-label">Ukuran File</div>
                                        <div class="apk-meta-value">{{ $apkInfo['size_formatted'] }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="apk-meta-tile">
                                        <div class="apk-meta-label">Diperbarui</div>
                                        <div class="apk-meta-value small">{{ $apkInfo['updated_label'] }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="apk-meta-tile">
                                        <div class="apk-meta-label">Package ID</div>
                                        <div class="apk-meta-value small">{{ $apkInfo['package_id'] }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-4">
                                <a href="{{ $apkInfo['download_url'] }}" class="btn btn-primary btn-lg">
                                    <i class="bx bx-download me-2"></i>Download APK ({{ $apkInfo['size_formatted'] }})
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-lg"
                                    @click="copyText(@js($apkInfo['public_url']), 'Link download APK berhasil disalin!')">
                                    <i class="bx bx-copy me-1"></i>Salin Link Download
                                </button>
                            </div>

                            <div class="border-top pt-3">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="small text-muted fw-semibold mb-1">Nama File</div>
                                        <div class="fw-medium">{{ $apkInfo['filename'] }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="small text-muted fw-semibold mb-1">Target Backend API</div>
                                        <div class="fw-medium text-break">{{ $apkInfo['api_url'] }}</div>
                                    </div>
                                    @if (!empty($apkInfo['release_notes']))
                                        <div class="col-12">
                                            <div class="small text-muted fw-semibold mb-1">Catatan Rilis</div>
                                            <div class="p-3 rounded bg-light small">{{ $apkInfo['release_notes'] }}</div>
                                        </div>
                                    @endif
                                    @if (!empty($apkInfo['sha256']))
                                        <div class="col-12">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small text-muted fw-semibold">SHA-256 Checksum</span>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                                                    @click="copyText(@js($apkInfo['sha256']), 'SHA-256 checksum berhasil disalin!')">
                                                    <i class="bx bx-copy me-1"></i>Salin
                                                </button>
                                            </div>
                                            <code class="apk-sha-code">{{ $apkInfo['sha256'] }}</code>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bx bx-info-circle fs-4 mt-1"></i>
                                    <div>
                                        <h6 class="alert-heading mb-1">File APK Belum Tersedia</h6>
                                        <p class="mb-0 small">
                                            Belum ada file <code>.apk</code> di folder <code>storage/app/public/uploads/apk/</code>.
                                            Silakan unggah file APK release melalui form di bawah ini.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Upload / Update New APK Card --}}
                @if ($canUpload)
                    <div class="card mb-4">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">
                                <i class="bx bx-cloud-upload me-1 text-primary"></i> Upload / Perbarui Versi APK
                            </h5>
                            <span class="badge bg-label-secondary">Maks. 200 MB (.apk)</span>
                        </div>
                        <div class="card-body">
                            <form @submit.prevent="uploadApk" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">File APK <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control" accept=".apk,application/vnd.android.package-archive"
                                            x-ref="apkInput" @change="handleFileChange" required>
                                        <div class="text-danger small mt-1" x-text="errors.apk_file?.[0]"></div>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Versi <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" x-model="form.version"
                                            placeholder="1.0.0" required>
                                        <div class="text-danger small mt-1" x-text="errors.version?.[0]"></div>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Build Number</label>
                                        <input type="text" class="form-control" x-model="form.build_number"
                                            placeholder="1">
                                        <div class="text-danger small mt-1" x-text="errors.build_number?.[0]"></div>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Target Backend API URL</label>
                                        <input type="url" class="form-control" x-model="form.api_url"
                                            placeholder="https://tubanictcode.com/gym-member">
                                        <div class="text-danger small mt-1" x-text="errors.api_url?.[0]"></div>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Catatan Rilis</label>
                                        <textarea class="form-control" rows="2" x-model="form.release_notes"
                                            placeholder="Contoh: Perbaikan QR Scanner, optimasi performa, dsb."></textarea>
                                        <div class="text-danger small mt-1" x-text="errors.release_notes?.[0]"></div>
                                    </div>

                                    <div class="col-12" x-show="uploading" x-cloak>
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span>Mengunggah file APK...</span>
                                            <span class="fw-semibold" x-text="uploadProgress + '%'"></span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                                role="progressbar" :style="'width: ' + uploadProgress + '%'"></div>
                                        </div>
                                    </div>

                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary" :disabled="uploading">
                                            <span x-show="!uploading" x-cloak>
                                                <i class="bx bx-upload me-1"></i> Upload &amp; Aktifkan APK
                                            </span>
                                            <span x-show="uploading" x-cloak>
                                                <span class="spinner-border spinner-border-sm me-1"></span> Mengunggah...
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                {{-- Archive / Available APK Files Table --}}
                @if (!empty($apkFiles))
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">
                                <i class="bx bx-history me-1"></i> Daftar File APK di Server
                            </h5>
                            <span class="badge bg-label-primary">{{ count($apkFiles) }} file</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>File APK</th>
                                        <th>Ukuran</th>
                                        <th>Diperbarui</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($apkFiles as $item)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $item['filename'] }}</div>
                                                <small class="text-muted">v{{ $item['version'] }}</small>
                                            </td>
                                            <td>{{ $item['size_formatted'] }}</td>
                                            <td><small>{{ $item['updated_label'] }}</small></td>
                                            <td>
                                                @if ($item['is_active'])
                                                    <span class="badge bg-label-success">Aktif</span>
                                                @else
                                                    <span class="badge bg-label-secondary">Arsip</span>
                                                @endif
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <a href="{{ $item['download_url'] }}" class="btn btn-sm btn-label-primary me-1"
                                                    title="Download APK">
                                                    <i class="bx bx-download"></i>
                                                </a>
                                                @if ($canDelete)
                                                    <button type="button" class="btn btn-sm btn-label-danger"
                                                        title="Hapus APK"
                                                        @click="deleteApk(@js($item['filename']))">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Column: QR Code + Install Guide --}}
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-qr me-1 text-primary"></i> Scan QR di HP Android
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        @if ($apkInfo && $qrCodeDataUri)
                            <div class="apk-qr-box mb-3">
                                <img src="{{ $qrCodeDataUri }}" alt="QR Download APK {{ $apkInfo['app_name'] }}">
                            </div>
                            <p class="small text-muted mb-2">
                                Arahkan kamera HP Android ke QR Code di atas untuk langsung mengunduh file
                                <strong>{{ $apkInfo['filename'] }}</strong>.
                            </p>
                            <a href="{{ $apkInfo['public_url'] }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bx bx-link-external me-1"></i>Buka Link Langsung
                            </a>
                        @else
                            <div class="py-4 text-muted">
                                <i class="bx bx-qr-scan fs-1 mb-2 d-block opacity-50"></i>
                                <small>QR Code akan muncul otomatis setelah file APK tersedia.</small>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-book-open me-1 text-primary"></i> Panduan Instalasi Android
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-3 mb-3">
                            <span class="apk-step-badge">1</span>
                            <div class="small">
                                <strong>Unduh file APK</strong> melalui tombol Download atau scan QR Code langsung dari HP Android.
                            </div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <span class="apk-step-badge">2</span>
                            <div class="small">
                                Buka file <code>.apk</code> dari notifikasi unduhan atau aplikasi <strong>File Manager</strong>.
                            </div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <span class="apk-step-badge">3</span>
                            <div class="small">
                                Jika diminta, aktifkan izin <strong>Install unknown apps (Sumber tidak dikenal)</strong> untuk browser Anda, lalu ketuk <strong>Install</strong>.
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="apk-step-badge">4</span>
                            <div class="small">
                                Buka aplikasi <strong>Gym Member OA</strong>, lalu login menggunakan akun Admin/Staff (untuk Scan QR Check-in) atau akun Member.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('pages.home.download_apk.js')
