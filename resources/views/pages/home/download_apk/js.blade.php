<script>
    window.appRoutes = {
        upload: "{{ route('download_apk.upload') }}",
        destroy: "{{ route('download_apk.destroy', ['filename' => 'FILENAME_REPLACE']) }}"
    };

    window.downloadApkDefaults = {
        version: @json($apkInfo['version'] ?? '1.0.0'),
        build_number: @json($apkInfo['build_number'] ?? '1'),
        api_url: @json($apkInfo['api_url'] ?? 'https://tubanictcode.com/gym-member')
    };

    window.csrfToken = "{{ csrf_token() }}";
</script>

<script src="{{ asset('assets/js/download_apk/index.js') }}"></script>
