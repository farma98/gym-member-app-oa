@extends('layouts.home.index', ['title' => 'Gym Review Data', 'submenu' => 'gym_review', 'page' => 'gym_review'])
@include('pages.home.gym_review.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="gymReviewData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Gym</th>
                    <th>Plan</th>
                    <th>Rating</th>
                    <th>Review Date</th>
                    <th>Status</th>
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
                <label class="form-label fw-bold">Review</label>
                <textarea class="form-control" x-model="form.gr_review" rows="3"></textarea>
                <div class="text-danger" x-text="errors.gr_review"></div>
            </div>

            <div class="col-12" x-data="{ hoverRating: 0 }">
                <label class="form-label fw-bold">Rating</label>

                <div class="d-flex align-items-center gap-1" style="font-size: 2.25rem;">
                    <template x-for="star in 5" :key="star">
                        <span class="cursor-pointer" @mouseover="hoverRating = star" @mouseleave="hoverRating = 0"
                            @click="form.gr_rating = star"
                            :style="{
                                color: (hoverRating >= star || form.gr_rating >= star) ? '#f59e0b' : '#cbd5e1',
                                cursor: 'pointer',
                                lineHeight: '1'
                            }">
                            <i class="bx" :class="(hoverRating >= star || form.gr_rating >= star) ? 'bxs-star' : 'bx-star'"></i>
                        </span>
                    </template>
                </div>

                <div class="small mt-1 text-muted">Rating: <span x-text="form.gr_rating"></span>/5</div>
                <div class="text-danger" x-text="errors.gr_rating"></div>
            </div>

            <div class="col-12">
                <label class="form-label fw-bold">Review Photos</label>
                <input type="file" multiple x-ref="reviewPhotos" @change="handleSlideFilesChange"
                    class="form-control mb-3">

                <!-- Preview Gambar -->
                <template x-if="previewSlides.length > 0">
                    <div class="row g-3">
                        <template x-for="(src, index) in previewSlides" :key="index">
                            <div class="col-6 col-md-3">
                                <div class="position-relative d-inline-block">
                                    <img :src="src" class="rounded border"
                                        style="width: 120px; height: 120px; object-fit: cover;">

                                    <button type="button"
                                        class="btn btn-sm btn-danger rounded-circle d-flex align-items-center justify-content-center position-absolute"
                                        style="top:-10px; right: -10px; width: 24px; height: 24px;"
                                        @click="removeSlidePhoto(index)">
                                        <i class="bx bx-x"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked"
                        x-model="form.gr_is_approved" :checked="form.gr_is_approved == 1"
                        @change="form.gr_is_approved = $event.target.checked ? 1 : 0">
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
                            <th>Address</th>
                            <td id="detail-address"></td>
                        </tr>
                        <tr>
                            <th>Photo</th>
                            <th id="detail-slide-photo"></th>
                        </tr>
                        <tr>
                            <th>Review</th>
                            <td id="detail-review"></td>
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

@include('pages.home.gym_review.js')
