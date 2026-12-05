// Utilidades de UI usando librerías reales
window.UIUtils = {
    initChoices: async function () {
        const selects = [...document.querySelectorAll(
            'select[multiple]:not([data-native-select], [data-dynamic-options], .select2, ' +
            '[data-select2-id], .select2-hidden-accessible, [data-choices-initialized])'
        )].filter(select => !select.closest('[data-skip-choices], .modal, .dataTables_wrapper'));

        if (!selects.length) {
            return;
        }

        if (typeof Choices === "undefined") {
            await window.loadUiLibrary?.("choices");
        }
        if (typeof Choices === "undefined") {
            return;
        }

        for (const select of selects) {
            new Choices(select, { searchEnabled: false, itemSelectText: "" });
            select.setAttribute("data-choices-initialized", "true");
        }
    },

    // Inicializar Ladda - botones con loading
    initLaddaButtons: function () {
        if (typeof Ladda !== "undefined") {
            document
                .querySelectorAll("button[data-loading]")
                .forEach(function (button) {
                    const ladda = Ladda.create(button);
                    button.addEventListener("click", function () {
                        ladda.start();
                        // Simular carga por 2 segundos
                        setTimeout(function () {
                            ladda.stop();
                        }, 2000);
                    });
                });
        }
    },

    // Inicializar jkanban - tablero kanban
    initKanban: function () {
        if (typeof jKanban !== "undefined") {
            document
                .querySelectorAll(".kanban-board")
                .forEach(function (board) {
                    const kanban = jKanban.attach(board, {
                        boards: [
                            {
                                id: "todo",
                                title: "Por Hacer",
                                item: [],
                            },
                            {
                                id: "doing",
                                title: "En Progreso",
                                item: [],
                            },
                            {
                                id: "done",
                                title: "Completado",
                                item: [],
                            },
                        ],
                    });
                });
        }
    },

    // Inicializar SimpleBar - scroll personalizado
    initScrollbars: async function () {
        if (
            typeof SimpleBar === "undefined" &&
            document.querySelector(".custom-scrollbar") &&
            typeof window.loadUiLibrary === "function"
        ) {
            await window.loadUiLibrary("simplebar");
        }

        if (typeof SimpleBar !== "undefined") {
            document
                .querySelectorAll(".custom-scrollbar")
                .forEach(function (element) {
                    new SimpleBar(element);
                });
        }
    },

    // Inicializar PatternLock - patrón de desbloqueo
    initPatternLock: function () {
        if (typeof PatternLock !== "undefined") {
            document
                .querySelectorAll(".pattern-lock")
                .forEach(function (element) {
                    const patternLock = new PatternLock(element, {
                        onPattern: function (pattern) {
                            console.log("Patrón dibujado:", pattern);
                        },
                    });
                });
        }
    },

    // Inicializar Tagify - etiquetas
    initTagify: function () {
        if (typeof Tagify !== "undefined") {
            document
                .querySelectorAll(".tagify-input")
                .forEach(function (input) {
                    new Tagify(input, {
                        placeholder: "Escribe y presiona Enter...",
                        dropdown: {
                            enabled: 0,
                        },
                    });
                });
        }
    },

    // Inicializar AOS - animaciones
    initAnimations: async function () {
        if (
            typeof AOS === "undefined" &&
            document.querySelector("[data-aos]") &&
            typeof window.loadUiLibrary === "function"
        ) {
            await window.loadUiLibrary("aos");
        }

        if (typeof AOS !== "undefined") {
            AOS.init({
                duration: 800,
                easing: "ease-in-out",
                once: true,
            });
        }
    },

    // Inicializar todas las utilidades
    init: async function () {
        // Esperar a que Select2 se inicialice primero
        setTimeout(() => {
            void this.initChoices();
        }, 500);
        this.initLaddaButtons();
        this.initKanban();
        await this.initScrollbars();
        this.initPatternLock();
        this.initTagify();
        await this.initAnimations();
    },
};

// Inicializar cuando se carga la página
document.addEventListener("DOMContentLoaded", function () {
    void window.UIUtils.init();
});
