<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <h4 class="py-2 breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">{{ $breadcrumb1 }} /</span>
        <span class="text-muted fw-light">{{ $breadcrumb2 }} /</span>
        {{ $breadcrumb3 }}
    </h4>

    <template x-if="!isUpdateMode">
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 mt-2 mt-md-0" type="button" id="btnAdd"
            @click="openAddModal()" :disabled="isLoadingModal">

            <template x-if="!isLoadingModal">
                <span class="d-flex align-items-center gap-2">
                    <i class="ti ti-plus"></i>
                    <span>Add Data</span>
                </span>
            </template>

            <template x-if="isLoadingModal">
                <span class="d-flex align-items-center gap-2">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Loading...</span>
                </span>
            </template>
        </button>
    </template>
</div>
