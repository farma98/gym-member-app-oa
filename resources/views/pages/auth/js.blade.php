<script src="https://code.jquery.com/jquery-3.7.1.min.js"
    integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

<script type="text/javascript">
    const BASE_URL = "{{ url('/') }}";

    $(function() {
        $(document).on("submit", "#formLogin", async function(e) {
            e.preventDefault();

            const form = this;
            const $submitButton = $(form).find("[type='submit']");
            $submitButton.html('<span class="spinner-border spinner-border-sm"></span>');

            // ambil data form
            const email = $("#email").val();
            const password = $("#password").val();

            $.ajax({
                url: $(form).attr('action'),
                type: "POST",
                data: {
                    email: email,
                    password: password
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                dataType: "json",
                timeout: 10000,
                success: function(response) {
                    $submitButton.html("Login");
                    $("#errors-list").empty();

                    if (response.status === true) {
                        setTimeout(() => {
                            window.location.href = BASE_URL + '/dashboard';
                        }, 300);
                    } else {
                        $.each(response.errors, function(key, val) {
                            $("#errors-list").append(
                                `<div class='alert alert-danger'>${val}</div>`
                            );
                        });
                        $("#errors-list").fadeTo(2000, 500).slideUp(500);
                    }
                },
                error: function(xhr, status, error) {
                    $submitButton.html("Login");
                    $("#errors-list").empty();

                    let message = "An error occurred. Please try again.";

                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        message = xhr.responseText;
                    } else if (error) {
                        message = error;
                    }

                    $("#errors-list")
                        .append(`<div class='alert alert-danger'>${message}</div>`)
                        .fadeTo(2000, 500).slideUp(500);
                },
                complete: function() {
                    $submitButton.html("Login");
                }
            });

            return false;
        });
    });
</script>
