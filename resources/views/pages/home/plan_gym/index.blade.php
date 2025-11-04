@extends('layouts.home.index', ['title' => 'Gym Data Package', 'submenu' => 'package', 'page' => 'plan_gym'])
@include('pages.home.plan_gym.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="gymDataPackage" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name']" :breadcrumb2="$data['breadcrumb'][1]['name']" :breadcrumb3="$data['breadcrumb'][2]['name']" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Plan</th>
                    <th>Gym</th>
                    <th>Status</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <!-- Modal -->
        <x-modal>
            <div class="col-12">
                <label class="form-label">Plan</label>

                <!-- Alpine select component -->
                <div x-data="selectPlanCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search Plan" x-model="searchPlan"
                        @focus="openPlan = true; fetchCodesDebouncedPlan()" @input="onInputPlan"
                        @keydown.escape="openPlan = false" autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValuePlan" name="plan_id">

                    <div x-show="openPlan" x-transition
                        class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoadingPlan">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoadingPlan && codesPlan.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codesPlan" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCodePlan(item)" tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.plan_id"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Gym</label>

                <!-- Alpine select component -->
                <div x-data="selectGymCode()" class="position-relative">
                    <input type="text" class="form-control" placeholder="Search Gym" x-model="searchGym"
                        @focus="openGym = true; fetchCodesDebouncedGym()" @input="onInputGym"
                        @keydown.escape="openGym = false" autocomplete="off" />

                    <input type="hidden" x-ref="hiddenValueGym" name="gym_id">

                    <div x-show="openGym" x-transition
                        class="position-absolute w-100 bg-white border rounded mt-1 shadow-sm"
                        style="max-height: 220px; overflow-y: auto; z-index: 999">
                        <template x-if="isLoadingGym">
                            <div class="p-2 text-center text-muted small">Loading...</div>
                        </template>

                        <template x-if="!isLoadingGym && codesGym.length === 0">
                            <div class="p-2 text-center text-muted small">No results found.</div>
                        </template>

                        <template x-for="item in codesGym" :key="item.id">
                            <div class="p-2 cursor-pointer hover-bg-light" @click="selectCodeGym(item)" tabindex="0">
                                <span x-text="item.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="text-danger" x-text="errors.gym_id"></div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked" x-model="form.pg_is_active"
                        :checked="form.pg_is_active == 1" @change="form.pg_is_active = $event.target.checked ? 1 : 0">
                    <label class="form-check-label" for="flexSwitchCheckChecked">Status</label>
                </div>
            </div>

        </x-modal>

    </div>
@endsection

@include('pages.home.plan_gym.js')
