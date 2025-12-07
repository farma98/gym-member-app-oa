@extends('layouts.home.index', ['title' => 'Menu Data Setting', 'submenu' => 'setting', 'page' => 'menu'])
@include('pages.home.menu.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="menuDataSetting" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Menu</th>
                    <th>Read</th>
                    <th>Create</th>
                    <th>Update</th>
                    <th>Delete</th>
                    <th>Approve</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label fw-bold">Access Name</label>
                <input type="text" class="form-control" placeholder="Dashboard" x-model="form.a_name">
                <div class="text-danger" x-text="errors.a_name"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Access Link</label>
                <input type="text" class="form-control" placeholder="dashboard" x-model="form.a_link">
                <div class="form-text">Only letters and the "_" sign are allowed!</div>
                <div class="text-danger" x-text="errors.a_link"></div>
            </div>

            <template x-for="(label, field) in switches" :key="field">
                <div class="col-6">
                    <label class="switch py-1">
                        <input type="checkbox" class="switch-input" x-model="form[field]">
                        <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                        </span>
                        <span class="switch-label" x-text="label"></span>
                    </label>
                </div>
            </template>
        </x-modal>

    </div>
@endsection

@include('pages.home.menu.js')
