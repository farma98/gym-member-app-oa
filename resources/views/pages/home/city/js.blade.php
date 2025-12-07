<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        provinceSelect: "{{ route('province.selectAll') }}",
        cityList: "{{ route('city') }}",
        cityStore: "{{ route('city.store') }}",
        cityUpdate: "{{ route('city.update', ['id' => 'ID_REPLACE']) }}",
        cityEdit: "{{ route('city.edit', ['id' => 'ID_REPLACE']) }}",
        cityDestroy: "{{ route('city.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/city/index.js') }}"></script>
