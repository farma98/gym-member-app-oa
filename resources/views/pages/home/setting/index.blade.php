@extends('layouts.home.index', ['title' => 'Menu Data System', 'submenu' => 'setting', 'page' => 'system'])
@include('pages.home.setting.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="menuDataSetting" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <div class="card">
            <div class="card-body">
                <form @submit.prevent="submitForm" enctype="multipart/form-data">
                    <h6 class="text-uppercase text-muted fw-semibold mb-3">
                        <i class="bx bx-building me-1"></i> Identitas &amp; Kontak Sistem
                    </h6>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Name <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_name" required>
                            <div class="text-danger small mt-1" x-text="errors.st_name?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Phone / WhatsApp <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_phone" required>
                            <div class="text-danger small mt-1" x-text="errors.st_phone?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Email <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <input class="form-control" type="email" x-model="form.st_email" required>
                            <div class="text-danger small mt-1" x-text="errors.st_email?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Address <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_address" required>
                            <div class="text-danger small mt-1" x-text="errors.st_address?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Website <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_website" required>
                            <div class="text-danger small mt-1" x-text="errors.st_website?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Description <span class="text-danger">*</span></label>
                        <div class="col-md-10">
                            <textarea class="form-control" rows="2" x-model="form.st_description" required></textarea>
                            <div class="text-danger small mt-1" x-text="errors.st_description?.[0]"></div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="text-uppercase text-muted fw-semibold mb-3">
                        <i class="bx bx-image me-1"></i> Branding (Logo &amp; Favicon)
                    </h6>

                    <div class="mb-3 row align-items-center">
                        <label class="col-md-2 col-form-label">Logo Brand</label>
                        <div class="col-md-10">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <template x-if="logoPreview">
                                    <img :src="logoPreview" alt="Logo Preview" class="border rounded p-1 bg-light"
                                        style="max-height: 56px; max-width: 180px; object-fit: contain;">
                                </template>
                                <div>
                                    <input class="form-control form-control-sm" type="file"
                                        accept=".jpg,.jpeg,.png,.webp,.svg" @change="handleLogoChange">
                                    <small class="text-muted">PNG/WEBP/SVG transparan disarankan (maks. 2MB). Ditampilkan di Landing Page &amp; Cetak Laporan.</small>
                                    <div class="text-danger small mt-1" x-text="errors.st_logo?.[0]"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 row align-items-center">
                        <label class="col-md-2 col-form-label">Favicon</label>
                        <div class="col-md-10">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <template x-if="faviconPreview">
                                    <img :src="faviconPreview" alt="Favicon Preview" class="border rounded p-1 bg-light"
                                        style="width: 36px; height: 36px; object-fit: contain;">
                                </template>
                                <div>
                                    <input class="form-control form-control-sm" type="file"
                                        accept=".ico,.png,.jpg,.jpeg,.webp,.svg" @change="handleFaviconChange">
                                    <small class="text-muted">Format ICO/PNG/SVG (maks. 1MB). Ikon tab browser Admin &amp; Landing Page.</small>
                                    <div class="text-danger small mt-1" x-text="errors.st_favicon?.[0]"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="text-uppercase text-muted fw-semibold mb-3">
                        <i class="bx bx-mobile-alt me-1"></i> Aplikasi Mobile &amp; Integrasi
                    </h6>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Google Play URL</label>
                        <div class="col-md-10">
                            <input class="form-control" type="url" x-model="form.st_playstore_url"
                                placeholder="https://play.google.com/store/apps/details?id=...">
                            <small class="text-muted">Jika kosong, tombol Google Play di Landing Page otomatis mengarah ke WhatsApp Admin.</small>
                            <div class="text-danger small mt-1" x-text="errors.st_playstore_url?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">App Store URL</label>
                        <div class="col-md-10">
                            <input class="form-control" type="url" x-model="form.st_appstore_url"
                                placeholder="https://apps.apple.com/app/...">
                            <small class="text-muted">Jika kosong, tombol App Store di Landing Page otomatis mengarah ke WhatsApp Admin.</small>
                            <div class="text-danger small mt-1" x-text="errors.st_appstore_url?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Firebase Key (FCM)</label>
                        <div class="col-md-10">
                            <div class="input-group">
                                <input class="form-control" :type="showFirebaseKey ? 'text' : 'password'"
                                    x-model="form.st_firebase_key" placeholder="Opsional: Server Key / FCM Token untuk Push Notification">
                                <button class="btn btn-outline-secondary" type="button"
                                    @click="showFirebaseKey = !showFirebaseKey">
                                    <i class="bx" :class="showFirebaseKey ? 'bx-hide' : 'bx-show'"></i>
                                </button>
                            </div>
                            <div class="text-danger small mt-1" x-text="errors.st_firebase_key?.[0]"></div>
                        </div>
                    </div>

                    <div class="mb-3 row text-end">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary" x-bind:disabled="loading">
                                <span x-show="!loading" x-cloak><i class="bx bx-save me-1"></i> Simpan Pengaturan</span>
                                <span x-show="loading" x-cloak>
                                    <span class="spinner-border spinner-border-sm"></span> Loading...
                                </span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Alert sukses -->
                <div x-show="successMessage" x-transition class="alert alert-success mt-3" x-cloak>
                    <span x-text="successMessage"></span>
                </div>

                <!-- Alert error -->
                <div x-show="errorMessage" x-transition class="alert alert-danger mt-3" x-cloak>
                    <span x-text="errorMessage"></span>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('pages.home.setting.js')
