@extends('layouts.home.index', ['title' => 'Membership Data', 'submenu' => 'membership', 'page' => 'membership'])
@include('pages.home.membership.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="membershipData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Plan</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Credit</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label fw-bold">User</label>
                <select id="user_id" name="user_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.user_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Plan</label>
                <select id="plan_id" name="plan_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.plan_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Payment Method</label>
                <select id="payment_method_id" name="payment_method_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.payment_method_id"></div>
            </div>
        </x-modal>

        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody id="detail-user-body">
                        <tr>
                            <th>Photo</th>
                            <th id="detail-photo"></th>
                        </tr>
                        <tr>
                            <th>Name</th>
                            <td id="detail-name"></td>
                        </tr>
                        <tr>
                            <th>Username</th>
                            <td id="detail-username"></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td id="detail-email"></td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td id="detail-phone"></td>
                        </tr>
                        <tr>
                            <th>Gender</th>
                            <td id="detail-gender"></td>
                        </tr>
                        <tr>
                            <th>Birth Date</th>
                            <td id="detail-birth"></td>
                        </tr>
                        <tr>
                            <th>Province</th>
                            <td id="detail-province"></td>
                        </tr>
                        <tr>
                            <th>City</th>
                            <td id="detail-city"></td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td id="detail-address"></td>
                        </tr>
                        <tr>
                            <th>Plan</th>
                            <th id="detail-plan"></th>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <td id="detail-plan-type"></td>
                        </tr>
                        <tr>
                            <th>Credit Amount</th>
                            <td id="detail-plan-credit"></td>
                        </tr>
                        <tr>
                            <th>Duration Month</th>
                            <td id="detail-plan-duration"></td>
                        </tr>
                        <tr>
                            <th>Valid Day</th>
                            <td id="detail-plan-valid"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

    </div>
@endsection

@include('pages.home.membership.js')
