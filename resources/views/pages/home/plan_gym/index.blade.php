@extends('layouts.home.index', ['title' => 'Gym Data Package', 'submenu' => 'package', 'page' => 'plan_gym'])
@include('pages.home.plan_gym.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="gymDataPackage" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Plan</th>
                    <th>Type</th>
                    <th>Gym</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-6">
                <label class="form-label fw-bold">Plan</label>
                <select id="plan_id" name="plan_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.plan_id"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Gym</label>
                <select id="gym_id" name="gym_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.gym_id"></div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.pg_is_active"
                        :checked="form.pg_is_active == 1" @change="form.pg_is_active = $event.target.checked ? 1 : 0">
                    <label class="form-check-label fw-bold" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>

        </x-modal>

        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody id="detail-user-body">
                        <tr>
                            <th>Name</th>
                            <th id="detail-name"></th>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <td id="detail-type"></td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <td id="detail-description"></td>
                        </tr>
                        <tr>
                            <th>Credit Amount</th>
                            <td id="detail-credit-amount"></td>
                        </tr>
                        <tr>
                            <th>Duration Month</th>
                            <td id="detail-duration-month"></td>
                        </tr>
                        <tr>
                            <th>Valid Day</th>
                            <td id="detail-valid-day"></td>
                        </tr>
                        <tr>
                            <th>Price</th>
                            <td id="detail-price"></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td id="detail-status"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

    </div>
@endsection

@include('pages.home.plan_gym.js')
