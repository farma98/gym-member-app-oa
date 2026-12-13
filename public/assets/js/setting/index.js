document.addEventListener("alpine:init", () => {
    Alpine.data("menuDataSetting", () => ({
        form: {
            id: window.appData.id,
            st_name: window.appData.st_name || "",
            st_address: window.appData.st_address || "",
            st_phone: window.appData.st_phone || "",
            st_email: window.appData.st_email || "",
            st_website: window.appData.st_website || "",
            st_description: window.appData.st_description || "",
            st_firebase_key: window.appData.st_firebase_key || "",
            st_playstore_url: window.appData.st_playstore_url || "",
            st_appstore_url: window.appData.st_appstore_url || "",
        },

        logoFile: null,
        faviconFile: null,
        logoPreview: window.appData.logo_url || null,
        faviconPreview: window.appData.favicon_url || null,
        showFirebaseKey: false,

        loading: false,
        successMessage: "",
        errorMessage: "",
        errors: {},

        init() {},

        handleLogoChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.logoFile = file;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.logoPreview = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        handleFaviconChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.faviconFile = file;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.faviconPreview = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        async submitForm() {
            this.loading = true;
            this.successMessage = "";
            this.errorMessage = "";
            this.errors = {};

            try {
                const url = window.appRoutes.update.replace(
                    "ID_REPLACE",
                    this.form.id
                );

                const formData = new FormData();
                formData.append("_method", "PUT");
                formData.append("st_name", this.form.st_name || "");
                formData.append("st_address", this.form.st_address || "");
                formData.append("st_phone", this.form.st_phone || "");
                formData.append("st_email", this.form.st_email || "");
                formData.append("st_website", this.form.st_website || "");
                formData.append("st_description", this.form.st_description || "");
                formData.append("st_firebase_key", this.form.st_firebase_key || "");
                formData.append("st_playstore_url", this.form.st_playstore_url || "");
                formData.append("st_appstore_url", this.form.st_appstore_url || "");

                if (this.logoFile) {
                    formData.append("st_logo", this.logoFile);
                }
                if (this.faviconFile) {
                    formData.append("st_favicon", this.faviconFile);
                }

                const response = await fetch(url, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": window.csrfToken,
                        Accept: "application/json",
                    },
                    body: formData,
                });

                const result = await response.json();

                if (response.ok && result.status) {
                    this.successMessage =
                        result.message || "Pengaturan sistem berhasil disimpan!";
                    if (result.data?.logo_url) {
                        this.logoPreview = result.data.logo_url;
                    }
                    if (result.data?.favicon_url) {
                        this.faviconPreview = result.data.favicon_url;
                    }
                    this.logoFile = null;
                    this.faviconFile = null;
                } else {
                    this.errors = result.errors || {};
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
