@extends('layouts.home.index', ['title' => 'Dashboard', 'submenu' => 'dashboard', 'page' => 'dashboard'])
@include('pages.home.dashboard.css')
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row">
            <!-- Gamification Card -->
            <div class="col-lg-4 col-md-6 col-12 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title mb-2">Welcome, {{ Session::get('user')->name }}!</h3>
                        <span class="d-block mb-4 text-nowrap">Most choose plan of the year</span>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-end">
                            <div class="col-6">
                                <h1 class="display-6 text-primary mb-2 pt-4 pb-1 fs-3">
                                    {{ $data['mostChoosePlan']->pl_name }}
                                    ({{ $data['mostChoosePlan']->pl_type }})
                                </h1>
                                <small class="d-block mb-3">Total Subscribe
                                    <br />{{ $data['mostChoosePlan']->total }}</small>
                            </div>
                            <div class="col-6">
                                <img src="../../assets/img/illustrations/prize-light.png" width="140" height="150"
                                    class="rounded-start" alt="View Sales"
                                    data-app-light-img="illustrations/prize-light.png"
                                    data-app-dark-img="illustrations/prize-dark.png" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--/ Gamification Card -->

            <!-- Multi Radial Chart -->
            <div class="col-lg-4 col-md-6 col-12 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Total By Plan 2025</h5>
                    </div>
                    <div class="card-body">
                        <div x-data="countByPlanChart()" x-init.once="init()" class="w-full">
                            <div x-ref="chartByPlan"></div>
                        </div>
                    </div>
                </div>
            </div>
            <!--/ Multi Radial Chart -->

            <!-- Statistics cards & Revenue Growth Chart -->
            <div class="col-lg-4 col-12">
                <div class="row">
                    <!-- Statistics Cards -->
                    <div class="col-6 col-md-3 col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <div class="avatar mx-auto mb-2">
                                    <span class="avatar-initial rounded-circle bg-label-success"><i
                                            class="bx bx-check fs-4"></i></span>
                                </div>
                                <span class="d-block text-nowrap">Subscribe</span>
                                <h2 class="mb-0"> {{ $data['countSubscribe'] }}</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3 col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <div class="avatar mx-auto mb-2">
                                    <span class="avatar-initial rounded-circle bg-label-danger"><i
                                            class="bx bx-x fs-4"></i></span>
                                </div>
                                <span class="d-block text-nowrap">Unsubscribe</span>
                                <h2 class="mb-0"> {{ $data['countUnsubscribe'] }}</h2>
                            </div>
                        </div>
                    </div>
                    <!--/ Statistics Cards -->
                    <!-- Statistics Cards -->
                    <div class="col-6 col-md-3 col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <div class="avatar mx-auto mb-2">
                                    <span class="avatar-initial rounded-circle bg-label-dark"><i
                                            class="bx bx-buildings fs-4"></i></span>
                                </div>
                                <span class="d-block text-nowrap">Gym Total</span>
                                <h2 class="mb-0"> {{ $data['countGym'] }}</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3 col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <div class="avatar mx-auto mb-2">
                                    <span class="avatar-initial rounded-circle bg-label-warning"><i
                                            class="bx bx-user fs-4"></i></span>
                                </div>
                                <span class="d-block text-nowrap">Customer Total</span>
                                <h2 class="mb-0"> {{ $data['countCustomer'] }}</h2>
                            </div>
                        </div>
                    </div>
                    <!--/ Statistics Cards -->
                </div>
            </div>
            <!--/ Statistics cards & Revenue Growth Chart -->

            <!-- Weekly Order Summary -->
            <div class="col-xl-8 col-12 mb-4">
                <div class="card">
                    <div class="row row-bordered m-0">
                        <!-- Order Summary -->
                        <div class="col-md-12 col-12 px-0">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Subscribe Order Summary</h5>
                            </div>
                            <div class="card-body p-0">
                                <div x-data="countByOrderChart()" x-init.once="init()" class="w-full">
                                    <div x-ref="chartByOrder"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--/ Weekly Order Summary -->

            <!-- Latest Update -->
            <div class="col-md-6 col-lg-6 col-xl-4 col-xl-4 mb-4">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between mb-3">
                        <h5 class="card-title mb-0">Latest Payment</h5>
                        <a href="{{ route('membership_payment') }}" class="btn btn-sm btn-primary" type="button">View
                            All</a>
                    </div>
                    <div class="card-body">
                        <div x-data="paymentList()" x-init="init()" class="w-full">
                            <ul class="list-unstyled">
                                <template x-for="(item, index) in items" :key="index">
                                    <li class="d-flex p-1">
                                        <div class="avatar avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-initial rounded-circle"
                                                :class="{
                                                    'bg-label-success': item.mp_status === 'completed',
                                                    'bg-label-warning': item.mp_status === 'pending',
                                                    'bg-label-danger': item.mp_status === 'failed'
                                                }">
                                                <i class="bx bx-dollar"></i>
                                            </span>
                                        </div>
                                        <div
                                            class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
                                            <div class="me-2">
                                                <p class="mb-0 lh-1"><span x-text="item.name"></span></p>
                                                <small class="text-muted"><span x-text="item.mp_status"></span></small>
                                            </div>
                                            <div class="item-progress"><span x-text="formatRupiah(item.mp_amount)"></span>
                                            </div>
                                        </div>
                                    </li>
                                </template>

                                <!-- Optional: loading / empty state -->
                                <template x-if="items.length === 0">
                                    <li class="text-muted">Tidak ada data pembayaran</li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!--/ Latest Update -->

            <!-- All Users -->
            <div class="col-md-6 col-lg-6 col-xl-4 mb-4 mb-xl-0">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-2">Customer By Demography</h5>
                    </div>
                    <div class="card-body">
                        <div x-data="demographyList()" x-init="init()" class="w-full">
                            <ul class="list-unstyled">
                                <template x-for="(item, index) in items" :key="index">
                                    <li class="d-flex p-1">
                                        <div class="avatar avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-initial rounded-circle bg-labal-primary">
                                                <span x-text="index + 1"></span>
                                            </span>
                                        </div>
                                        <div
                                            class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
                                            <div class="me-2">
                                                <p class="mb-0 lh-1"><span x-text="item.p_name"></span></p>
                                            </div>
                                            <div class="item-progress"><span x-text="item.total"></span>
                                            </div>
                                        </div>
                                    </li>
                                </template>

                                <!-- Optional: loading / empty state -->
                                <template x-if="items.length === 0">
                                    <li class="text-muted">Tidak ada data pembayaran</li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!--/ All Users -->

            <!-- Marketing Campaigns -->
            <div class="col-xl-8" x-data="attandenceData()" x-init="init()">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">History Attendance</h5>
                        <a href="{{ route('attandence') }}" class="btn btn-sm btn-primary">
                            View All
                        </a>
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
                            </tr>
                        </x-slot>
                    </x-datatable>
                </div>
            </div>

            <!--/ Marketing Campaigns -->
        </div>
    </div>
@endsection
@include('pages.home.dashboard.js')
