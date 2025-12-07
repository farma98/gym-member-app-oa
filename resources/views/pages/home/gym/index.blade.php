@extends('layouts.home.index', ['title' => 'Area Data Gym', 'submenu' => 'gym', 'page' => 'area'])
@include('pages.home.gym.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="areaDataGym" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal @show.bs.modal="resetForm()">
            <div class="col-6">
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="Gym" x-model="form.g_name">
                <div class="text-danger" x-text="errors.g_name"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Phone</label>
                <input type="text" class="form-control" placeholder="085731147130" x-model="form.g_phone">
                <div class="text-danger" x-text="errors.g_phone"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Email</label>
                <input type="email" class="form-control" placeholder="app@gmail.com" x-model="form.g_email">
                <div class="text-danger" x-text="errors.g_email"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Website</label>
                <input type="text" class="form-control" placeholder="App" x-model="form.g_website">
                <div class="text-danger" x-text="errors.g_website"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Opening Time</label>
                <input type="time" class="form-control" x-model="form.g_opening_time">
                <div class="text-danger" x-text="errors.g_opening_time"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Closing Time</label>
                <input type="time" class="form-control" x-model="form.g_closing_time">
                <div class="text-danger" x-text="errors.g_closing_time"></div>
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
                <div class="d-flex justify-content-between">
                    <label class="form-label fw-bold">Pin Location</label>
                    <button type ="button" class="btn btn-sm btn-primary mb-2" @click="useCurrentLocation">
                        Use Current Location
                    </button>
                </div>
                <div id="map" style="height: 300px; width: 100%; border-radius: 8px;"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Latitude</label>
                <input type="text" class="form-control" x-model="form.g_latitude" @input="updateMarkerByInput()">
                <div class="text-danger" x-text="errors.g_latitude"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold"><Label></Label>Longitude</label>
                <input type="text" class="form-control" x-model="form.g_longitude" @input="updateMarkerByInput()">
                <div class="text-danger" x-text="errors.g_longitude"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Address</label>
                <textarea class="form-control" x-model="form.g_address" rows="3"></textarea>
                <div class="text-danger" x-text="errors.g_address"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Photo</label>

                <input class="form-control" type="file" x-ref="photoInput" accept="image/*"
                    @change="handlePhotoChange">

                <div class="text-danger" x-text="errors.g_photo"></div>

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
                <label class="form-label fw-bold">Slide Photos</label>
                <input type="file" multiple x-ref="slidePhotos" @change="handleSlideFilesChange"
                    class="form-control mb-3">

                <!-- Preview Gambar -->
                <template x-if="previewSlides.length > 0">
                    <div class="row g-3">
                        <template x-for="(src, index) in previewSlides" :key="index">
                            <div class="col-6 col-md-3">
                                <div class="position-relative d-inline-block">
                                    <img :src="src" class="rounded border"
                                        style="width: 120px; height: 120px; object-fit: cover;">

                                    <button type="button"
                                        class="btn btn-sm btn-danger rounded-circle d-flex align-items-center justify-content-center position-absolute"
                                        style="top:-10px; right: -10px; width: 24px; height: 24px;"
                                        @click="removeSlidePhoto(index)">
                                        <i class="bx bx-x"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked"
                        x-model="form.g_is_active" :checked="form.g_is_active == 1"
                        @change="form.g_is_active = $event.target.checked ? 1 : 0">
                    <label class="form-check-label fw-bold" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>
        </x-modal>

        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody id="detail-user-body">
                        <tr>
                            <th>Main Photo</th>
                            <th id="detail-main-photo"></th>
                        </tr>
                        <tr>
                            <th>Slide Photo</th>
                            <th id="detail-slide-photo"></th>
                        </tr>
                        <tr>
                            <th>Name</th>
                            <td id="detail-name"></td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td id="detail-phone"></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td id="detail-email"></td>
                        </tr>
                        <tr>
                            <th>Website</th>
                            <td id="detail-website"></td>
                        </tr>
                        <tr>
                            <th>Opening Time</th>
                            <td id="detail-opening-time"></td>
                        </tr>
                        <tr>
                            <th>Closing Time</th>
                            <td id="detail-closing-time"></td>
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

@include('pages.home.gym.js')
