<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        menuList: "{{ route('menu') }}",
        menuStore: "{{ route('menu.store') }}",
        menuUpdate: "{{ route('menu.update', ['id' => 'ID_REPLACE']) }}",
        menuEdit: "{{ route('menu.edit', ['id' => 'ID_REPLACE']) }}",
        menuDestroy: "{{ route('menu.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/menu/index.js') }}"></script>
