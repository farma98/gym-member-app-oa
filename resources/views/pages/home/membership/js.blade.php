<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        userCustomerSelect: "{{ route('user.selectCustomer') }}",
        planSelect: "{{ route('plan.selectAll') }}",
        paymentMethodSelect: "{{ route('payment_method.selectAll') }}",
        membershipList: "{{ route('membership') }}",
        membershipStore: "{{ route('membership.store') }}",
        membershipUpdate: "{{ route('membership.update', ['id' => 'ID_REPLACE']) }}",
        membershipShow: "{{ route('membership.show', ['id' => 'ID_REPLACE']) }}",
        membershipEdit: "{{ route('membership.edit', ['id' => 'ID_REPLACE']) }}",
        membershipStatus: "{{ route('membership.status', ['id' => 'ID_REPLACE']) }}",
        membershipDestroy: "{{ route('membership.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/membership/index.js') }}"></script>
