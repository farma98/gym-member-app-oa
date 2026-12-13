@extends('layouts.home.index', ['title' => 'Notification Data', 'submenu' => 'notification', 'page' => 'notification'])
@include('pages.home.notification.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="notificationData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" />

        <div class="mb-3 d-flex justify-content-end">
            <button type="button" class="btn btn-primary" @click="openAddModal()" :disabled="isLoadingModal">
                <i class="bx bx-bell-plus me-1"></i> Send Notification
            </button>
        </div>

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Recipient</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        {{-- Modal Send Notification --}}
        <x-modal>
            <div class="col-md-6">
                <label class="form-label fw-bold">Target Mode</label>
                <select class="form-select" x-model="form.target_mode">
                    <option value="single">Single User</option>
                    <option value="broadcast">Broadcast All Active Customers</option>
                </select>
                <div class="text-danger" x-text="errors.target_mode"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-bold">Type</label>
                <select class="form-select" x-model="form.nt_type">
                    <option value="system">System</option>
                    <option value="payment">Payment</option>
                    <option value="membership">Membership</option>
                    <option value="attendance">Attendance</option>
                </select>
                <div class="text-danger" x-text="errors.nt_type"></div>
            </div>

            <div class="col-12" x-show="form.target_mode === 'single'">
                <label class="form-label fw-bold">Recipient User</label>
                <select id="user_id" class="form-select"></select>
                <div class="text-danger" x-text="errors.user_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Title</label>
                <input type="text" class="form-control" x-model="form.nt_title" placeholder="Notification title...">
                <div class="text-danger" x-text="errors.nt_title"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Message</label>
                <textarea class="form-control" rows="4" x-model="form.nt_message" placeholder="Write message..."></textarea>
                <div class="text-danger" x-text="errors.nt_message"></div>
            </div>
        </x-modal>

        {{-- Modal Detail --}}
        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody>
                        <tr>
                            <th>Recipient</th>
                            <td id="detail-recipient"></td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <td id="detail-type"></td>
                        </tr>
                        <tr>
                            <th>Title</th>
                            <td id="detail-title"></td>
                        </tr>
                        <tr>
                            <th>Message</th>
                            <td id="detail-message"></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td id="detail-status"></td>
                        </tr>
                        <tr>
                            <th>Sender</th>
                            <td id="detail-sender"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>
    </div>
@endsection

@include('pages.home.notification.js')
