// SUNAT Integration - Versión corregida para POS
// Soluciona el problema de jQuery no definido

(function () {
    "use strict";

    // Función para verificar si jQuery está disponible
    function isJQueryLoaded() {
        return (
            typeof window.jQuery !== "undefined" &&
            typeof window.$ !== "undefined"
        );
    }

    // Función para esperar a que jQuery esté disponible
    function waitForJQuery(callback) {
        if (isJQueryLoaded()) {
            callback();
        } else {
            setTimeout(function () {
                waitForJQuery(callback);
            }, 100);
        }
    }

    // Función para configurar Vue.js feature flags
    function configureVue() {
        window.__VUE_OPTIONS_API__ = true;
        window.__VUE_PROD_DEVTOOLS__ = false;
        window.__VUE_PROD_HYDRATION_MISMATCH_DETAILS__ = false;

        // Configurar para desarrollo si es necesario
        if (
            window.location.hostname === "localhost" ||
            window.location.hostname === "127.0.0.1"
        ) {
            window.__VUE_PROD_DEVTOOLS__ = true;
        }
    }

    // Configurar Vue.js inmediatamente
    configureVue();

    // Función principal que se ejecuta cuando jQuery esté disponible
    function initializeSunatIntegration() {
        // Mostrar/ocultar sección SUNAT según el tipo de contacto
        $('input[name="contact_type_radio"]').change(function () {
            if (
                $(this).val() === "individual" ||
                $(this).val() === "business"
            ) {
                $("#sunat-consult-section").show();
            } else {
                $("#sunat-consult-section").hide();
            }
        });

        // Mostrar sección SUNAT cuando se abre el modal de contacto (especialmente en POS)
        $(document).on("shown.bs.modal", ".contact_modal", function () {
            $("#sunat-consult-section").show();
        });

        // Mostrar sección SUNAT cuando se abre cualquier modal que contenga la sección
        $(document).on("shown.bs.modal", function () {
            if ($("#sunat-consult-section").length > 0) {
                $("#sunat-consult-section").show();
            }
        });

        // Función específica para mostrar la sección SUNAT en el POS
        function mostrarSeccionSunat() {
            if ($("#sunat-consult-section").length > 0) {
                $("#sunat-consult-section").show();
            }
        }

        // Ejecutar cuando se carga el DOM
        setTimeout(function () {
            mostrarSeccionSunat();
        }, 1000);

        // Ejecutar cuando se hace clic en agregar nuevo cliente
        $(document).on("click", ".add_new_customer", function () {
            setTimeout(function () {
                mostrarSeccionSunat();
            }, 500);
        });

        // Consultar RUC
        $(document).on("click", "#consultar_ruc", function () {
            var ruc = $("#sunat_ruc").val().trim();
            if (!ruc) {
                showSunatResult("Por favor ingrese un RUC", "danger");
                return;
            }

            if (ruc.length !== 11) {
                showSunatResult("El RUC debe tener 11 dígitos", "danger");
                return;
            }

            consultarSunat("ruc", ruc);
        });

        // Consultar DNI
        $(document).on("click", "#consultar_dni", function () {
            var dni = $("#sunat_dni").val().trim();
            if (!dni) {
                showSunatResult("Por favor ingrese un DNI", "danger");
                return;
            }

            if (dni.length !== 8) {
                showSunatResult("El DNI debe tener 8 dígitos", "danger");
                return;
            }

            consultarSunat("dni", dni);
        });

        // Función para consultar SUNAT
        function consultarSunat(tipo, numero) {
            showSunatLoading(true);
            hideSunatResult();

            $.ajax({
                url: "/api/sunat/" + tipo,
                method: "POST",
                data: {
                    [tipo]: numero,
                    _token: $('meta[name="csrf-token"]').attr("content"),
                },
                dataType: "json",
                success: function (response) {
                    showSunatLoading(false);

                    if (response.success) {
                        llenarFormularioConDatos(response.data, tipo);
                        showSunatResult(
                            "Datos obtenidos correctamente de " +
                                (tipo === "ruc" ? "SUNAT" : "RENIEC"),
                            "success"
                        );
                    } else {
                        showSunatResult(
                            "Error: " +
                                (response.message ||
                                    "No se pudieron obtener los datos"),
                            "danger"
                        );
                    }
                },
                error: function (xhr, status, error) {
                    showSunatLoading(false);
                    showSunatResult("Error de conexión: " + error, "danger");
                },
            });
        }

        // Función para llenar el formulario con los datos obtenidos
        function llenarFormularioConDatos(datos, tipo) {
            if (tipo === "ruc") {
                // Datos de empresa (RUC)
                if (datos.razon_social) {
                    $("#name").val(datos.razon_social);
                }
                if (datos.direccion) {
                    $("#shipping_address").val(datos.direccion);
                }
                if (datos.estado === "ACTIVO") {
                    $("#contact_status").val("active");
                }
            } else if (tipo === "dni") {
                // Datos de persona (DNI)
                var nombreCompleto = "";
                if (datos.nombres) {
                    nombreCompleto += datos.nombres;
                }
                if (datos.apellido_paterno) {
                    nombreCompleto += " " + datos.apellido_paterno;
                }
                if (datos.apellido_materno) {
                    nombreCompleto += " " + datos.apellido_materno;
                }
                if (nombreCompleto.trim()) {
                    $("#name").val(nombreCompleto.trim());
                }
                if (datos.estado === "ACTIVO") {
                    $("#contact_status").val("active");
                }
            }
        }

        // Función para mostrar loading
        function showSunatLoading(show) {
            if (show) {
                $("#sunat-loading").show();
                $("#consultar_ruc, #consultar_dni").prop("disabled", true);
            } else {
                $("#sunat-loading").hide();
                $("#consultar_ruc, #consultar_dni").prop("disabled", false);
            }
        }

        // Función para mostrar resultado
        function showSunatResult(message, type) {
            var alertClass = "alert-" + type;
            var resultHtml =
                '<div class="alert ' +
                alertClass +
                ' alert-dismissible fade show" role="alert">' +
                message +
                '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                "</div>";

            $("#sunat-result").html(resultHtml);
        }

        // Función para ocultar resultado
        function hideSunatResult() {
            $("#sunat-result").empty();
        }

        // Hacer funciones disponibles globalmente
        window.consultarSunat = consultarSunat;
        window.showSunatResult = showSunatResult;
        window.showSunatLoading = showSunatLoading;
        window.hideSunatResult = hideSunatResult;
    }

    // Inicializar cuando jQuery esté disponible
    waitForJQuery(initializeSunatIntegration);

    // También inicializar cuando el DOM esté listo (por si jQuery ya está disponible)
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            waitForJQuery(initializeSunatIntegration);
        });
    } else {
        waitForJQuery(initializeSunatIntegration);
    }
})();
