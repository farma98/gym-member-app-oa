<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        planSelect: "{{ route('plan.selectAll') }}",
        gymSelect: "{{ route('gym.select') }}",
        planGymList: "{{ route('plan_gym') }}",
        planGymStore: "{{ route('plan_gym.store') }}",
        planGymUpdate: "{{ route('plan_gym.update', ['id' => 'ID_REPLACE']) }}",
        planGymEdit: "{{ route('plan_gym.edit', ['id' => 'ID_REPLACE']) }}",
        planGymShow: "{{ route('plan_gym.show', ['id' => 'ID_REPLACE']) }}",
        planGymDestroy: "{{ route('plan_gym.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/plan_gym/index.js') }}"></script>
