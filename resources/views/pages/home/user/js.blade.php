<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        roleSelect: "{{ route('role.selectAll') }}",
        provinceSelect: "{{ route('province.selectAll') }}",
        citySelectById: "{{ url('province/selectByProvince') }}",
        userList: "{{ route('user') }}",
        userStore: "{{ route('user.store') }}",
        userUpdate: "{{ route('user.update', ['id' => 'ID_REPLACE']) }}",
        userShow: "{{ route('user.show', ['id' => 'ID_REPLACE']) }}",
        userEdit: "{{ route('user.edit', ['id' => 'ID_REPLACE']) }}",
        userDestroy: "{{ route('user.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/user/index.js') }}"></script>
