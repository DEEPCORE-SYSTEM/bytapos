/* Capture a product photo and pass it through the existing Laravel file input. */
(function (window, document) {
    "use strict";

    var stream = null;
    var targetInput = null;
    var elements = {};

    function modal(method) {
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(elements.modal)[method]();
        } else if (window.jQuery && typeof window.jQuery(elements.modal).modal === "function") {
            window.jQuery(elements.modal).modal(method === "show" ? "show" : "hide");
        }
    }

    function stopCamera() {
        if (stream) stream.getTracks().forEach(function (track) { track.stop(); });
        stream = null;
        elements.video.srcObject = null;
        elements.capture.disabled = true;
    }

    function showError(error) {
        var message = "No se pudo acceder a la cámara.";
        if (!window.isSecureContext && location.hostname !== "localhost" && location.hostname !== "127.0.0.1") {
            message = "La cámara requiere una conexión HTTPS segura.";
        } else if (error && (error.name === "NotAllowedError" || error.name === "PermissionDeniedError")) {
            message = "El permiso de cámara fue denegado. Permítelo desde la barra del navegador.";
        } else if (error && error.message) message = error.message;
        elements.loading.classList.add("d-none");
        elements.alert.textContent = message;
        elements.alert.classList.remove("d-none");
        elements.retry.classList.remove("d-none");
    }

    async function startCamera() {
        stopCamera();
        elements.alert.classList.add("d-none");
        elements.retry.classList.add("d-none");
        elements.loading.classList.remove("d-none");
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: "environment" },
                    width: { ideal: 1080 },
                    height: { ideal: 1080 },
                    aspectRatio: { ideal: 1 },
                },
                audio: false,
            });
            elements.video.srcObject = stream;
            await elements.video.play();
            elements.loading.classList.add("d-none");
            elements.capture.disabled = false;
        } catch (error) {
            stopCamera();
            showError(error);
        }
    }

    function capturedFile(blob) {
        return new File([blob], "producto-" + Date.now() + ".jpg", { type: "image/jpeg" });
    }

    function assignFile(file) {
        var transfer = new DataTransfer();
        transfer.items.add(file);
        targetInput.files = transfer.files;
        targetInput.dispatchEvent(new Event("change", { bubbles: true }));
    }

    function capturePhoto() {
        if (!targetInput || elements.video.readyState < 2) return;
        var sourceWidth = elements.video.videoWidth;
        var sourceHeight = elements.video.videoHeight;
        var cropSize = Math.min(sourceWidth, sourceHeight);
        var sourceX = Math.floor((sourceWidth - cropSize) / 2);
        var sourceY = Math.floor((sourceHeight - cropSize) / 2);
        var outputSize = Math.min(cropSize, 1200);

        elements.canvas.width = outputSize;
        elements.canvas.height = outputSize;
        elements.canvas.getContext("2d").drawImage(
            elements.video, sourceX, sourceY, cropSize, cropSize, 0, 0, outputSize, outputSize
        );
        elements.canvas.toBlob(function (blob) {
            if (!blob) return;
            assignFile(capturedFile(blob));
            if (window.toastr) window.toastr.success("Foto del producto capturada");
            modal("hide");
        }, "image/jpeg", 0.88);
    }

    function initialize() {
        elements.modal = document.getElementById("product_image_camera_modal");
        if (!elements.modal) return;
        elements.video = document.getElementById("product_image_camera_video");
        elements.canvas = document.getElementById("product_image_camera_canvas");
        elements.loading = document.getElementById("product_image_camera_loading");
        elements.alert = document.getElementById("product_image_camera_alert");
        elements.retry = document.getElementById("product_image_camera_retry");
        elements.capture = document.getElementById("product_image_camera_capture");

        document.addEventListener("click", function (event) {
            var button = event.target.closest(".product-image-camera-button");
            if (!button) return;
            targetInput = document.querySelector(button.dataset.cameraTarget);
            if (targetInput) modal("show");
        });
        elements.modal.addEventListener("shown.bs.modal", startCamera);
        elements.modal.addEventListener("hidden.bs.modal", stopCamera);
        elements.retry.addEventListener("click", startCamera);
        elements.capture.addEventListener("click", capturePhoto);
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", initialize);
    else initialize();
})(window, document);
