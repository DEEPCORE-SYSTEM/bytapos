/* Shared camera scanner for search and SKU fields. Domain actions are adapters. */
(function (window, document) {
    "use strict";

    var state = {
        input: null,
        searchGroup: null,
        session: 0,
        stream: null,
        animationFrame: null,
        html5Scanner: null,
        starting: false,
        scanning: false,
        processing: false,
        lastCode: "",
        lastCodeAt: 0,
        scanCount: 0,
        audioContext: null,
        successToast: null,
    };
    var elements = {};
    var detectionGate = new window.CameraScanGate(600);

    // Keyboard-wedge readers type a burst followed by Enter or Tab.
    // Leave ordinary typing, paste and existing values alone.
    var burst = null;
    document.addEventListener("keydown", function (event) {
        var input = event.target;
        if (!(input instanceof HTMLInputElement) || input.name !== "sku" || event.isComposing) return;
        if (event.key === "Shift") return;
        if (!burst || burst.input !== input || event.timeStamp - burst.last > 50) {
            burst = { input: input, text: "" };
        }
        burst.last = event.timeStamp;
        if (event.key.length === 1 && !event.ctrlKey && !event.metaKey) {
            burst.text += event.key;
            return;
        }
        if ((event.key === "Enter" || event.key === "Tab") && burst.text === input.value) {
            var sku = window.BarcodeSku.normalize(input.value);
            if (sku !== input.value) setInputValue(input, sku);
        }
        burst = null;
    }, true);

    function cacheElements() {
        elements.modal = document.getElementById("global_qr_scanner_modal");
        elements.inline = document.getElementById("pos_inline_scanner");
        if (!elements.modal || !elements.inline) return false;
        elements.body = elements.modal.querySelector(".modal-body");
        elements.footer = elements.modal.querySelector(".modal-footer");
        elements.video = document.getElementById("global_qr_scanner_video");
        elements.reader = document.getElementById("global_qr_reader");
        elements.loading = document.getElementById("global_qr_loading");
        elements.alert = document.getElementById("global_qr_scanner_alert");
        elements.retry = document.getElementById("global_qr_retry");
        elements.status = document.getElementById("global_qr_status");
        return Boolean(elements.video);
    }

    function inputDescriptor(input) {
        return [input.type, input.id, input.name, input.placeholder,
            input.getAttribute("aria-label"), input.getAttribute("data-search-field"), input.className]
            .filter(Boolean).join(" ").toLowerCase();
    }

    function isCandidate(input) {
        if (!(input instanceof HTMLInputElement) || input.dataset.qrScannerReady === "true") return false;
        if (input.dataset.cameraScanIgnore === "true" || input.readOnly) return false;
        if (input.type !== "text" && input.type !== "search") return false;
        if (input.closest("#global_qr_scanner_modal, .select2-container, .choices, .ts-wrapper")) return false;

        var group = input.closest(".input-group");
        if (group && group.querySelector(".camera-scan-trigger, .global-qr-input-button")) {
            input.dataset.qrScannerReady = "true";
            return false;
        }
        return /(search|buscar|busqueda|búsqueda|sku|barcode|codigo|código)/i.test(inputDescriptor(input));
    }

    function createButton(input) {
        input.dataset.qrScannerReady = "true";
        var button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-outline-secondary global-qr-input-button";
        button.title = "Escanear QR o código con la cámara";
        button.setAttribute("aria-label", button.title);
        button.innerHTML = '<i class="fas fa-camera" aria-hidden="true"></i>';
        button.addEventListener("click", function () { open(input); });

        var parent = input.parentElement;
        if (parent && parent.classList.contains("input-group")) {
            input.insertAdjacentElement("afterend", button);
            return;
        }
        var wrapper = document.createElement("div");
        wrapper.className = "input-group global-qr-input-wrap";
        input.insertAdjacentElement("beforebegin", wrapper);
        wrapper.appendChild(input);
        wrapper.appendChild(button);
    }

    function enhance(root) {
        var scope = root && root.querySelectorAll ? root : document;
        if (root instanceof HTMLInputElement && isCandidate(root)) createButton(root);
        scope.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (input) {
            if (isCandidate(input)) createButton(input);
        });
    }

    function inputForTrigger(button) {
        var group = button.closest(".input-group");
        var input = null;
        if (group) {
            input = group.querySelector('input[type="text"], input[type="search"]');
        }
        if (!input && button.dataset.cameraScanTarget) {
            input = document.querySelector(button.dataset.cameraScanTarget);
        }
        if (input && button.dataset.cameraScanHandler) {
            input.dataset.cameraScanHandler = button.dataset.cameraScanHandler;
        }
        return input;
    }

    function modal(method) {
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(elements.modal)[method]();
        } else if (window.jQuery && typeof window.jQuery(elements.modal).modal === "function") {
            window.jQuery(elements.modal).modal(method === "show" ? "show" : "hide");
        }
    }

    function closeInline() {
        if (!state.searchGroup) return;
        stop();
        elements.inline.classList.add("d-none");
        elements.footer.before(elements.body);
        elements.footer.prepend(elements.retry);
        elements.modal.after(elements.inline);
        state.searchGroup.classList.remove("d-none");
        state.searchGroup = null;
        state.input = null;
    }

    function open(input) {
        closeInline();
        prepareScanAudio();
        state.input = input;
        state.scanCount = 0;
        state.lastCode = "";
        state.lastCodeAt = 0;
        detectionGate.reset();
        setStatus("Enfoca un código QR o código de barras dentro del recuadro.", false);
        var group = input.closest(".input-group");
        if (group && input.dataset.cameraScanHandler === "pos" && window.matchMedia("(max-width: 991.98px)").matches) {
            input.blur();
            state.searchGroup = group;
            group.classList.add("d-none");
            group.after(elements.inline);
            elements.inline.prepend(elements.body);
            elements.inline.append(elements.retry);
            elements.inline.classList.remove("d-none");
            setStatus("Enfoca el código de barras", false);
            start();
            return;
        }
        modal("show");
    }

    function extractValue(rawValue) {
        var value = window.BarcodeSku.normalize(rawValue);
        if (!/^https?:\/\//i.test(value)) return value;
        try {
            var url = new URL(value);
            return url.searchParams.get("sku") || url.searchParams.get("barcode") ||
                url.searchParams.get("term") || url.pathname.split("/").filter(Boolean).pop() || value;
        } catch (error) {
            return value;
        }
    }

    function setInputValue(input, value) {
        var setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, "value");
        if (setter && setter.set) setter.set.call(input, value);
        else input.value = value;
        ["input", "change", "keyup"].forEach(function (name) {
            input.dispatchEvent(new Event(name, { bubbles: true }));
        });
        input.dispatchEvent(new CustomEvent("qr-scanned", { bubbles: true, detail: { value: value } }));
    }

    function setStatus(message, success) {
        if (!elements.status) return;
        elements.status.textContent = message;
        elements.status.className = "small text-center mt-3 " + (success ? "text-success fw-semibold" : "text-muted");
    }

    // Mobile browsers require audio activation during the camera button tap.
    function prepareScanAudio() {
        try {
            var AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            if (!state.audioContext || state.audioContext.state === "closed") {
                state.audioContext = new AudioContext();
            }
            if (state.audioContext.state !== "running") {
                state.audioContext.resume().catch(function () {});
            }
        } catch (error) {}
    }

    function playScanBeep() {
        try {
            var context = state.audioContext;
            if (!context || context.state !== "running") {
                var sound = document.getElementById("success-audio");
                if (sound) {
                    sound.currentTime = 0;
                    sound.play().catch(function () {});
                }
                return;
            }
            var now = context.currentTime;
            var oscillator = context.createOscillator();
            var gain = context.createGain();
            oscillator.frequency.setValueAtTime(1050, now);
            gain.gain.setValueAtTime(0, now);
            gain.gain.linearRampToValueAtTime(0.18, now + 0.008);
            gain.gain.setValueAtTime(0.18, now + 0.12);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(now);
            oscillator.stop(now + 0.18);
        } catch (error) {}
    }

    function notifySuccess(message) {
        playScanBeep();
        try { navigator.vibrate(55); } catch (error) {}
        if (!window.toastr) return;
        if (state.successToast) state.successToast.remove();
        state.successToast = window.toastr.success(message, null, {
            escapeHtml: true,
            preventDuplicates: false,
            closeOnHover: false,
            timeOut: state.searchGroup ? 1500 : 3000,
            showDuration: 100,
            hideDuration: 150,
            // The scanner already plays its own confirmation sound.
            onShown: null,
        });
    }

    function handlerFor(input) {
        var name = input && input.dataset.cameraScanHandler;
        return name && window.CameraScanHandlers ? window.CameraScanHandlers[name] : null;
    }

    async function processCode(value) {
        if (!value || !state.input || state.processing) return;
        var now = Date.now();
        if (value === state.lastCode && now - state.lastCodeAt < 500) return;
        state.lastCode = value;
        state.lastCodeAt = now;
        var session = state.session;
        state.processing = true;
        setStatus("Procesando: " + value, false);

        try {
            var handler = handlerFor(state.input);
            var result;
            if (typeof handler === "function") result = await handler({
                code: value,
                input: state.input,
                isActive: function () { return session === state.session; },
            });
            else {
                setInputValue(state.input, value);
                result = { keepOpen: false, message: "Código capturado" };
            }
            if (state.session !== session) return;
            state.scanCount += 1;
            var successMessage = (result && result.message) || (state.scanCount + " producto(s) escaneado(s)");
            setStatus(successMessage, true);
            notifySuccess(successMessage);
            if (!result || result.keepOpen !== true) {
                if (state.searchGroup) closeInline();
                else modal("hide");
            }
        } catch (error) {
            if (state.session !== session) return;
            setStatus(error && error.message ? error.message : "No se pudo procesar el código.", false);
            if (state.searchGroup) elements.status.className = "small text-danger";
            if (!state.searchGroup && window.toastr) window.toastr.error(elements.status.textContent);
        } finally {
            if (state.session === session) state.processing = false;
        }
    }

    function registerDetection(rawValue) {
        var value = extractValue(rawValue);
        if (!value) return;

        if (detectionGate.detect(value, state.processing)) processCode(value);
    }

    function registerEmptyFrame() {
        detectionGate.emptyFrame();
    }

    function showCameraError(error) {
        var message = "No se pudo iniciar la cámara.";
        if (!window.isSecureContext && location.hostname !== "localhost" && location.hostname !== "127.0.0.1") {
            message = "La cámara requiere una conexión HTTPS segura.";
        } else if (error && (error.name === "NotAllowedError" || error.name === "PermissionDeniedError")) {
            message = "El permiso de cámara fue denegado. Permítelo desde la barra del navegador y reintenta.";
        } else if (error && (error.name === "NotFoundError" || error.name === "DevicesNotFoundError")) {
            message = "No se encontró una cámara en este dispositivo.";
        } else if (error && error.message) message = error.message;
        elements.loading.classList.add("d-none");
        elements.alert.textContent = message;
        elements.alert.classList.remove("d-none");
        elements.retry.classList.remove("d-none");
        state.starting = false;
    }

    function loadFallback() {
        if (window.Html5Qrcode) return Promise.resolve();
        if (window.__html5QrcodePromise) return window.__html5QrcodePromise;
        var source = elements.modal.dataset.fallbackSrc;
        window.__html5QrcodePromise = new Promise(function (resolve, reject) {
            if (!source) return reject(new Error("No se encontró el lector QR local."));
            var script = document.createElement("script");
            script.src = source;
            script.async = true;
            script.onload = resolve;
            script.onerror = function () {
                script.remove();
                reject(new Error("No se pudo cargar el lector QR local."));
            };
            document.head.appendChild(script);
        });
        return window.__html5QrcodePromise;
    }

    async function startNative(session) {
        var portrait = window.matchMedia && window.matchMedia("(orientation: portrait)").matches;
        var videoConstraints = portrait ? {
            facingMode: { ideal: "environment" },
            width: { ideal: 720 },
            height: { ideal: 1280 },
            aspectRatio: { ideal: 0.5625 },
        } : {
            facingMode: { ideal: "environment" },
            width: { ideal: 1280 },
            height: { ideal: 720 },
            aspectRatio: { ideal: 1.7778 },
        };
        var stream = await navigator.mediaDevices.getUserMedia({
            video: videoConstraints,
            audio: false,
        });
        if (session !== state.session) {
            stream.getTracks().forEach(function (track) { track.stop(); });
            return;
        }
        state.stream = stream;
        elements.video.srcObject = stream;
        await elements.video.play();
        if (session !== state.session) return;
        elements.loading.classList.add("d-none");
        state.scanning = true;
        state.starting = false;
        var formats = ["qr_code", "ean_13", "ean_8", "code_128", "code_39", "upc_a", "upc_e", "data_matrix"];
        var detector;
        try { detector = new window.BarcodeDetector({ formats: formats }); }
        catch (error) { detector = new window.BarcodeDetector(); }
        // Only decode the central strip actually visible in the compact video.
        var canvas = state.searchGroup ? document.createElement("canvas") : null;
        function visibleFrame() {
            var video = elements.video;
            if (!canvas) return video;
            var ratio = video.clientWidth / video.clientHeight;
            var width = Math.min(video.videoWidth, Math.round(video.videoHeight * ratio));
            var height = Math.min(video.videoHeight, Math.round(video.videoWidth / ratio));
            if (canvas.width !== width) canvas.width = width;
            if (canvas.height !== height) canvas.height = height;
            canvas.getContext("2d").drawImage(video, (video.videoWidth - width) / 2,
                (video.videoHeight - height) / 2, width, height, 0, 0, width, height);
            return canvas;
        }
        async function detect() {
            if (!state.scanning || session !== state.session) return;
            try {
                var results = await detector.detect(visibleFrame());
                if (session !== state.session) return;
                if (results && results[0]) registerDetection(results[0].rawValue);
                else registerEmptyFrame();
            } catch (error) {}
            if (session === state.session) state.animationFrame = window.requestAnimationFrame(detect);
        }
        detect();
    }

    async function startFallback(session) {
        await loadFallback();
        if (session !== state.session) return;
        elements.video.classList.add("d-none");
        elements.reader.classList.remove("d-none");
        var mount = document.createElement("div");
        mount.id = "camera_reader_" + session;
        elements.reader.append(mount);
        var scanner = new window.Html5Qrcode(mount.id);
        var portrait = window.matchMedia && window.matchMedia("(orientation: portrait)").matches;
        var settings = {
            fps: 12,
            qrbox: portrait ? { width: 220, height: 260 } : { width: 220, height: 180 },
            aspectRatio: portrait ? 0.75 : 1.2,
        };
        if (state.searchGroup) {
            var previewHeight = elements.reader.clientHeight;
            settings.aspectRatio = elements.reader.clientWidth / previewHeight;
            settings.qrbox = function (width, height) {
                return { width: Math.floor(width * 0.88), height: Math.max(50, Math.floor(Math.min(height, previewHeight) * 0.8)) };
            };
        }
        await scanner.start({ facingMode: "environment" }, settings, function (value) {
            if (session === state.session) registerDetection(value);
        }, function () {
            if (session === state.session) registerEmptyFrame();
        });
        if (session !== state.session) {
            await scanner.stop();
            return;
        }
        state.html5Scanner = scanner;
        elements.loading.classList.add("d-none");
        state.scanning = true;
        state.starting = false;
    }

    async function start() {
        if (state.starting || state.scanning) return;
        var session = ++state.session;
        state.starting = true;
        elements.alert.classList.add("d-none");
        elements.retry.classList.add("d-none");
        elements.loading.classList.remove("d-none");
        elements.video.classList.remove("d-none");
        elements.reader.classList.add("d-none");
        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) throw new Error("Este navegador no permite usar la cámara.");
            if ("BarcodeDetector" in window) await startNative(session);
            else await startFallback(session);
        } catch (error) {
            if (session !== state.session) return;
            stop();
            showCameraError(error);
        }
    }

    function stop() {
        state.session++;
        state.scanning = false;
        state.starting = false;
        state.processing = false;
        detectionGate.reset();
        if (state.animationFrame) window.cancelAnimationFrame(state.animationFrame);
        state.animationFrame = null;
        if (state.stream) state.stream.getTracks().forEach(function (track) { track.stop(); });
        state.stream = null;
        elements.video.srcObject = null;
        if (state.html5Scanner) {
            try {
                var result = state.html5Scanner.stop();
                if (result && result.catch) result.catch(function () {});
            } catch (error) {}
        }
        state.html5Scanner = null;
        elements.reader.innerHTML = "";
    }

    function initialize() {
        if (!cacheElements()) return;
        elements.inline.querySelector(".pos-scan-keyboard").addEventListener("click", function () {
            var input = state.input;
            closeInline();
            if (input) input.focus();
        });
        window.addEventListener("pagehide", closeInline);
        document.addEventListener("show.bs.modal", closeInline);
        document.addEventListener("visibilitychange", function () {
            if (document.hidden) closeInline();
        });
        document.addEventListener("reset", function (event) {
            if (state.searchGroup && event.target === state.input.form) closeInline();
        });
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") closeInline();
        });
        elements.modal.addEventListener("shown.bs.modal", start);
        elements.modal.addEventListener("hidden.bs.modal", function () { stop(); if (state.input) state.input.focus(); });
        elements.retry.addEventListener("click", function () { stop(); start(); });
        document.addEventListener("click", function (event) {
            var trigger = event.target.closest(".camera-scan-trigger");
            if (!trigger) return;
            event.preventDefault();
            var input = inputForTrigger(trigger);
            if (input) open(input);
        });
        enhance(document);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === Node.ELEMENT_NODE) enhance(node);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", initialize);
    else initialize();
})(window, document);
