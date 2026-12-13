<script>
    window.appData = {
        id: {{ $data['data']->id ?? 1 }},
        st_name: @json($data['data']->st_name ?? ''),
        st_address: @json($data['data']->st_address ?? ''),
        st_phone: @json($data['data']->st_phone ?? ''),
        st_email: @json($data['data']->st_email ?? ''),
        st_website: @json($data['data']->st_website ?? ''),
        st_description: @json($data['data']->st_description ?? ''),
        st_firebase_key: @json($data['data']->st_firebase_key ?? ''),
        st_playstore_url: @json($data['data']->st_playstore_url ?? ''),
        st_appstore_url: @json($data['data']->st_appstore_url ?? ''),
        logo_url: @json(!empty($data['data']->st_logo) ? asset('storage/' . $data['data']->st_logo) : null),
        favicon_url: @json(!empty($data['data']->st_favicon) ? asset('storage/' . $data['data']->st_favicon) : null),
    };

    window.appRoutes = {
        update: "{{ route('setting.update', ['id' => 'ID_REPLACE']) }}"
    };

    window.csrfToken = "{{ csrf_token() }}";
</script>

<script src="{{ asset('assets/js/setting/index.js') }}"></script>
