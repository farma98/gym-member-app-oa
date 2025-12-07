@extends('layouts.home.index', ['title' => 'Profit Data Package', 'submenu' => 'package', 'page' => 'profit_gym'])
@include('pages.home.profit_gym.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="profitDataPackage" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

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
                    <th>Daily Limit</th>
                    <th>Weekly Limit</th>
                    <th>Credit</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-6">
                <label class="form-label fw-bold">App Percentage (%)</label>
                <input type="number" class="form-control" x-model="form.ps_app_percentage">
                <div class="text-danger" x-text="errors.ps_app_percentage"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">App Flat Fee</label>
                <input type="number" class="form-control" x-model="form.ps_app_flat_fee">
                <div class="text-danger" x-text="errors.ps_app_flat_fee"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Gym Percentage(%)</label>
                <input type="number" class="form-control" x-model="form.ps_gym_percentage">
                <div class="text-danger" x-text="errors.ps_gym_percentage"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Gym Flat Fee</label>
                <input type="number" class="form-control" x-model="form.ps_gym_flat_fee">
                <div class="text-danger" x-text="errors.ps_gym_flat_fee"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Daily Limit</label>
                <input type="number" class="form-control" x-model="form.ps_daily_limit">
                <div class="text-danger" x-text="errors.ps_daily_limit"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Weekly Limit</label>
                <input type="number" class="form-control" x-model="form.ps_weekly_limit">
                <div class="text-danger" x-text="errors.ps_weekly_limit"></div>
            </div>

            <div class="col-12" x-show="showCreditLimit">
                <label class="form-label fw-bold">Credit</label>
                <input type="number" class="form-control" x-model="form.ps_credit_limit">
                <div class="text-danger" x-text="errors.ps_credit_limit"></div>
            </div>

        </x-modal>

    </div>
@endsection

@include('pages.home.profit_gym.js')
