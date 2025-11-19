<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- ✅ plugin geocoder (WAJIB) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('areaDataGym', () => ({
            modalTitle: 'Add Gym Data',
            modalTitleDetail: 'Detail Gym Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            previewSlides: [], // ✅ Tambahkan ini
            previewPhoto: null,
            map: null,
            marker: null,
            form: {
                id: '',
                g_name: '',
                g_phone: '',
                g_email: '',
                g_website: '',
                g_opening_time: '',
                g_closing_time: '',
                province_id: '',
                city_id: '',
                g_latitude: '',
                g_longitude: '',
                g_address: '',
                g_photo: null, // file photo utama
                slide_photos: [], // array file slide
                g_is_active: 1
            },
            provinceSelect: null,
            citySelect: null,

            init() {
                if (this.provinceSelect) {
                    this.provinceSelect.destroy();
                    this.provinceSelect = null;
                }
                if (this.citySelect) {
                    this.citySelect.destroy();
                    this.citySelect = null;
                }

                this.provinceSelect = new TomSelect('#province_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Province',
                    load: function(query, callback) {
                        let url = "{{ route('province.select') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                this.citySelect = new TomSelect('#city_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose City',
                    load: (query, callback) => {
                        let province_id = this.form.province_id;
                        if (!province_id) {
                            callback([]);
                            return;
                        }

                        let url =
                            `{{ route('province.selectByProvinceById', '') }}/${province_id}`;
                        if (query.length > 0) url +=
                            `?search=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                // Bind event
                this.provinceSelect.on('change', (val) => {
                    this.form.province_id = val;
                    this.citySelect.clear();
                    this.citySelect.clearOptions();
                    this.citySelect.load('');
                });

                this.citySelect.on('change', (val) => {
                    this.form.city_id = val;
                });

                // ✅ Inisialisasi DataTable (sekali saja)
                if (!$.fn.dataTable.isDataTable('#datatable')) {
                    this.table = $('#datatable').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollX: true,
                        scrollY: '400px', // ✅ tetap gunakan px, bukan angka saja
                        scrollCollapse: true,
                        deferRender: true,
                        ajax: {
                            url: '{{ route('gym') }}',
                            error: function(xhr) {
                                alert(xhr.responseJSON?.message ||
                                    'Failed to fetch data from server.');
                            }
                        },
                        order: [
                            [0, "asc"]
                        ],
                        columns: [{
                                data: 'DT_RowIndex',
                                name: 'DT_RowIndex'
                            },
                            {
                                data: 'g_photo'
                            },
                            {
                                data: 'g_name'
                            },
                            {
                                data: 'g_phone'
                            },
                            {
                                data: 'g_address'
                            },
                            {
                                data: 'g_is_active'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 1, 5, 6],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [1, 5, 6]
                            },
                            {
                                searchable: false,
                                targets: [0, 1, 6]
                            }
                        ],
                        language: {
                            emptyTable: "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>"
                        },
                        initComplete: function() {
                            $('.dataTables_scrollBody').css('min-height',
                                '400px'); // ✅ Pastikan tinggi minimal tampil
                        }
                    });
                } else {
                    this.table = $('#datatable').DataTable();
                }
                // ✅ Bind tombol detail/edit/delete
                $('#datatable').on('click', '.btn-detail', e => this.detailItem($(e.currentTarget)
                    .data('id')));
                $('#datatable').on('click', '.btn-edit', e => this.editItem($(e.currentTarget).data(
                    'id')));
                $('#datatable').on('click', '.btn-delete', e => this.deleteItem($(e.currentTarget)
                    .data('id')));

                // Reset modal on close
                const modalEl = document.getElementById('modal');
                modalEl.addEventListener('hidden.bs.modal', () => this.resetForm());
            },

            openAddModal() {
                this.modalTitle = 'Add Gym Data';
                this.resetForm();

                this.isLoadingModal = true; // tampilkan tombol loading
                setTimeout(() => {
                    this.isLoadingModal = false; // sembunyikan loading
                    new bootstrap.Modal(document.getElementById('modal')).show();

                    // 🔥 langsung load data
                    this.provinceSelect.load("");
                }, 500);

                setTimeout(() => this.initMap(), 600);

            },

            resetForm() {
                this.form = {
                    id: '',
                    g_name: '',
                    g_phone: '',
                    g_email: '',
                    g_website: '',
                    g_opening_time: '',
                    g_closing_time: '',
                    province_id: '',
                    city_id: '',
                    g_latitude: '',
                    g_longitude: '',
                    g_address: '',
                    g_photo: null,
                    slide_photos: [],
                    g_is_active: 1
                };

                this.errors = {};
                this.previewPhoto = null;
                this.previewSlides = [];

                if (this.$refs.photoInput) this.$refs.photoInput.value = '';
                if (this.$refs.slidePhotos) this.$refs.slidePhotos.value = '';

                if (this.provinceSelect) {
                    this.provinceSelect.clear();
                    this.provinceSelect.clearOptions();
                }
                if (this.citySelect) {
                    this.citySelect.clear();
                    this.citySelect.clearOptions();
                }
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                const formData = new FormData();

                // Kirim semua field form ke FormData
                for (const key in this.form) {
                    if (key === 'slide_photos' && Array.isArray(this.form.slide_photos)) {
                        this.form.slide_photos.forEach(file => {
                            formData.append('slide_photos[]', file);
                        });
                    } else {
                        formData.append(key, this.form[key]);
                    }
                }

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('gym.update', ['id' => ':id']) }}'.replace(':id', this.form
                            .id) :
                        '{{ route('gym.store') }}';

                    // Laravel butuh _method untuk method spoofing PUT
                    if (isUpdate) {
                        formData.append('_method', 'PUT');
                    }

                    const response = await fetch(url, {
                        method: 'POST', // tetap POST agar FormData terbaca
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector(
                                'meta[name="csrf-token"]').content,
                            // ❌ jangan tulis Content-Type, biar browser otomatis atur boundary multipart
                        },
                        body: formData
                    });

                    const data = await response.json();
                    this.isSubmitting = false;

                    if (data.status) {
                        toastr.success(data.message, 'Success');
                        this.closeModal();
                        this.resetForm();
                        this.table.ajax.reload(null, false);
                    } else {
                        if (data.errors) {
                            this.errors = data.errors;
                        } else {
                            toastr.error(data.message || 'Error occurred');
                        }
                    }
                } catch (err) {
                    this.isSubmitting = false;
                    toastr.error('Server error occurred.');
                }
            },

            async detailItem(id) {
                try {
                    const res = await fetch('{{ route('gym.show', ['id' => ':id']) }}'.replace(
                        ':id', id));
                    const json = await res.json();

                    if (!json.status) {
                        toastr.error(json.message || 'Data not found.', 'Error');
                        return;
                    }

                    const data = json.data;
                    const detail = json.detail;

                    // isi nilai ke tabel
                    document.getElementById('detail-main-photo').innerHTML = data.g_photo ?
                        `<img src="${data.g_photo}" class="img-thumbnail" style="width:100px;height:100px;">` :
                        '-';

                    const photoContainer = document.getElementById('detail-slide-photo');

                    if (Array.isArray(detail) && detail.length > 0) {
                        photoContainer.innerHTML = `
							<div class="d-flex flex-wrap align-items-start">
								${detail.map(item => `
									<img src="${item.gp_photo}" 
										class="img-thumbnail me-2 mb-2" 
										style="width:100px;height:100px;object-fit:cover;">
								`).join('')}
							</div>
						`;
                    } else {
                        photoContainer.innerHTML = '-';
                    }

                    document.getElementById('detail-name').textContent = data.g_name ?? '-';
                    document.getElementById('detail-name').textContent = data.g_name ??
                        '-';
                    document.getElementById('detail-phone').textContent = data.g_phone ?? '-';
                    document.getElementById('detail-email').textContent = data.g_email ?? '-';
                    document.getElementById('detail-website').textContent = data.g_website ??
                        '-';
                    document.getElementById('detail-opening-time').textContent = data
                        .g_opening_time ?? '-';
                    document.getElementById('detail-closing-time').textContent = data
                        .g_closing_time ?? '-';
                    document.getElementById('detail-address').textContent = data.g_address ??
                        '-';
                    document.getElementById('detail-status').innerHTML = data.g_is_active ==
                        1 ?
                        '<span class="badge bg-success">Active</span>' :
                        '<span class="badge bg-danger">Inactive</span>';

                    // tampilkan modal
                    this.modalTitleDetail = 'Detail Gym Data';
                    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(
                        'modalDetail'));
                    modal.show();
                } catch (err) {
                    toastr.error('Failed to load data.', 'Error');
                }
            },

            async editItem(id) {
                try {
                    const res = await fetch('{{ route('gym.edit', ['id' => ':id']) }}'.replace(
                        ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Gym Data';
                    this.form = {
                        id: data.data.id,
                        ...data.data
                    };
                    this.errors = {};

                    this.provinceSelect.addOption({
                        id: data.data.province_id,
                        text: data.data.p_name
                    });
                    this.provinceSelect.setValue(data.data.province_id);

                    this.citySelect.addOption({
                        id: data.data.city_id,
                        text: data.data.c_name
                    });
                    this.citySelect.setValue(data.data.city_id);

                    // 🔥 load semua data
                    this.provinceSelect.load("");

                    setTimeout(() => this.initMap(), 600);

                    await this.reverseGeocode(data.data.g_latitude, data.data.g_longitude);

                    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(
                        'modal'));
                    modal.show();
                } catch (err) {
                    toastr.error('Failed to load data.', 'Error');
                }
            },

            deleteItem(id) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "Data will be permanently deleted!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Delete!',
                    cancelButtonText: 'Cancel'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        const res = await fetch(
                            '{{ route('gym.destroy', ['id' => ':id']) }}'
                            .replace(
                                ':id', id), {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]').content
                                }
                            });

                        const data = await res.json();
                        if (data.status) {
                            Swal.fire('Deleted!', data.message, 'success');
                            this.table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Failed!', data.message, 'error');
                        }
                    }
                });
            },

            closeModal() {
                const modalEl = document.getElementById('modal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();

                // ✅ Bersihkan backdrop manual
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            },

            closeModalDetail() {
                const modalEl = document.getElementById('modalDetail');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();

                // ✅ Bersihkan backdrop manual
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            },

            handlePhotoChange(event) {
                const file = event.target.files[0];
                if (file) {
                    this.form.g_photo = file;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previewPhoto = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            },

            removePhoto() {
                this.form.g_photo = null;
                this.previewPhoto = null;
                if (this.$refs.photoInput) this.$refs.photoInput.value = '';
            },

            handleSlideFilesChange(event) {
                const files = Array.from(event.target.files || []);
                if (files.length === 0) return;

                // ✅ Pastikan array ada
                if (!Array.isArray(this.form.slide_photos)) {
                    this.form.slide_photos = [];
                }

                files.forEach(file => {
                    if (!file.type.startsWith('image/')) return;

                    this.form.slide_photos.push(file);

                    const reader = new FileReader();
                    reader.onload = e => this.previewSlides.push(e.target.result);
                    reader.readAsDataURL(file);
                });

                if (this.$refs.slidePhotos) this.$refs.slidePhotos.value = '';
            },

            removeSlidePhoto(index) {
                this.previewSlides.splice(index, 1);
                this.form.slide_photos.splice(index, 1);
            },

            initMap() {
                setTimeout(() => {

                    // Jika map SUDAH ada → tinggal refresh
                    if (this.map) {
                        this.map.invalidateSize();
                        return;
                    }

                    const defaultLat = -6.200000;
                    const defaultLng = 106.816666;

                    const initialLat = this.form.g_latitude || defaultLat;
                    const initialLng = this.form.g_longitude || defaultLng;

                    // ✅ Map harus dibuat dulu
                    this.map = L.map('map').setView([initialLat, initialLng], 13);

                    // Tile layer
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                    }).addTo(this.map);

                    // ================================
                    // 🔥 BARU SETELAH MAP TERBUAT
                    // ================================
                    L.Control.geocoder({
                            defaultMarkGeocode: false
                        })
                        .on('markgeocode', async (e) => {
                            const center = e.geocode.center;

                            this.form.g_latitude = center.lat;
                            this.form.g_longitude = center.lng;

                            await this.reverseGeocode(center.lat, center.lng);

                            if (this.marker) {
                                this.marker.setLatLng(center);
                            } else {
                                this.marker = L.marker(center, {
                                    draggable: true
                                }).addTo(this.map);
                                this.marker.on("dragend", this
                                    .updateLatLngFromMarker.bind(this));
                            }

                            this.map.setView(center, 16);
                        })
                        .addTo(this.map);
                    // ================================

                    // Marker (edit mode)
                    if (this.form.g_latitude && this.form.g_longitude) {
                        this.marker = L.marker([initialLat, initialLng], {
                            draggable: true
                        }).addTo(this.map);
                        this.marker.on("dragend", (e) => {
                            const pos = e.target.getLatLng();
                            this.form.g_latitude = pos.lat;
                            this.form.g_longitude = pos.lng;
                        });
                    }

                    // Klik map → pindahkan marker
                    this.map.on('click', (e) => {
                        const {
                            lat,
                            lng
                        } = e.latlng;

                        this.form.g_latitude = lat;
                        this.form.g_longitude = lng;

                        this.reverseGeocode(lat, lng);

                        if (this.marker) {
                            this.marker.setLatLng([lat, lng]);
                        } else {
                            this.marker = L.marker([lat, lng], {
                                draggable: true
                            }).addTo(this.map);
                            this.marker.on("dragend", this.updateLatLngFromMarker
                                .bind(this));
                        }
                    });

                    // Auto detect location (add mode)
                    if (!this.form.id) {
                        this.map.locate({
                            setView: true,
                            maxZoom: 16,
                            enableHighAccuracy: true
                        });

                        this.map.once('locationfound', (e) => {
                            const {
                                lat,
                                lng
                            } = e.latlng;

                            this.form.g_latitude = lat;
                            this.form.g_longitude = lng;

                            this.reverseGeocode(lat, lng);

                            if (this.marker) {
                                this.marker.setLatLng([lat, lng]);
                            } else {
                                this.marker = L.marker([lat, lng], {
                                    draggable: true
                                }).addTo(this.map);
                                this.marker.on("dragend", this
                                    .updateLatLngFromMarker.bind(this));
                            }
                        });
                    }

                    this.map.invalidateSize();

                }, 300);
            },

            useCurrentLocation() {
                if (!this.map) return;

                this.map.locate({
                    setView: true,
                    maxZoom: 16,
                    enableHighAccuracy: true
                });

                this.map.once('locationfound', (e) => {
                    const {
                        lat,
                        lng
                    } = e.latlng;

                    this.form.g_latitude = lat;
                    this.form.g_longitude = lng;

                    // 🔥 Reset error saat update lokasi
                    this.errors = {};

                    if (this.marker) {
                        this.marker.setLatLng([lat, lng]);
                    } else {
                        this.marker = L.marker([lat, lng], {
                            draggable: true
                        }).addTo(this.map);
                        this.marker.on("dragend", this.updateLatLngFromMarker.bind(this));
                    }
                });

                this.map.once('locationerror', () => {
                    alert("Tidak dapat mengambil lokasi.");
                });
            },

            updateLatLngFromMarker(e) {
                const pos = e.target.getLatLng();
                this.form.g_latitude = pos.lat;
                this.form.g_longitude = pos.lng;

                // 🔥 Reset error agar field lain tidak muncul warning
                this.errors = {};
            },

            updateMarkerByInput() {
                if (!this.map) return;

                const lat = parseFloat(this.form.g_latitude);
                const lng = parseFloat(this.form.g_longitude);

                if (isNaN(lat) || isNaN(lng)) return;

                this.reverseGeocode(lat, lng);

                const newPos = [lat, lng];

                if (this.marker) {
                    this.marker.setLatLng(newPos);
                } else {
                    this.marker = L.marker(newPos, {
                        draggable: true
                    }).addTo(this.map);
                    this.marker.on("dragend", this.updateLatLngFromMarker.bind(this));
                }

                this.map.setView(newPos, 15);
            },

            async reverseGeocode(lat, lng) {
                try {
                    const url =
                        `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`;
                    const res = await fetch(url);
                    const json = await res.json();

                    this.form.g_address = json.display_name || "";
                } catch (e) {
                    console.error("Reverse geocode failed:", e);
                }
            }

        }));
    });
</script>
