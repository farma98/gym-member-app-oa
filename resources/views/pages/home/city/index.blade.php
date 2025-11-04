@extends('layouts.home.index', ['title' => 'City Data Location', 'submenu' => 'location', 'page' => 'city'])
@include('pages.home.city.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="cityDataLocation" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Provinsi</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" placeholder="City" x-model="form.c_name">
                <div class="text-danger" x-text="errors.c_name"></div>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">Province</label>

                <!-- Alpine select component -->
                <div x-data="selectProvinceCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search province" x-model="search"
                        @focus="open = true; fetchCodesDebounced()" @input="onInput" @keydown.escape="open = false"
                        autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValue" name="province_id">

                    <div x-show="open" x-transition class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoading">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoading && codes.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codes" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCode(item)" tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger mt-1" x-text="errors.province_id"></div>
            </div>

        </x-modal>

    </div>
@endsection

@include('pages.home.city.js')
