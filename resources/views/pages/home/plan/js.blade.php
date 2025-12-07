<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        planList: "{{ route('plan') }}",
        planStore: "{{ route('plan.store') }}",
        planUpdate: "{{ route('plan.update', ['id' => 'ID_REPLACE']) }}",
        planEdit: "{{ route('plan.edit', ['id' => 'ID_REPLACE']) }}",
        planShow: "{{ route('plan.show', ['id' => 'ID_REPLACE']) }}",
        planDestroy: "{{ route('plan.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/plan/index.js') }}"></script>
