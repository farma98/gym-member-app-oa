<div class="modal fade" id="{{ $modalId ?? 'modal' }}" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-scrollable modal-lg modal-dialog-centered">
        <div class="modal-content p-3 p-md-5" style="max-height: 90vh; overflow: hidden;">
            <div class="modal-body" style="overflow-y: auto; max-height: 75vh;">
                <div class="text-center mb-4 mt-2">
                    <h3 class="address-title mb-2" x-text="modalTitle"></h3>
                </div>

                <form @submit.prevent="submitForm" class="row g-3">
                    @csrf
                    <input type="hidden" x-model="form.id">

                    {{ $slot }}

                    <div class="col-12 text-center">
                        <button type="button" class="btn btn-secondary" @click="closeModal()">Close</button>
                        <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
                            <span x-show="isSubmitting" class="spinner-border spinner-border-sm"></span>
                            <span x-show="!isSubmitting">Save</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
