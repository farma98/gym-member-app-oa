<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- ✅ plugin geocoder (WAJIB) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>

<script>
    window.appRoutes = {
        gymList: "{{ route('gym') }}",
        gymStore: "{{ route('gym.store') }}",
        gymUpdate: "{{ route('gym.update', ['id' => ':id']) }}",
        gymShow: "{{ route('gym.show', ['id' => ':id']) }}",
        gymEdit: "{{ route('gym.edit', ['id' => ':id']) }}",
        gymDelete: "{{ route('gym.destroy', ['id' => ':id']) }}",

        // Province & City
        provinceSelect: "{{ route('province.selectAll') }}",
        cityByProvince: "{{ route('province.selectByProvinceById', '') }}",

        // CSRF
        csrf: "{{ csrf_token() }}"
    };
</script>

<script src="{{ asset('assets/js/gym/index.js') }}"></script>
