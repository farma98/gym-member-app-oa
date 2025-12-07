<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        userSelect: "{{ route('user.selectAll') }}",
        gymSelect: "{{ route('gym.select') }}",
        gymStaffList: "{{ route('gym_staff') }}",
        gymStaffStore: "{{ route('gym_staff.store') }}",
        gymStaffShow: "{{ route('gym_staff.show', ['id' => 'ID_REPLACE']) }}",
        gymStaffUpdate: "{{ route('gym_staff.update', ['id' => 'ID_REPLACE']) }}",
        gymStaffEdit: "{{ route('gym_staff.edit', ['id' => 'ID_REPLACE']) }}",
        gymStaffDestroy: "{{ route('gym_staff.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/gym_staff/index.js') }}"></script>
