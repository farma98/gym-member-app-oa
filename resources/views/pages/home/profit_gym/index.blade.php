@extends('layouts.home.index', ['title' => 'Profit Data Package', 'submenu' => 'package', 'page' => 'profit_gym'])
@include('pages.home.profit_gym.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="profitDataPackage" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Plan</th>
                    <th>Gym</th>
                    <th>App Fee(Rp)</th>
                    <th>App (%)</th>
                    <th>Gym Fee(Rp)</th>
                    <th>Gym (%)</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-6">
                <label class="form-label">App Percentage (%)</label>
                <input type="number" class="form-control" x-model="form.ps_app_percentage">
                <div class="text-danger" x-text="errors.ps_app_percentage"></div>
            </div>

            <div class="col-6">
                <label class="form-label">App Flat Fee</label>
                <input type="number" class="form-control" x-model="form.ps_app_flat_fee">
                <div class="text-danger" x-text="errors.ps_app_flat_fee"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Gym Percentage($)</label>
                <input type="number" class="form-control" x-model="form.ps_gym_percentage">
                <div class="text-danger" x-text="errors.ps_gym_percentage"></div>
            </div>

            <div class="col-6">
                <label class="form-label">Gym Flat Fee</label>
                <input type="number" class="form-control" x-model="form.ps_gym_flat_fee">
                <div class="text-danger" x-text="errors.ps_gym_flat_fee"></div>
            </div>

        </x-modal>

    </div>
@endsection

@include('pages.home.profit_gym.js')
