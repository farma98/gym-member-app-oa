@extends('layouts.home.index', ['title' => 'Role Data Management', 'submenu' => 'management', 'page' => 'role'])
@include('pages.home.role.edit.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="roleDataManagementUpdate" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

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
                    <th>Action</th>
                </tr>
            </x-slot>
        </x-datatable>
    </div>
@endsection

@include('pages.home.role.edit.js')
