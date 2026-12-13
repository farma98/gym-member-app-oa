<script>
    window.appRoutes = {
        historyMembershipList: "{{ route('profile.historyMembership') }}",
        profileUpdate: "{{ route('profile.update') }}",
        profileChangePassword: "{{ route('profile.changePassword') }}",
    };

    window.profileInitial = {
        name: @json($data['data']->name ?? ''),
        username: @json($data['data']->username ?? ''),
        email: @json($data['data']->email ?? ''),
        phone: @json($data['data']->phone ?? ''),
        address: @json($data['data']->address ?? ''),
        photo_url: @json($data['data']->photo ? asset('storage/' . $data['data']->photo) : asset('assets/img/default-user.png')),
    };

    window.csrfToken = "{{ csrf_token() }}";
</script>

<script src="{{ asset('assets/js/profile/index.js') }}"></script>
