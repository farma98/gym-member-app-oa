<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        provinceList: "{{ route('province') }}",
        provinceStore: "{{ route('province.store') }}",
        provinceUpdate: "{{ route('province.update', ['id' => 'ID_REPLACE']) }}",
        provinceEdit: "{{ route('province.edit', ['id' => 'ID_REPLACE']) }}",
        provinceDestroy: "{{ route('province.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/province/index.js') }}"></script>
