<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.defaultRoleLevel = {{ (int) $data['level'] + 1 }};
    window.appRoutes = {
        roleList: "{{ route('role') }}",
        roleStore: "{{ route('role.store') }}",
        roleUpdate: "{{ route('role.update', ['id' => 'ID_REPLACE']) }}",
        roleEdit: "{{ route('role.edit', ['id' => 'ID_REPLACE']) }}",
        roleDestroy: "{{ route('role.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/role/index.js') }}"></script>
