@extends('layouts.home.index', ['title' => 'Plan Data Package', 'submenu' => 'package', 'page' => 'plan'])
@include('pages.home.plan.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="planDataPackage" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Credit Amount</th>
                    <th>Duration Month</th>
                    <th>Valid Day</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-6">
                <label class="form-label fw-bold">Name</label>
                <input type="text" class="form-control" placeholder="Lite" x-model="form.pl_name">
                <div class="text-danger" x-text="errors.pl_name"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Type</label>
                <select class="form-select" x-model="form.pl_type"
                    @change="
            if (form.pl_type === 'credit') {
                form.pl_duration_month = '';
            } else if (form.pl_type === 'duration') {
                form.pl_credit_amount = '';
                form.pl_valid_day = '';
            }
        ">
                    <option value="" disabled selected>Pilih Type</option>
                    <option value="credit">CREDIT</option>
                    <option value="duration">DURATION</option>
                </select>
                <div class="text-danger" x-text="errors.pl_type"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Description</label>
                <textarea class="form-control" x-model="form.pl_description" rows="3"></textarea>
                <div class="text-danger" x-text="errors.pl_description"></div>
            </div>

            <!-- Credit Amount (muncul hanya kalau type == 'credit') -->
            <div class="col-6" x-show="form.pl_type === 'credit'" x-transition>
                <label class="form-label fw-bold">Credit Amount</label>
                <input type="number" class="form-control" x-model="form.pl_credit_amount">
                <div class="text-danger" x-text="errors.pl_credit_amount"></div>
            </div>

            <!-- Duration (muncul hanya kalau type == 'duration') -->
            <div class="col-6" x-show="form.pl_type === 'duration'" x-transition>
                <label class="form-label fw-bold">Duration (month)</label>
                <select class="form-select" x-model="form.pl_duration_month">
                    <option value="" disabled selected>Pilih Durasi</option>
                    <option value="1">1 Month</option>
                    <option value="3">3 Month</option>
                    <option value="6">6 Month</option>
                    <option value="12">12 Month</option>
                </select>
                <div class="text-danger" x-text="errors.pl_duration_month"></div>
            </div>

            <div class="col-6" x-show="form.pl_type === 'credit'" x-transition>
                <label class="form-label fw-bold">Valid Day</label>
                <input type="number" class="form-control" x-model="form.pl_valid_day">
                <div class="text-danger" x-text="errors.pl_valid_day"></div>
            </div>

            <div class="col-6">
                <label class="form-label fw-bold">Price</label>
                <input type="number" class="form-control" x-model="form.pl_price">
                <div class="text-danger" x-text="errors.pl_price"></div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.pl_is_active"
                        :checked="form.pl_is_active == 1" @change="form.pl_is_active = $event.target.checked ? 1 : 0">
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

@include('pages.home.plan.js')
