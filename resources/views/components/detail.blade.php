<div class="modal fade" id="{{ $modalId ?? 'modalDetail' }}" tabindex="-1" data-bs-backdrop="static"
    data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-scrollable modal-lg modal-dialog-centered">
        <div class="modal-content p-3 p-md-5" style="max-height: 90vh; overflow: hidden;">
            <div class="modal-body" style="overflow-y: auto; max-height: 75vh;">
                <div class="text-center mb-4 mt-2">
                    <h3 class="address-title mb-2" x-text="modalTitleDetail"></h3>
                </div>

                <div class="row g-3">
                    {{ $slot }}

                    <div class="col-12 text-center">
                        <button type="button" class="btn btn-secondary" @click="closeModalDetail()">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
