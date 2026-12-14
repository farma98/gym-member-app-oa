<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    @props([
        'breadcrumb1' => '',
        'breadcrumb2' => '',
        'breadcrumb3' => '',
        'link1' => '#',
        'link2' => '#',
        'link3' => '#',
    ])

    <h4 class="py-2 breadcrumb-wrapper mb-0">
        {{-- Breadcrumb 1 selalu link abu-abu --}}
        <a href="{{ $link1 }}" class="text-muted fw-light">{{ $breadcrumb1 }}</a>

        {{-- Jika breadcrumb2 ada dan breadcrumb3 belum ada (total 2 breadcrumb) --}}
        @if ($breadcrumb2 && !$breadcrumb3)
            /
            <a href="{{ $link2 }}" class="fw-bold text-dark">{{ $breadcrumb2 }}</a>

            {{-- Jika ada breadcrumb3 (total 3 breadcrumb) --}}
        @elseif ($breadcrumb2 && $breadcrumb3)
            /
            <a href="javascript:void(0);" class="text-muted fw-light">{{ $breadcrumb2 }}</a>
            /
            <a href="javascript:void(0);" class="fw-bold text-dark">{{ $breadcrumb3 }}</a>
        @endif
    </h4>

    <template x-if="typeof isUpdateMode !== 'undefined' && !isUpdateMode">
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 mt-2 mt-md-0" type="button" id="btnAdd"
            @click="openAddModal()" :disabled="typeof isLoadingModal !== 'undefined' && isLoadingModal">

            <template x-if="typeof isLoadingModal === 'undefined' || !isLoadingModal">
                <span class="d-flex align-items-center gap-2">
                    <i class="bx bx-plus"></i>
                    <span>Add Data</span>
                </span>
            </template>

            <template x-if="typeof isLoadingModal !== 'undefined' && isLoadingModal">
                <span class="d-flex align-items-center gap-2">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Loading...</span>
                </span>
            </template>
        </button>
    </template>
</div>
