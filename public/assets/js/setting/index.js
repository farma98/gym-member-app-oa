document.addEventListener("alpine:init", () => {
    Alpine.data("menuDataSetting", () => ({
        form: {
            id: window.appData.id,
            st_name: window.appData.st_name,
            st_address: window.appData.st_address,
            st_phone: window.appData.st_phone,
            st_email: window.appData.st_email,
            st_website: window.appData.st_website,
            st_description: window.appData.st_description,
        },

        loading: false,
        successMessage: "",
        errorMessage: "",
        isUpdateMode: true,
        isLoadingModal: false,

        init() {
            console.log("Setting form initialized");
        },

        async submitForm() {
            this.loading = true;
            this.successMessage = "";
            this.errorMessage = "";

            try {
                const url = window.appRoutes.update.replace(
                    "ID_REPLACE",
                    this.form.id
                );

                const response = await fetch(url, {
                    method: "PUT",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": window.csrfToken,
                    },
                    body: JSON.stringify(this.form),
                });

                const result = await response.json();

                if (response.ok) {
                    this.successMessage =
                        result.message || "Data berhasil disimpan!";
                } else {
                    this.errorMessage =
                        result.message ||
                        "Terjadi kesalahan saat menyimpan data.";
                }
            } catch (err) {
                this.errorMessage = "Gagal mengirim data ke server.";
            } finally {
                this.loading = false;
            }
        },
    }));
});
