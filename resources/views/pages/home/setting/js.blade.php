<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appData = {
        id: 1,
        st_name: @json($data['data']->st_name),
        st_address: @json($data['data']->st_address),
        st_phone: @json($data['data']->st_phone),
        st_email: @json($data['data']->st_email),
        st_website: @json($data['data']->st_website),
        st_description: @json($data['data']->st_description),
    };

    window.appRoutes = {
        update: "{{ route('setting.update', ['id' => 'ID_REPLACE']) }}"
    };

    window.csrfToken = "{{ csrf_token() }}";
</script>

<script src="{{ asset('assets/js/setting/index.js') }}"></script>
