<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('loginForm', () => ({
            email: '',
            password: '',
            remember: false,
            loading: false,
            errors: [],
            showPassword: false,
            BASE_URL: '{{ url('/') }}',

            togglePassword() {
                this.showPassword = !this.showPassword;
                const passwordField = document.getElementById('password');
                passwordField.type = this.showPassword ? 'text' : 'password';
            },

            async submitForm() {
                this.loading = true;
                this.errors = [];

                try {
                    const response = await fetch("{{ route('auth.login') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "X-CSRF-TOKEN": document.querySelector(
                                'meta[name="csrf-token"]').content,
                            "X-Requested-With": "XMLHttpRequest",
                        },
                        body: JSON.stringify({
                            email: this.email,
                            password: this.password,
                            remember: this.remember,
                        }),
                    });

                    const data = await response.json();
                    this.loading = false;

                    if (data.status === true) {
                        window.location.href = this.BASE_URL + '/dashboard';
                    } else if (data.errors) {
                        this.errors = Object.values(data.errors).flat();
                        setTimeout(() => this.errors = [], 3000);
                    } else {
                        this.errors = ['Invalid credentials. Please try again.'];
                        setTimeout(() => this.errors = [], 3000);
                    }

                } catch (error) {
                    this.loading = false;
                    this.errors = [error.message || 'An error occurred. Please try again.'];
                    setTimeout(() => this.errors = [], 3000);
                }
            }
        }));
    });
</script>
