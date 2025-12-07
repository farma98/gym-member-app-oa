@extends('layouts.home.index', ['title' => 'User Data Management', 'submenu' => 'management', 'page' => 'user'])
@include('pages.home.user.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="userDataManagement" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Photo</th>
                    <th>Role</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal @show.bs.modal="resetForm()">
            <div class="col-6">
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="Applicator" x-model="form.name">
                <div class="text-danger" x-text="errors.name"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Username</label>
                <input type="text" class="form-control" placeholder="App" x-model="form.username">
                <div class="text-danger" x-text="errors.username"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Email</label>
                <input type="email" class="form-control" placeholder="app@gmail.com" x-model="form.email">
                <div class="text-danger" x-text="errors.email"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Phone</label>
                <input type="text" class="form-control" placeholder="085731147130" x-model="form.phone">
                <div class="text-danger" x-text="errors.phone"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Birth Date</label>
                <input type="date" class="form-control" x-model="form.birth_date">
                <div class="text-danger" x-text="errors.birth_date"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Gender</label>
                <select class="form-select" x-model="form.gender">
                    <option selected="">Choose</option>
                    <option value="male">MALE</option>
                    <option value="female">FEMALE</option>
                </select>
                <div class="text-danger" x-text="errors.gender"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Role</label>
                <select id="role_id" name="role_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.role_id"></div>
            </div>

            <div class="col-6">
                <div class="form-password-toggle">
                    <label class="form-label fw-bold" for="basic-default-password32">Password</label>
                    <div class="input-group input-group-merge">
                        <input type="password" class="form-control" x-model="form.password" placeholder="············"
                            aria-describedby="basic-default-password" @focus="showPasswordRules = true"
                            @input="validatePassword()" @blur="hidePasswordRules()">
                        <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                    </div>
                </div>

                <!-- Pesan validasi frontend (hanya tampil saat mengetik) -->
                <template x-if="showPasswordRules && form.password.length > 0">
                    <div class="mt-1 small">
                        <ul class="mb-0 ps-3" style="list-style: disc;">
                            <li :class="passwordValidation.hasLower ? 'text-success' : 'text-danger'">Huruf kecil (a–z)</li>
                            <li :class="passwordValidation.hasUpper ? 'text-success' : 'text-danger'">Huruf besar (A–Z)</li>
                            <li :class="passwordValidation.hasNumber ? 'text-success' : 'text-danger'">Angka (0–9)</li>
                            <li :class="passwordValidation.hasSymbol ? 'text-success' : 'text-danger'">Simbol (!@#$%^&* dll)
                            </li>
                            <li :class="passwordValidation.minLength ? 'text-success' : 'text-danger'">Minimal 8 karakter
                            </li>
                        </ul>
                    </div>
                </template>

                <!-- Pesan error backend -->
                <div class="text-danger mt-1" x-text="errors.password"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Province</label>
                <select id="province_id" name="province_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.province_id"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">City</label>
                <select id="city_id" name="city_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.city_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Address</label>
                <textarea class="form-control" x-model="form.address" rows="3"></textarea>
                <div class="text-danger" x-text="errors.address"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Photo</label>

                <input class="form-control" type="file" x-ref="photoInput" accept="image/*"
                    @change="handlePhotoChange">

                <div class="text-danger" x-text="errors.photo"></div>

                <!-- Preview -->
                <template x-if="previewPhoto">
                    <div class="mt-2 position-relative d-inline-block">
                        <img :src="previewPhoto" class="rounded border"
                            style="width: 120px; height: 120px; object-fit: cover;">
                        <button type="button"
                            class="btn btn-sm btn-danger rounded-circle d-flex align-items-center justify-content-center position-absolute top-0 end-0"
                            style="width: 28px; height: 28px; transform: translate(40%, -40%);" @click="removePhoto">
                            <i class="bx bx-x"></i>
                        </button>
                    </div>
                </template>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.status"
                        :checked="form.status == 1" @change="form.status = $event.target.checked ? 1 : 0">
                    <label class="form-check-label fw-bold" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>
        </x-modal>

        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody id="detail-user-body">
                        <tr>
                            <th>Photo</th>
                            <th id="detail-photo"></th>
                        </tr>
                        <tr>
                            <th>Name</th>
                            <td id="detail-name"></td>
                        </tr>
                        <tr>
                            <th>Username</th>
                            <td id="detail-username"></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td id="detail-email"></td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td id="detail-phone"></td>
                        </tr>
                        <tr>
                            <th>Role</th>
                            <td id="detail-role"></td>
                        </tr>
                        <tr>
                            <th>Province</th>
                            <td id="detail-province"></td>
                        </tr>
                        <tr>
                            <th>City</th>
                            <td id="detail-city"></td>
                        </tr>
                        <tr>
                            <th>Birth Date</th>
                            <td id="detail-birth"></td>
                        </tr>
                        <tr>
                            <th>Gender</th>
                            <td id="detail-gender"></td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td id="detail-address"></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td id="detail-status"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

    </div>
@endsection

@include('pages.home.user.js')
