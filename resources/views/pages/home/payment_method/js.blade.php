<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        paymentMethodList: "{{ route('payment_method') }}",
        paymentMethodStore: "{{ route('payment_method.store') }}",
        paymentMethodUpdate: "{{ route('payment_method.update', ['id' => 'ID_REPLACE']) }}",
        paymentMethodEdit: "{{ route('payment_method.edit', ['id' => 'ID_REPLACE']) }}",
        paymentMethodDestroy: "{{ route('payment_method.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/payment_method/index.js') }}"></script>
