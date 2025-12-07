@extends('layouts.home.index', ['title' => 'City Data Location', 'submenu' => 'location', 'page' => 'city'])
@include('pages.home.city.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="cityDataLocation" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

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
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="City" x-model="form.c_name">
                <div class="text-danger" x-text="errors.c_name"></div>
            </div>
            <div class="col-12">
                <label class="form-label fw-bold">Province</label>
                <select id="province_id" name="province_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.province_id"></div>
            </div>

        </x-modal>

    </div>
@endsection

@include('pages.home.city.js')
