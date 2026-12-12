/* Bootstrap 5 initialization for dynamic content. */
(function () {
    "use strict";

    function normalizeNullableAttribute(element, name, ensurePresent) {
        if (!element.hasAttribute(name) && !ensurePresent) return;

        const value = element.getAttribute(name);
        if (
            value === null ||
            value.trim().toLowerCase() === "null" ||
            value.trim().toLowerCase() === "undefined"
        ) {
            element.setAttribute(name, "");
        }
    }

    function normalizePlacement(value) {
        if (!value) return "auto";
        const trimmed = value.trim().toLowerCase();
        if (trimmed.startsWith("auto ") || trimmed.startsWith("auto-")) {
            const side = trimmed.replace(/^auto[\s-]+/, "").trim();
            if (["top", "bottom", "left", "right"].includes(side)) {
                return side;
            }
            return "auto";
        }
        return trimmed;
    }

    function upgradeElement(element) {
        if (!(element instanceof Element)) return;

        // Normalize placement so Popper 2 / Bootstrap 5 never receives invalid "auto bottom", etc.
        if (element.hasAttribute("data-bs-placement")) {
            element.setAttribute(
                "data-bs-placement",
                normalizePlacement(element.getAttribute("data-bs-placement"))
            );
        }
        if (element.getAttribute("data-bs-toggle") === "popover") {
            if (!element.hasAttribute("data-bs-container")) {
                element.setAttribute("data-bs-container", "body");
            }
            if (!element.hasAttribute("data-bs-html")) {
                element.setAttribute("data-bs-html", "true");
            }

            // Bootstrap 5.3 rejects null for both options. Legacy markup often
            // omits these attributes or renders a nullable translation.
            normalizeNullableAttribute(element, "data-bs-title", true);
            normalizeNullableAttribute(element, "data-bs-content", true);
        }

        // Legacy templates can render nullable translated titles as "null".
        normalizeNullableAttribute(element, "data-bs-title");
    }

    function configureBootstrapDefaults() {
        if (!window.bootstrap) return;
        if (window.bootstrap.Popover && window.bootstrap.Popover.Default) {
            window.bootstrap.Popover.Default.sanitize = false;
            window.bootstrap.Popover.Default.container = "body";
        }
        if (window.bootstrap.Tooltip && window.bootstrap.Tooltip.Default) {
            window.bootstrap.Tooltip.Default.container = "body";
        }
    }

    function initTooltipsAndPopovers(root) {
        if (!window.bootstrap) return;
        const container = root instanceof Element || root instanceof Document ? root : document;

        // Tooltips
        container.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            upgradeElement(el);
            if (!window.bootstrap.Tooltip.getInstance(el)) {
                window.bootstrap.Tooltip.getOrCreateInstance(el, {
                    container: "body"
                });
            }
        });

        // Popovers
        container.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
            upgradeElement(el);
            if (!window.bootstrap.Popover.getInstance(el)) {
                const isHover = el.getAttribute("data-bs-trigger") === "hover" ||
                    (!el.classList.contains("popover-default") && !el.hasAttribute("data-bs-trigger"));

                window.bootstrap.Popover.getOrCreateInstance(el, {
                    trigger: isHover ? "hover focus" : (el.getAttribute("data-bs-trigger") || "click"),
                    html: true,
                    sanitize: false,
                    container: "body",
                    title: function () {
                        return el.getAttribute("data-bs-title") || el.getAttribute("title") || "";
                    },
                    content: function () {
                        return el.getAttribute("data-bs-content") || "";
                    }
                });
            }
        });
    }

    function resolveElements(target) {
        if (!target) return [];
        if (typeof target === "string") {
            return Array.from(document.querySelectorAll(target));
        }
        if (target.jquery) {
            return target.toArray();
        }
        if (target instanceof Element) {
            return [target];
        }
        if (typeof target.length === "number") {
            return Array.from(target).filter(function (item) {
                return item instanceof Element;
            });
        }
        return [];
    }

    function modalElement(element) {
        if (element.classList.contains("modal")) return element;
        return element.querySelector(".modal") || element;
    }

    window.showBootstrapModal = function (target) {
        if (!window.bootstrap || !window.bootstrap.Modal) return target;
        resolveElements(target).forEach(function (element) {
            window.bootstrap.Modal.getOrCreateInstance(modalElement(element)).show();
        });
        return target;
    };

    window.hideBootstrapModal = function (target) {
        if (!window.bootstrap || !window.bootstrap.Modal) return target;
        resolveElements(target).forEach(function (element) {
            var modal = modalElement(element);
            var instance = window.bootstrap.Modal.getInstance(modal);
            if (instance) instance.hide();
        });
        return target;
    };

    function upgradeTree(root) {
        if (root instanceof Element) upgradeElement(root);
        if (!root.querySelectorAll) return;

        root.querySelectorAll(
            '[data-bs-toggle="tooltip"], [data-bs-toggle="popover"]'
        ).forEach(upgradeElement);
    }

    configureBootstrapDefaults();
    upgradeTree(document);

    new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    upgradeTree(node);
                    initTooltipsAndPopovers(node);
                }
            });
        });
    }).observe(document.documentElement, { childList: true, subtree: true });

    document.addEventListener("DOMContentLoaded", function () {
        configureBootstrapDefaults();
        upgradeTree(document);
        initTooltipsAndPopovers(document);
    });

    // jQuery integration for tabs and dynamically loaded Bootstrap content.
    if (typeof window.jQuery !== "undefined") {
        // Set default Select2 width to 100% to match form inputs
        if ($.fn && $.fn.select2 && $.fn.select2.defaults && typeof $.fn.select2.defaults.set === "function") {
            try {
                $.fn.select2.defaults.set("width", "100%");
            } catch (e) {}
        }

        $(function () {
            // Re-initialize tooltips and popovers on AJAX, modal open, and datatable redrawn
            $(document).ajaxComplete(function () {
                initTooltipsAndPopovers(document);
            });

            $(document).on("shown.bs.modal", function (e) {
                initTooltipsAndPopovers(e.target);
            });

            $(document).on("draw.dt", function (e) {
                initTooltipsAndPopovers(e.target);
            });

            // Cleanup any stray popovers or tooltips when modal closes
            $(document).on("hidden.bs.modal", function () {
                $(".popover").remove();
                $(".tooltip").remove();
            });
        });
    }
})();

/*
 * bootstrap-datetimepicker (Eonasdan v4) fue hecho para Bootstrap 3: alterna los
 * paneles de fecha/hora con la clase "in". En Bootstrap 5 la clase es "show", así
 * que el panel de fecha quedaba oculto. Dentro del widget, show/hide solo alternan "in"
 * (la regla CSS .bootstrap-datetimepicker-widget .collapse.in lo hace visible).
 * Se aplica en document.ready porque Bootstrap 5 registra $.fn.collapse en DOMContentLoaded.
 */
(function ($) {
    "use strict";
    if (!$) return;

    $(function () {
        var original = $.fn.collapse;
        if (!original || original.__dtpPatched) return;

        var patched = function (action) {
            var inPicker = this.closest(".bootstrap-datetimepicker-widget").length > 0;
            if (inPicker && (action === "show" || action === "hide")) {
                return this.toggleClass("in", action === "show");
            }
            return original.apply(this, arguments);
        };
        $.extend(patched, original);
        patched.__dtpPatched = true;
        $.fn.collapse = patched;
    });
})(window.jQuery);
