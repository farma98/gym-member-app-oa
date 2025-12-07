<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        membershipPaymentList: "{{ route('membership_payment') }}",
        membershipPaymentStore: "{{ route('membership_payment.store') }}",
        membershipPaymentUpdate: "{{ route('membership_payment.update', ['id' => 'ID_REPLACE']) }}",
        membershipPaymentConfirm: "{{ route('membership_payment.confirm', ['id' => 'ID_REPLACE']) }}",
        membershipPaymentShow: "{{ route('membership_payment.show', ['id' => 'ID_REPLACE']) }}",
        membershipPaymentEdit: "{{ route('membership_payment.edit', ['id' => 'ID_REPLACE']) }}",
        membershipPaymentStatus: "{{ route('membership_payment.status', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/membership_payment/index.js') }}"></script>
