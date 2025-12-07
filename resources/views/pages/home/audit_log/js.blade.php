<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    window.appRoutes = {
        auditLogList: "{{ route('audit_log') }}",
        auditLogShow: "{{ route('audit_log.show', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/audit_log/index.js') }}"></script>
