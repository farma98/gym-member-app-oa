<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        membershipSelect: "{{ route('membership.selectAll') }}",
        gymSelect: "{{ route('gym.selectGymByMembershipById', ['membership_id' => 'ID_REPLACE']) }}",

        gymReviewList: "{{ route('gym_review') }}",
        gymReviewStore: "{{ route('gym_review.store') }}",
        gymReviewUpdate: "{{ route('gym_review.update', ['id' => 'ID_REPLACE']) }}",
        gymReviewShow: "{{ route('gym_review.show', ['id' => 'ID_REPLACE']) }}",
        gymReviewEdit: "{{ route('gym_review.edit', ['id' => 'ID_REPLACE']) }}",
        gymReviewDestroy: "{{ route('gym_review.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/gym_review/index.js') }}"></script>
