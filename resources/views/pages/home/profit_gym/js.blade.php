<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        profitGymList: "{{ route('profit_gym') }}",
        profitGymStore: "{{ route('profit_gym.store') }}",
        profitGymUpdate: "{{ route('profit_gym.update', ['id' => 'ID_REPLACE']) }}",
        profitGymEdit: "{{ route('profit_gym.edit', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/profit_gym/index.js') }}"></script>
