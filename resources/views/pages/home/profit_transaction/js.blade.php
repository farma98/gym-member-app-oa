<script>
    window.appRoutes = {
        profitTransactionList: "{{ route('profit_transaction') }}",
        profitTransactionShow: "{{ route('profit_transaction.show', ['id' => 'ID_REPLACE']) }}",
        profitTransactionStatus: "{{ route('profit_transaction.status', ['id' => 'ID_REPLACE']) }}",
        profitTransactionConfirm: "{{ route('profit_transaction.confirm', ['id' => 'ID_REPLACE']) }}",
        profitTransactionDestroy: "{{ route('profit_transaction.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/profit_transaction/index.js') }}"></script>
