(function () {
    "use strict";

    var steps = [
        ["#tour_step1", "tour_step1_title", "tour_step1_content"],
        ["#tour_step2", "tour_step2_title", "tour_step2_content"],
        ["#tour_step3", "tour_step3_title", "tour_step3_content_modified"],
        ["#tour_step4", "tour_step4_title", "tour_step4_content"],
        ["#tour_step5", "tour_step5_title", "tour_step5_content_modified"],
        ["#tour_step6", "tour_step6_title", "tour_step6_content"],
        ["#tour_step7", "tour_step7_title", "tour_step7_content"],
        ["#tour_step8", "tour_step8_title", "tour_step8_content"],
    ];
    var availableSteps = [];
    var currentIndex = 0;
    var activePopover = null;
    var activeElement = null;
    var showTimer = null;

    function escapeHtml(value) {
        var wrapper = document.createElement("div");
        wrapper.textContent = value || "";
        return wrapper.innerHTML;
    }

    function disposePopover() {
        if (showTimer) {
            window.clearTimeout(showTimer);
            showTimer = null;
        }

        if (activePopover) {
            activePopover.dispose();
            activePopover = null;
        }

        if (activeElement) {
            var existingPopover = window.bootstrap.Popover.getInstance(activeElement);
            if (existingPopover) {
                existingPopover.dispose();
            }

            activeElement.classList.remove("tour-active-element");
            activeElement = null;
        }
    }

    function setTourShown() {
        try {
            if (window.sessionStorage) {
                window.sessionStorage.setItem("bytapos_app_tour_shown", "true");
            }
        } catch (_) {}

        try {
            window.SystemConsent?.setPreference("bytapos_app_tour_shown", "true");
        } catch (error) {
            console.warn("Unable to persist help tour state", error);
        }

        try {
            if (window.localStorage) {
                window.localStorage.setItem("bytapos_app_tour_shown", "true");
            }
        } catch (_) {}
    }

    function wasTourShown() {
        try {
            if (window.sessionStorage && window.sessionStorage.getItem("bytapos_app_tour_shown") === "true") {
                return true;
            }
        } catch (_) {}

        try {
            if (window.SystemConsent?.getPreference("bytapos_app_tour_shown") === "true") {
                return true;
            }
        } catch (_) {}

        try {
            if (window.localStorage && window.localStorage.getItem("bytapos_app_tour_shown") === "true") {
                return true;
            }
        } catch (_) {}

        return false;
    }

    function isInitialEntryPage() {
        try {
            var path = (window.location && window.location.pathname)
                ? window.location.pathname.replace(/\/+$/, "")
                : "";
            return (
                path === "" ||
                path === "/home" ||
                path.endsWith("/home") ||
                Boolean(document.querySelector("#dashboard_date_filter"))
            );
        } catch (_) {
            return false;
        }
    }

    function finishTour() {
        disposePopover();
        setTourShown();
    }

    function navigationHtml() {
        var lang = window.LANG || {};
        var previousDisabled = currentIndex === 0 ? " disabled" : "";
        var isLast = currentIndex === availableSteps.length - 1;
        var nextLabel =
            isLast
                ? (lang.end_tour || "Fin de la gira")
                : (lang.next || "Siguiente");
        var nextAction = isLast ? "end" : "next";
        var cancelLabel = lang.cancel || "Cerrar";

        return (
            '<div class="d-flex justify-content-between align-items-center gap-2 mt-3">' +
            '<div>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm me-1" data-tour-action="prev"' +
            previousDisabled +
            ">" +
            escapeHtml(lang.prev || "Anterior") +
            "</button>" +
            '<button type="button" class="btn btn-primary btn-sm" data-tour-action="' +
            nextAction +
            '">' +
            escapeHtml(nextLabel) +
            "</button>" +
            "</div>" +
            (!isLast
                ? '<button type="button" class="btn btn-link btn-sm text-muted p-0 text-decoration-none" data-tour-action="end">' +
                  escapeHtml(cancelLabel) +
                  "</button>"
                : "") +
            "</div>"
        );
    }

    function showStep(index) {
        if (!availableSteps.length || index < 0 || index >= availableSteps.length) {
            finishTour();
            return;
        }

        disposePopover();
        currentIndex = index;

        var step = availableSteps[index];
        activeElement = step.element;
        activeElement.classList.add("tour-active-element");
        activeElement.scrollIntoView({ behavior: "smooth", block: "center" });

        showTimer = window.setTimeout(function () {
            showTimer = null;

            if (!activeElement || activeElement !== step.element) {
                return;
            }

            try {
                var existingTooltip = window.bootstrap.Tooltip
                    ? window.bootstrap.Tooltip.getInstance(step.element)
                    : null;
                var existingPopover = window.bootstrap.Popover.getInstance(step.element);

                if (existingTooltip) {
                    existingTooltip.dispose();
                }
                if (existingPopover) {
                    existingPopover.dispose();
                }

                activePopover = window.bootstrap.Popover.getOrCreateInstance(
                    step.element,
                    {
                        container: "body",
                        content: String(step.content || "") + navigationHtml(),
                        customClass: "tour-popover",
                        html: true,
                        placement: "auto",
                        sanitize: false,
                        title: String(step.title || ""),
                        trigger: "manual",
                    },
                );
                activePopover.show();
            } catch (error) {
                console.error("Unable to show help tour step", error);
                finishTour();
            }
        }, 250);
    }

    function startTour() {
        if (!window.bootstrap || !window.bootstrap.Popover) {
            console.error("Bootstrap Popover is not available for the help tour");
            return;
        }

        setTourShown();

        availableSteps = steps
            .map(function (step) {
                var lang = window.LANG || {};
                return {
                    element: document.querySelector(step[0]),
                    title: lang[step[1]] || step[1],
                    content: lang[step[2]] || step[2],
                };
            })
            .filter(function (step) {
                return step.element !== null;
            });

        if (!availableSteps.length) {
            return;
        }

        showStep(0);
    }

    document.addEventListener("click", function (event) {
        var startButton = event.target.closest("#start_tour");
        if (startButton) {
            event.preventDefault();
            startTour();
            return;
        }

        var actionButton = event.target.closest("[data-tour-action]");
        if (!actionButton) {
            return;
        }

        event.preventDefault();
        var action = actionButton.dataset.tourAction;
        if (action === "prev") {
            showStep(currentIndex - 1);
        } else if (action === "next") {
            showStep(currentIndex + 1);
        } else {
            finishTour();
        }
    });

    document.addEventListener("DOMContentLoaded", function () {
        if (
            document.querySelector("#start_tour") &&
            isInitialEntryPage() &&
            !wasTourShown()
        ) {
            window.setTimeout(startTour, 600);
        }
    });

    window.addEventListener("system:cookie-consent", function (event) {
        if (event.detail && event.detail.preferences && wasTourShown()) {
            try {
                window.SystemConsent?.setPreference("bytapos_app_tour_shown", "true");
            } catch (_) {}
        }
    });

    window.addEventListener("beforeunload", function () {
        if (activePopover) {
            disposePopover();
        }
    });
})();
