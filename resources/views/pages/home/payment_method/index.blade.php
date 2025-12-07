@extends('layouts.home.index', ['title' => 'Payment Method Data', 'submenu' => 'payment_method', 'page' => 'payment_method'])
@include('pages.home.payment_method.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="paymentMethodData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-6">
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="BRI" x-model="form.pm_name">
                <div class="text-danger" x-text="errors.pm_name"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Type</label>
                <select class="form-select" x-model="form.pm_type">
                    <option disabled>Choose</option>
                    <option value="manual">MANUAL</option>
                    <option value="otomatis">OTOMATIS</option>
                </select>
                <div class="text-danger" x-text="errors.pm_type"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Description</label>
                <input type="text" class="form-control" placeholder="Payment Method BRI" x-model="form.pm_description">
                <div class="text-danger" x-text="errors.pm_description"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Photo</label>
                <input class="form-control" type="file" x-model="form.pm_photo">
                <div class="text-danger" x-text="errors.pm_photo"></div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.pm_is_active"
                        :checked="form.pm_is_active == 1" @change="form.pm_is_active = $event.target.checked ? 1 : 0">
                    <label class="form-check-label fw-bold" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>
        </x-modal>

    </div>
@endsection

@include('pages.home.payment_method.js')
