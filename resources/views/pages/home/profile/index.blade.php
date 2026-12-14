@extends('layouts.home.index', ['title' => 'Menu Profile', 'submenu' => 'profile', 'page' => 'profile'])
@include('pages.home.profile.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="profileData" x-init="init()">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="card mb-4">
                    <div class="user-profile-header-banner">
                        <img src="{{ asset('assets/img/pages/profile-banner-gma.svg') }}" alt="Banner image" class="rounded-top w-100" style="object-fit: cover;" />
                    </div>
                    <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-4">
                        <div class="flex-shrink-0 mx-sm-0 mx-auto" style="margin-top: -100px;">
                            <img :src="photoPreview" alt="user image"
                                class="d-block h-auto ms-0 ms-sm-4 rounded-3 user-profile-img" />
                        </div>
                        <div class="flex-grow-1 mt-3 mt-sm-5">
                            <div
                                class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-4 flex-md-row flex-column gap-4">
                                <div class="user-profile-info">
                                    <h4 x-text="profile.name">{{ $data['data']->name }}</h4>
                                    <ul
                                        class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-2">
                                        <li class="list-inline-item fw-semibold"><i class="bx bx-map"></i>
                                            <span x-text="profile.address || '-'">{{ $data['data']->address ?: '-' }}</span>
                                        </li>
                                        <li class="list-inline-item fw-semibold">
                                            <i class="bx bx-calendar-alt"></i>
                                            {{ \Carbon\Carbon::parse($user->created_at)->format('d F Y') }}
                                        </li>
                                    </ul>
                                </div>
                                <span class="badge bg-label-success">
                                    {{ $data['data']->status == 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!--/ Header -->

        <!-- User Profile Content -->
        <div class="row">
            <div class="col-xl-4 col-lg-5 col-md-5">
                <!-- About User -->
                <div class="card mb-4">
                    <div class="card-body">
                        <small class="text-muted text-uppercase">About</small>
                        <ul class="list-unstyled mb-4 mt-3">
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-user"></i><span class="fw-semibold mx-2">Full Name:</span>
                                <span x-text="profile.name">{{ $data['data']->name }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-id-card"></i><span class="fw-semibold mx-2">Username:</span>
                                <span x-text="profile.username">{{ $data['data']->username }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-check"></i><span class="fw-semibold mx-2">Status:</span>
                                <span>{{ $data['data']->status == 1 ? 'Active' : 'Inactive' }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-star"></i><span class="fw-semibold mx-2">Role:</span>
                                <span>{{ $data['data']->role->r_name ?? '-' }}</span>
                            </li>
                        </ul>
                        <small class="text-muted text-uppercase">Contacts</small>
                        <ul class="list-unstyled mb-4 mt-3">
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-phone"></i><span class="fw-semibold mx-2">Contact:</span>
                                <span x-text="profile.phone || '-'">{{ $data['data']->phone ?: '-' }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-envelope"></i><span class="fw-semibold mx-2">Email:</span>
                                <span x-text="profile.email">{{ $data['data']->email }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <!--/ About User -->
            </div>

            <div class="col-xl-8 col-lg-7 col-md-7">
                <!-- Navigation Tabs -->
                <ul class="nav nav-pills mb-3" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="activeTab === 'edit' && 'active'"
                            @click="switchTab('edit')">
                            <i class="bx bx-user-check me-1"></i> Edit Profile
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="activeTab === 'password' && 'active'"
                            @click="switchTab('password')">
                            <i class="bx bx-lock-alt me-1"></i> Ganti Password
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="activeTab === 'history' && 'active'"
                            @click="switchTab('history')">
                            <i class="bx bx-history me-1"></i> History Membership
                        </button>
                    </li>
                </ul>

                <!-- Tab 1: Edit Profile -->
                <div class="card mb-4" x-show="activeTab === 'edit'" x-cloak>
                    <div class="card-header">
                        <h5 class="card-title mb-0">Pengaturan Profil Akun</h5>
                    </div>
                    <div class="card-body">
                        <form @submit.prevent="submitProfile">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <img :src="photoPreview" alt="Preview" class="rounded" width="72" height="72"
                                    style="object-fit: cover;">
                                <div>
                                    <label for="profile_photo" class="btn btn-sm btn-outline-primary mb-1">
                                        <i class="bx bx-upload me-1"></i> Ganti Foto Profil
                                    </label>
                                    <input type="file" id="profile_photo" class="d-none"
                                        accept="image/jpeg,image/png,image/webp" @change="handlePhotoChange">
                                    <div class="text-muted small">Format JPG/PNG/WEBP, maksimal 2MB.</div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" x-model="profileForm.name" required>
                                    <div class="text-danger small mt-1" x-text="profileErrors.name?.[0]"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" x-model="profileForm.username" required>
                                    <div class="text-danger small mt-1" x-text="profileErrors.username?.[0]"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" x-model="profileForm.email" required>
                                    <div class="text-danger small mt-1" x-text="profileErrors.email?.[0]"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">No. Telepon / WA</label>
                                    <input type="text" class="form-control" x-model="profileForm.phone">
                                    <div class="text-danger small mt-1" x-text="profileErrors.phone?.[0]"></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Alamat</label>
                                    <textarea class="form-control" rows="2" x-model="profileForm.address"></textarea>
                                    <div class="text-danger small mt-1" x-text="profileErrors.address?.[0]"></div>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-primary" :disabled="savingProfile">
                                    <span x-show="!savingProfile"><i class="bx bx-save me-1"></i> Simpan Perubahan</span>
                                    <span x-show="savingProfile"><span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tab 2: Change Password -->
                <div class="card mb-4" x-show="activeTab === 'password'" x-cloak>
                    <div class="card-header">
                        <h5 class="card-title mb-0">Ubah Password Akun</h5>
                    </div>
                    <div class="card-body">
                        <form @submit.prevent="submitPassword">
                            <div class="mb-3">
                                <label class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" x-model="passwordForm.current_password"
                                    autocomplete="current-password" required>
                                <div class="text-danger small mt-1" x-text="passwordErrors.current_password?.[0]"></div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" x-model="passwordForm.new_password"
                                        autocomplete="new-password" minlength="8" required>
                                    <div class="text-danger small mt-1" x-text="passwordErrors.new_password?.[0]"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control"
                                        x-model="passwordForm.new_password_confirmation"
                                        autocomplete="new-password" minlength="8" required>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">Minimal 8 karakter dan berbeda dari password saat ini.</small>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-warning" :disabled="savingPassword">
                                    <span x-show="!savingPassword"><i class="bx bx-key me-1"></i> Perbarui Password</span>
                                    <span x-show="savingPassword"><span class="spinner-border spinner-border-sm me-1"></span> Memproses...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tab 3: History Membership -->
                <div x-show="activeTab === 'history'" x-cloak>
                    <x-datatable :title="$data['title']" table-id="datatable">
                        <x-slot name="thead">
                            <tr>
                                <th>No</th>
                                <th>Plan</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Credit</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Option</th>
                            </tr>
                        </x-slot>
                    </x-datatable>
                </div>
            </div>
        </div>
        <!--/ User Profile Content -->
    </div>
@endsection

@include('pages.home.profile.js')
