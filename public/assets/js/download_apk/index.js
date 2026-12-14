document.addEventListener("alpine:init", () => {
    Alpine.data("downloadApkManager", () => ({
        file: null,
        uploading: false,
        uploadProgress: 0,
        errors: {},
        form: {
            version: window.downloadApkDefaults?.version || "1.0.0",
            build_number: window.downloadApkDefaults?.build_number || "1",
            api_url:
                window.downloadApkDefaults?.api_url ||
                "https://tubanictcode.com/gym-member",
            release_notes: "",
        },

        init() {},

        handleFileChange(event) {
            const selected = event.target.files?.[0] || null;
            this.file = selected;
            this.errors = {};

            if (selected) {
                const match = selected.name.match(/v(\d+(?:\.\d+){1,3})/i);
                if (match && match[1]) {
                    this.form.version = match[1];
                }
            }
        },

        async copyText(text, successMsg) {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const temp = document.createElement("textarea");
                    temp.value = text;
                    temp.style.position = "fixed";
                    temp.style.left = "-9999px";
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand("copy");
                    document.body.removeChild(temp);
                }
                if (typeof toastr !== "undefined") {
                    toastr.success(successMsg || "Berhasil disalin ke clipboard.");
                }
            } catch (e) {
                if (typeof toastr !== "undefined") {
                    toastr.error("Gagal menyalin teks.");
                }
            }
        },

        uploadApk() {
            if (!this.file) {
                this.errors = { apk_file: ["Pilih file APK terlebih dahulu."] };
                return;
            }

            this.uploading = true;
            this.uploadProgress = 0;
            this.errors = {};

            const formData = new FormData();
            formData.append("apk_file", this.file);
            formData.append("version", this.form.version || "");
            formData.append("build_number", this.form.build_number || "1");
            formData.append("api_url", this.form.api_url || "");
            formData.append("release_notes", this.form.release_notes || "");

            const xhr = new XMLHttpRequest();
            xhr.open("POST", window.appRoutes.upload, true);
            xhr.setRequestHeader("X-CSRF-TOKEN", window.csrfToken);
            xhr.setRequestHeader("Accept", "application/json");

            xhr.upload.addEventListener("progress", (evt) => {
                if (evt.lengthComputable) {
                    this.uploadProgress = Math.round((evt.loaded / evt.total) * 100);
                }
            });

            xhr.onload = () => {
                this.uploading = false;
                let res = {};
                try {
                    res = JSON.parse(xhr.responseText || "{}");
                } catch (e) {
                    res = {};
                }

                if (xhr.status >= 200 && xhr.status < 300 && res.status) {
                    if (typeof toastr !== "undefined") {
                        toastr.success(res.message || "File APK berhasil diunggah.");
                    }
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    this.errors = res.errors || {};
                    const msg =
                        res.message ||
                        "Gagal mengunggah file APK. Pastikan ukuran dan format file sesuai.";
                    if (typeof toastr !== "undefined") {
                        toastr.error(msg);
                    }
                }
            };

            xhr.onerror = () => {
                this.uploading = false;
                if (typeof toastr !== "undefined") {
                    toastr.error("Terjadi kesalahan jaringan saat mengunggah file APK.");
                }
            };

            xhr.send(formData);
        },

        deleteApk(filename) {
            const executeDelete = async () => {
                try {
                    const url = window.appRoutes.destroy.replace(
                        "FILENAME_REPLACE",
                        encodeURIComponent(filename)
                    );
                    const response = await fetch(url, {
                        method: "DELETE",
                        headers: {
                            "X-CSRF-TOKEN": window.csrfToken,
                            Accept: "application/json",
                        },
                    });
                    const res = await response.json();
                    if (response.ok && res.status) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(res.message || "File APK berhasil dihapus.");
                        }
                        setTimeout(() => window.location.reload(), 600);
                    } else if (typeof toastr !== "undefined") {
                        toastr.error(res.message || "Gagal menghapus file APK.");
                    }
                } catch (e) {
                    if (typeof toastr !== "undefined") {
                        toastr.error("Terjadi kesalahan saat menghapus file APK.");
                    }
                }
            };

            if (typeof Swal !== "undefined") {
                Swal.fire({
                    title: "Hapus file APK?",
                    text: `File "${filename}" akan dihapus permanen dari server.`,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Ya, Hapus",
                    cancelButtonText: "Batal",
                    customClass: {
                        confirmButton: "btn btn-danger me-2",
                        cancelButton: "btn btn-label-secondary",
                    },
                    buttonsStyling: false,
                }).then((result) => {
                    if (result.isConfirmed) {
                        executeDelete();
                    }
                });
            } else if (confirm(`Hapus file "${filename}"?`)) {
                executeDelete();
            }
        },
    }));
});
