<div class="modal fade" id="{{ $modalId ?? 'modalStatus' }}" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-scrollable modal-lg modal-dialog-centered">
        <div class="modal-content p-3 p-md-5" style="max-height: 90vh; overflow: hidden;">
            <div class="modal-body" style="overflow-y: auto; max-height: 75vh;">
                <div class="text-center mb-4 mt-2">
                    <h3 class="address-title mb-2" x-text="modalTitleStatus"></h3>
                </div>

                <form @submit.prevent="submitFormStatus" class="row g-3">
                    @csrf
                    <input type="hidden" x-model="formStatus.id">

                    {{ $slot }}

                    <div class="col-12 text-center">
                        <button type="button" class="btn btn-secondary" @click="closeModalStatus()">Close</button>
                        <button type="submit" class="btn btn-primary" :disabled="isSubmittingStatus">
                            <span x-show="isSubmittingStatus" class="spinner-border spinner-border-sm"></span>
                            <span x-show="!isSubmittingStatus">Save</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
