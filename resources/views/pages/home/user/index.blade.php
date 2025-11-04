@extends('layouts.home.index', ['title' => 'User Data Management', 'submenu' => 'management', 'page' => 'user'])
@include('pages.home.user.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="userDataManagement" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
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
        <x-modal>
            <div class="col-6">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" placeholder="Applicator" x-model="form.name">
                <div class="text-danger" x-text="errors.name"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" placeholder="App" x-model="form.username">
                <div class="text-danger" x-text="errors.username"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" placeholder="app@gmail.com" x-model="form.email">
                <div class="text-danger" x-text="errors.email"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Phone</label>
                <input type="text" class="form-control" placeholder="085731147130" x-model="form.phone">
                <div class="text-danger" x-text="errors.phone"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Birth Date</label>
                <input type="date" class="form-control" x-model="form.birth_date">
                <div class="text-danger" x-text="errors.birth_date"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Gender</label>
                <select class="form-select" x-model="form.gender">
                    <option selected="">Choose</option>
                    <option value="male">MALE</option>
                    <option value="female">FEMALE</option>
                </select>
                <div class="text-danger" x-text="errors.gender"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Role</label>

                <!-- Alpine select component -->
                <div x-data="selectRoleCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search Role" x-model="searchRole"
                        @focus="openRole = true; fetchCodesDebouncedRole()" @input="onInputRole"
                        @keydown.escape="openRole = false" autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValueRole" name="role_id">

                    <div x-show="openRole" x-transition
                        class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoadingRole">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoadingRole && codesRole.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codesRole" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCodeRole(item)" tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.role_id"></div>
            </div>

            <div class="col-6">
                <div class="form-password-toggle">
                    <label class="form-label" for="basic-default-password32">Password</label>
                    <div class="input-group input-group-merge">
                        <input type="password" class="form-control" x-model="form.password" placeholder="············"
                            aria-describedby="basic-default-password">
                        <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.password"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Province</label>

                <!-- Alpine select component -->
                <div x-data="selectProvinceCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search Province" x-model="searchProvince"
                        @focus="openProvince = true; fetchCodesDebouncedProvince()" @input="onInputProvince"
                        @keydown.escape="openProvince = false" autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValueProvince" name="province_id">

                    <div x-show="openProvince" x-transition
                        class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoadingProvince">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoadingProvince && codesProvince.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codesProvince" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCodeProvince(item)"
                                tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.province_id"></div>
            </div>

            <div class="col-6">
                <label class="form-label">City</label>

                <!-- Alpine select component -->
                <div x-data="selectCityCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search City" x-model="searchCity"
                        @focus="openCity = true; fetchCodesDebouncedCity()" @input="onInputCity"
                        @keydown.escape="openCity = false" autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValueCity" name="city_id">

                    <div x-show="openCity" x-transition
                        class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoadingCity">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoadingCity && codesCity.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codesCity" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCodeCity(item)" tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.city_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea class="form-control" x-model="form.address" rows="3"></textarea>
                <div class="text-danger" x-text="errors.address"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Photo</label>
                <input class="form-control" type="file" x-model="form.photo">
                <div class="text-danger" x-text="errors.photo"></div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.status"
                        :checked="form.status == 1" @change="form.status = $event.target.checked ? 1 : 0">
                    <label class="form-check-label" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>
        </x-modal>

    </div>
@endsection

@include('pages.home.user.js')
