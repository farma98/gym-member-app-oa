<script>
    window.appRoutes = {
        userSelect: "{{ route('user.selectAll') }}",
        notificationList: "{{ route('notification') }}",
        notificationStore: "{{ route('notification.store') }}",
        notificationShow: "{{ route('notification.show', ['id' => 'ID_REPLACE']) }}",
        notificationRead: "{{ route('notification.read', ['id' => 'ID_REPLACE']) }}",
        notificationDestroy: "{{ route('notification.destroy', ['id' => 'ID_REPLACE']) }}",
    };
</script>

<script src="{{ asset('assets/js/notification/index.js') }}"></script>
