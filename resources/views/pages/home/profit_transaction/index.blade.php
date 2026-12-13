@extends('layouts.home.index', ['title' => 'Profit Transaction Data', 'submenu' => 'package', 'page' => 'profit_transaction'])
@include('pages.home.profit_transaction.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="profitTransactionData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        {{-- Summary KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <span class="d-block text-muted small mb-1">Total Transaksi</span>
                        <h4 class="mb-0 fw-bold">{{ $data['summary']['total_count'] }}</h4>
                        <small class="text-warning">{{ $data['summary']['pending_count'] }} Pending • {{ $data['summary']['completed_count'] }} Selesai</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <span class="d-block text-muted small mb-1">Total Share Aplikasi</span>
                        <h4 class="mb-0 fw-bold text-primary">{{ formatRupiah($data['summary']['total_app_amount']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <span class="d-block text-muted small mb-1">Total Share Gym</span>
                        <h4 class="mb-0 fw-bold text-success">{{ formatRupiah($data['summary']['total_gym_amount']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <span class="d-block text-muted small mb-1">Total Nominal Bagi Hasil</span>
                        <h4 class="mb-0 fw-bold">{{ formatRupiah($data['summary']['total_amount']) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Ref Payment</th>
                    <th>Member</th>
                    <th>Plan</th>
                    <th>Gym</th>
                    <th>App Share</th>
                    <th>Gym Share</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        {{-- Modal Detail --}}
        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody>
                        <tr>
                            <th>Ref Payment</th>
                            <td id="detail-ref"></td>
                        </tr>
                        <tr>
                            <th>Member</th>
                            <td id="detail-member"></td>
                        </tr>
                        <tr>
                            <th>Plan</th>
                            <td id="detail-plan"></td>
                        </tr>
                        <tr>
                            <th>Gym</th>
                            <td id="detail-gym"></td>
                        </tr>
                        <tr>
                            <th>App Share</th>
                            <td id="detail-app-amount"></td>
                        </tr>
                        <tr>
                            <th>Gym Share</th>
                            <td id="detail-gym-amount"></td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td id="detail-total-amount"></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td id="detail-status"></td>
                        </tr>
                        <tr>
                            <th>Remarks</th>
                            <td id="detail-remarks"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

        {{-- Modal Update Status --}}
        <x-status modalId="modalStatus">
            <div class="col-12">
                <label class="form-label fw-bold">Status Settlement</label>
                <select class="form-select" x-model="formStatus.pt_status">
                    <option value="">Choose</option>
                    <option value="pending">PENDING</option>
                    <option value="completed">COMPLETED</option>
                    <option value="failed">FAILED</option>
                </select>
                <div class="text-danger" x-text="errorsStatus.pt_status"></div>
            </div>
            <div class="col-12">
                <label class="form-label fw-bold">Remarks</label>
                <textarea class="form-control" rows="3" x-model="formStatus.pt_remarks"></textarea>
                <div class="text-danger" x-text="errorsStatus.pt_remarks"></div>
            </div>
        </x-status>
    </div>
@endsection

@include('pages.home.profit_transaction.js')
