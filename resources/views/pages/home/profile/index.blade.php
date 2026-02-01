@extends('layouts.home.index', ['title' => 'Menu Profile', 'submenu' => 'profile', 'page' => 'profile'])
@include('pages.home.profile.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="profileData" x-init="init()">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="card mb-4">
                    <div class="user-profile-header-banner">
                        <img src="{{ asset('assets/img/pages/profile-banner.png') }}" alt="Banner image" class="rounded-top" />
                    </div>
                    <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-4">
                        <div class="flex-shrink-0 mx-sm-0 mx-auto" style="margin-top: -100px;">
                            <img src="{{ $data['data']->photo ? asset('storage/' . $data['data']->photo) : asset('assets/img/default-user.png') }}"
                                alt="user image" class="d-block h-auto ms-0 ms-sm-4 rounded-3 user-profile-img" />
                        </div>
                        <div class="flex-grow-1 mt-3 mt-sm-5">
                            <div
                                class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-4 flex-md-row flex-column gap-4">
                                <div class="user-profile-info">
                                    <h4>{{ $data['data']->name }}</h4>
                                    <ul
                                        class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-2">
                                        <li class="list-inline-item fw-semibold"><i class="bx bx-map"></i>
                                            {{ $data['data']->address }}</li>
                                        <li class="list-inline-item fw-semibold">
                                            <i class="bx bx-calendar-alt"></i>
                                            {{ \Carbon\Carbon::parse($user->created_at)->format('d F Y') }}
                                        </li>
                                    </ul>
                                </div>
                                <span class="badge bg-label-success">
                                    {{ $data['data']->status == 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!--/ Header -->

        <!-- User Profile Content -->
        <div class="row">
            <div class="col-xl-4 col-lg-5 col-md-5">
                <!-- About User -->
                <div class="card mb-4">
                    <div class="card-body">
                        <small class="text-muted text-uppercase">About</small>
                        <ul class="list-unstyled mb-4 mt-3">
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-user"></i><span class="fw-semibold mx-2">Full Name:</span>
                                <span>{{ $data['data']->name }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-check"></i><span class="fw-semibold mx-2">Status:</span> <span>
                                    {{ $data['data']->status == 1 ? 'Active' : 'Inactive' }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-star"></i><span class="fw-semibold mx-2">Role:</span>
                                <span>{{ $data['data']->role->r_name }}</span>
                            </li>
                        </ul>
                        <small class="text-muted text-uppercase">Contacts</small>
                        <ul class="list-unstyled mb-4 mt-3">
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-phone"></i><span class="fw-semibold mx-2">Contact:</span>
                                <span>{{ $data['data']->phone }}</span>
                            </li>
                            <li class="d-flex align-items-center mb-3">
                                <i class="bx bx-envelope"></i><span class="fw-semibold mx-2">Email:</span>
                                <span>{{ $data['data']->email }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <!--/ About User -->
            </div>
            <div class="col-xl-8 col-lg-7 col-md-7">
                <x-datatable :title="$data['title']" table-id="datatable">
                    <x-slot name="thead">
                        <tr>
                            <th>No</th>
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
            </div>
        </div>
        <!--/ User Profile Content -->
    </div>
@endsection

@include('pages.home.profile.js')
