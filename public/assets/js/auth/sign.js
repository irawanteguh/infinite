"use strict";

$(function () {

    // Publish only a fixed state name. Authentication never depends on the scene.
    const scene = document.querySelector('[data-scene="core"]');
    let pending = false;
    function signal(state) {
        if (scene) scene.dataset.state = state;
    }
    function idle() {
        if (!pending) signal(!navigator.onLine ? 'offline' : document.activeElement?.matches('.login-field input') ? 'focus' : 'idle');
    }
    window.addEventListener('offline', () => signal('offline'));
    window.addEventListener('online', idle);
    window.addEventListener('pageshow', idle);
    document.querySelectorAll('.login-field input').forEach(input => {
        input.addEventListener('focus', idle);
        input.addEventListener('blur', idle);
    });
    idle();

    const passwordToggle = document.getElementById('login-toggle-password');
    const passwordInput = document.getElementById('login-password');
    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function () {
            const visible = passwordInput.type === 'password';
            passwordInput.type = visible ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(visible));
            passwordToggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
            passwordToggle.querySelector('i').className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    const form   = $("#kt_sign_in_form");
    const button = $("#kt_sign_in_submit");
    form.on("input", "input", function () {
        $(this).removeAttr("aria-invalid");
    });

    form.on("submit", function (e) {

        e.preventDefault();
        if (button.prop("disabled")) return;

        const username = $.trim($("[name='username']").val());
        const password = $.trim($("[name='password']").val());

        if (!username) {
            signal("error");
            $("[name='username']").attr("aria-invalid", "true");

            Swal.fire({
                icon             : "warning",
                title            : "Username wajib diisi",
                text             : "Masukkan username Anda.",
                confirmButtonText: "OK"
            }).then(() => form.find("[name='username']").trigger("focus"));

            return;
        }

        if (!password) {
            signal("error");
            $("[name='password']").attr("aria-invalid", "true");

            Swal.fire({
                icon             : "warning",
                title            : "Password wajib diisi",
                text             : "Masukkan password Anda.",
                confirmButtonText: "OK"
            }).then(() => form.find("[name='password']").trigger("focus"));

            return;
        }

        pending = true;
        signal("authenticating");
        button
            .prop("disabled", true)
            .attr("data-kt-indicator", "on");
        form.attr("aria-busy", "true");

        $.ajax({

            url     : form.attr("action"),
            type    : "POST",
            data    : form.serialize(),
            dataType: "JSON"

        })

        .done(function (response) {

            const code = response?.responseCode || "01";
            signal(code === "00" ? "success" : "error");

            const message = String(
                response?.responseDesc ||
                "Permintaan gagal. Silakan coba lagi."
            ).replace(/<br\s*\/?>/gi, "\n");

            // ==============================
            // LOGIN SUCCESS
            // ==============================

            if (code === "00") {
                Swal.fire({
                    icon             : "success",
                    title            : "Selamat datang!",
                    text             : message,
                    confirmButtonText: "Lanjutkan",
                    timer            : 2000,
                    timerProgressBar : true,
                    allowOutsideClick: false,
                    allowEscapeKey   : false,
                    customClass      : {confirmButton: "btn btn-primary"},
                    buttonsStyling   : false
                }).then(function () {
                    if (response.url) {
                        window.location.href = response.url;
                    }
                });

                return;
            }

            if (code === "02") {
                Swal.fire({
                    icon             : "warning",
                    title            : "Akun tidak aktif",
                    text             : message,
                    confirmButtonText: "OK",
                    allowOutsideClick: false
                }).then(function () {
                    if (response.url) {
                        window.location.href = response.url;
                    }
                });
                return;
            }

            Swal.fire({
                icon              : "error",
                title             : "Gagal masuk",
                text              : message,
                confirmButtonText : "Coba lagi",
                customClass: {confirmButton: "btn btn-primary"},
                buttonsStyling: false
            });
        })

        .fail(function (xhr) {
            signal(xhr.status === 0 ? "offline" : "error");

            let message =
                "Periksa koneksi Anda, lalu coba masuk kembali.";

            const serverError = xhr.status === 500;
            if (serverError) {
                message = "Permintaan masuk belum dapat diproses. Silakan coba beberapa saat lagi.";
            } else if (xhr.responseJSON && xhr.responseJSON.responseDesc) {
                message = xhr.responseJSON.responseDesc;
            }

            Swal.fire({
                icon              : "error",
                title             : serverError ? "Internal Server Error" : "Gangguan koneksi",
                text              : message,
                confirmButtonText : "Coba lagi",
                customClass: {confirmButton: "btn btn-primary"},
                buttonsStyling: false
            });

        })
        .always(function (result) {
            pending = false;
            if (result?.status !== 500) {
                form.trigger("reset");
            }
            button.prop("disabled", false).removeAttr("data-kt-indicator");
            form.attr("aria-busy", "false");
        });
    });
});
