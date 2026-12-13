<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
    window.appRoutes = {
        membershipSelect: "{{ route('membership.selectAll') }}",
        gymSelect: "{{ route('gym.selectGymByMembershipById', ['membership_id' => 'ID_REPLACE']) }}",
        attandenceList: "{{ route('attandence') }}",
        attandenceStore: "{{ route('attandence.store') }}",
        attandenceScanVerify: "{{ route('attandence.scanVerify') }}",
        attandenceUpdate: "{{ route('attandence.update', ['id' => 'ID_REPLACE']) }}",
        attandenceShow: "{{ route('attandence.show', ['id' => 'ID_REPLACE']) }}",
        attandenceEdit: "{{ route('attandence.edit', ['id' => 'ID_REPLACE']) }}",
        attandenceCheckout: "{{ route('attandence.checkout', ['id' => 'ID_REPLACE']) }}",
        attandenceDestroy: "{{ route('attandence.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/attandence/index.js') }}"></script>
