@extends('layouts.home.index', ['title' => 'Menu Data System', 'submenu' => 'setting', 'page' => 'system'])
@include('pages.home.setting.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="menuDataSetting" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <div class="card">
            <div class="card-body">
                <form @submit.prevent="submitForm">
                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Name</label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_name">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Phone</label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_phone">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Email</label>
                        <div class="col-md-10">
                            <input class="form-control" type="email" x-model="form.st_email">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Address</label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_address">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Website</label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_website">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-md-2 col-form-label">Description</label>
                        <div class="col-md-10">
                            <input class="form-control" type="text" x-model="form.st_description">
                        </div>
                    </div>

                    <div class="mb-3 row text-end">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary" x-bind:disabled="loading">
                                <span x-show="!loading" x-cloak>Submit</span>
                                <span x-show="loading" x-cloak>
                                    <span class="spinner-border spinner-border-sm"></span> Loading...
                                </span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Alert sukses -->
                <div x-show="successMessage" x-transition class="alert alert-success mt-3" x-cloak>
                    <span x-text="successMessage"></span>
                </div>

                <!-- Alert error -->
                <div x-show="errorMessage" x-transition class="alert alert-danger mt-3" x-cloak>
                    <span x-text="errorMessage"></span>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('pages.home.setting.js')
