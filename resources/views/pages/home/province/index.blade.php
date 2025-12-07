@extends('layouts.home.index', ['title' => 'Province Data Location', 'submenu' => 'location', 'page' => 'province'])
@include('pages.home.province.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="provinceDataLocation" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="Province" x-model="form.p_name">
                <div class="text-danger" x-text="errors.p_name"></div>
            </div>
        </x-modal>

    </div>
@endsection

@include('pages.home.province.js')
