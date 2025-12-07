@extends('layouts.home.index', ['title' => 'Membership Payment Data', 'submenu' => 'membership', 'page' => 'membership_payment'])
@include('pages.home.membership_payment.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="membershipPaymentData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Qrcode</th>
                    <th>Name</th>
                    <th>Plan</th>
                    <th>Payment Method</th>
                    <th>Payment Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label fw-bold">Payment Date</label>
                <input type="date" class="form-control" x-model="form.mp_payment_date">
                <div class="text-danger" x-text="errors.mp_payment_date"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Note</label>
                <textarea class="form-control" x-model="form.mp_note" rows="3"></textarea>
                <div class="text-danger" x-text="errors.mp_note"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Photo</label>

                <input class="form-control" type="file" x-ref="photoInput" accept="image/*" @change="handlePhotoChange">

                <div class="text-danger" x-text="errors.photo"></div>

                <!-- Preview -->
                <template x-if="previewPhoto">
                    <div class="mt-2 position-relative d-inline-block">
                        <img :src="previewPhoto" class="rounded border"
                            style="width: 120px; height: 120px; object-fit: cover;">
                        <button type="button"
                            class="btn btn-sm btn-danger rounded-circle d-flex align-items-center justify-content-center position-absolute top-0 end-0"
                            style="width: 28px; height: 28px; transform: translate(40%, -40%);" @click="removePhoto">
                            <i class="bx bx-x"></i>
                        </button>
                    </div>
                </template>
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
                            <th>Plan</th>
                            <td id="detail-plan"></td>
                        </tr>
                        <tr>
                            <th>Payment Method</th>
                            <td id="detail-payment-method"></td>
                        </tr>
                        <tr>
                            <th>Payment Date</th>
                            <td id="detail-payment-date"></td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td id="detail-payment-total"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

        <x-status modalId="modalStatus">
            <div class="col-12">
                <label class="form-label fw-bold">Status</label>
                <select class="form-select" x-model="formStatus.mp_status">
                    <option value="">Choose</option>
                    <option value="completed">COMPLETE</option>
                    <option value="failed">FAILED</option>
                    <option value="pending">PENDING</option>
                </select>
                <div class="text-danger" x-text="errorsStatus.mp_status"></div>
            </div>
        </x-status>
    </div>
@endsection

@include('pages.home.membership_payment.js')
