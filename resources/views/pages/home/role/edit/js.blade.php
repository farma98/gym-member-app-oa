<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.roleId = {{ $data['roleId'] ?? 0 }};
    window.appRoutes = {
        getListAccess: "{{ route('role.getListAccess', $data['roleId']) }}",
        storeAccess: "{{ route('role.storeAccess') }}",
        storeAccessAll: "{{ route('role.storeAccessAll') }}"
    };
</script>

<script src="{{ asset('assets/js/role/update.js') }}"></script>
