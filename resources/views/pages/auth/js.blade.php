<script>
    window.baseUrl = "{{ url('/') }}";
    window.loginUrl = "{{ route('auth.login') }}";
</script>

<script src="{{ asset('assets/js/auth/index.js') }}"></script>
