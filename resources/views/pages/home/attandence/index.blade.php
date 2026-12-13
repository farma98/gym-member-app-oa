@extends('layouts.home.index', ['title' => 'Attandence Data', 'submenu' => 'attandence', 'page' => 'attandence'])
@include('pages.home.attandence.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="attandenceData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <div class="mb-3 d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-success" @click="openScanModal()">
                <i class="bx bx-qr-scan me-1"></i> Scan QR Check-in
            </button>
        </div>

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Gym</th>
                    <th>Plan</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Credit</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label fw-bold">Membership</label>
                <select id="membership_id" name="membership_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.membership_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Gym</label>
                <select id="gym_id" name="gym_id" class="form-control"></select>
                <div class="text-danger mt-1" x-text="errors.gym_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Check In</label>
                <input type="time" class="form-control" x-model="form.at_check_in">
                <div class="text-danger" x-text="errors.at_check_in"></div>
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

        {{-- Modal Scan QR Check-in --}}
        <div class="modal fade" id="modalScanQr" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-qr-scan me-2 text-success"></i>Scan QR Code Check-in</h5>
                        <button type="button" class="btn-close" @click="closeScanModal()" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="border rounded p-2 bg-light text-center">
                                    <div id="qr-reader" style="width:100%; min-height:220px;"></div>
                                    <div class="mt-2 d-flex justify-content-center gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" @click="startQrCamera()" x-show="!qrCameraActive">
                                            <i class="bx bx-camera me-1"></i> Aktifkan Kamera
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" @click="stopQrCamera()" x-show="qrCameraActive">
                                            <i class="bx bx-stop-circle me-1"></i> Stop Kamera
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Atau Masukkan / Scan USB Token QR</label>
                                <div class="input-group mb-3">
                                    <input type="text" class="form-control" x-model="scanToken"
                                        @keydown.enter.prevent="verifyQrToken()" placeholder="Tempel atau scan token UUID...">
                                    <button class="btn btn-primary" type="button" @click="verifyQrToken()" :disabled="isVerifyingQr">
                                        <span x-show="!isVerifyingQr">Verifikasi</span>
                                        <span x-show="isVerifyingQr" class="spinner-border spinner-border-sm"></span>
                                    </button>
                                </div>

                                <div class="alert alert-danger py-2" x-show="scanError" x-text="scanError"></div>

                                <template x-if="scanResult">
                                    <div class="card border-success">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0 fw-bold" x-text="scanResult.member_name"></h6>
                                                <span class="badge bg-success">ACTIVE</span>
                                            </div>
                                            <small class="d-block text-muted mb-2" x-text="scanResult.plan_name + ' (' + scanResult.plan_type + ') • Berlaku s/d ' + scanResult.valid_until"></small>
                                            <template x-if="scanResult.plan_type === 'credit'">
                                                <small class="d-block fw-semibold mb-2"
                                                    x-text="'Sisa Kredit: ' + scanResult.remaining_credit + ' / ' + scanResult.total_credit + ' Point'"></small>
                                            </template>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Pilih Lokasi Gym</label>
                                                <select class="form-select form-select-sm" x-model="scanGymId">
                                                    <option value="">-- Pilih Gym --</option>
                                                    <template x-for="g in scanResult.gyms" :key="g.id">
                                                        <option :value="g.id"
                                                            x-text="g.g_name + (scanResult.plan_type === 'credit' ? ' (' + (g.ps_credit_limit || 0) + ' credit)' : '')"></option>
                                                    </template>
                                                </select>
                                            </div>

                                            <button type="button" class="btn btn-success btn-sm w-100"
                                                @click="confirmScanCheckIn()" :disabled="isSubmittingScan || !scanGymId">
                                                <i class="bx bx-check-circle me-1"></i>
                                                <span x-show="!isSubmittingScan">Konfirmasi Check-in Sekarang</span>
                                                <span x-show="isSubmittingScan">Memproses...</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@include('pages.home.attandence.js')
