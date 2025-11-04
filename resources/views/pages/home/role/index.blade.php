@extends('layouts.home.index', ['title' => 'Role Data Management', 'submenu' => 'management', 'page' => 'role'])
@include('pages.home.role.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="roleDataManagement" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Level</th>
                    <th>Description</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label">Role Name</label>
                <input type="text" class="form-control" placeholder="Applicator" x-model="form.name">
                <div class="text-danger" x-text="errors.name"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Role Level</label>
                <input type="number" class="form-control" placeholder="1" x-model.number="form.level">
                <div class="text-danger" x-text="errors.level"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Role Description</label>
                <input type="text" class="form-control" placeholder="Description" x-model="form.description">
                <div class="text-danger" x-text="errors.description"></div>
            </div>
        </x-modal>

    </div>
@endsection

@include('pages.home.role.js')
