<!-- Core JS -->
<!-- build:js assets/vendor/js/core.js -->
<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>

<script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>

{{-- <script src="{{ asset('assets/vendor/libs/i18n/i18n.js') }}"></script> --}}
{{-- <script src="{{ asset('assets/vendor/libs/typeahead-js/typeahead.js') }}"></script> --}}

<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
<!-- endbuild -->

<!-- Vendors JS -->
<script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>

<!-- Main JS -->
<script src="{{ asset('assets/js/main.js') }}"></script>

<!-- Page JS -->
<script src="{{ asset('assets/js/dashboards-ecommerce.js') }}"></script>

<!-- SWEETALERT2 JS -->
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>

<!-- DataTables JS -->
<script src="{{ asset('assets/vendor/libs/datatables/jquery.dataTables.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-responsive/datatables.responsive.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js') }}"></script>

<!-- SELECT2 JS -->
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>

<!-- TOASTR -->
<script src="{{ asset('assets/vendor/libs/toastr/toastr.js') }}"></script>

<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    let lastActivityTime = Date.now();
    const timeout = 15 * 60 * 1000; // 15 menit dalam ms

    // Update lastActivityTime When User Interact
    ['click', 'mousemove', 'keypress', 'scroll'].forEach(evt => {
        document.addEventListener(evt, () => {
            lastActivityTime = Date.now();
        });
    });

    // Check Idle Every 1 Minute
    setInterval(() => {
        const now = Date.now();
        const inactive = now - lastActivityTime;

        if (inactive >= timeout) {
            fetch('/auto-logout', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({})
            }).then(() => {
                window.location.href = '/login';
            });
        }
    }, 60000);

    // Update lastActivityTime When User Visible
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            // if page is hidden
            lastActivityTime = Date.now();
        } else {
            // if page is visible
            const now = Date.now();
            const inactive = now - lastActivityTime;
            if (inactive >= timeout) {
                // Jika lebih dari 15 menit, logout
                fetch('/auto-logout', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({})
                }).then(() => {
                    window.location.href = '/login';
                });
            }
        }
    });

    // Ping Session Every 1 Minute
    setInterval(() => {
        fetch('/ping-session', {
            method: 'GET',
            credentials: 'same-origin'
        });
    }, 60000);
</script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('logoutHandler', () => ({
            logout() {
                fetch('{{ route('auth.logout') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')
                                .content,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Logout',
                                text: data.message,
                                timer: 1000,
                                showConfirmButton: false
                            }).then(() => window.location = data.redirect);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: 'Failed Logout!',
                                timer: 1000,
                                showConfirmButton: false
                            });
                        }
                    })
                    .catch(() => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: 'An error has occurred!',
                            timer: 1000,
                            showConfirmButton: false
                        });
                    });
            }
        }));
    });
</script>
