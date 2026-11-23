// Utilidades de UI usando librerías reales
window.UIUtils = {
    hasChoicesCandidate: function () {
        return Array.from(document.querySelectorAll("select")).some(function (
            select
        ) {
            return (
                !select.hasAttribute("data-choices-initialized") &&
                !select.hasAttribute("data-dynamic-options") &&
                !select.classList.contains("select2") &&
                !select.hasAttribute("data-select2-id") &&
                !select.classList.contains("select2-hidden-accessible") &&
                !select.closest("[data-skip-choices]") &&
                !select.closest(".modal") &&
                !select.closest(".dataTables_wrapper")
            );
        });
    },

    // Inicializar checkboxes y radio buttons estilizados usando Choices.js
    initCheckboxes: async function () {
        if (
            typeof Choices === "undefined" &&
            this.hasChoicesCandidate() &&
            typeof window.loadUiLibrary === "function"
        ) {
            await window.loadUiLibrary("choices");
        }

        if (typeof Choices !== "undefined") {
            // Inicializar Choices.js solo para select elements específicos
            document.querySelectorAll("select").forEach(function (select) {
                // Excluir elementos que ya tienen Select2 o que podrían necesitarlo
                if (
                    !select.hasAttribute("data-choices-initialized") &&
                    !select.hasAttribute("data-dynamic-options") &&
                    !select.classList.contains("select2") &&
                    !select.hasAttribute("data-select2-id") &&
                    !select.classList.contains("select2-hidden-accessible") &&
                    !select.hasAttribute("data-select2-id") &&
                    !select.closest("[data-skip-choices]") &&
                    !select.closest(".modal") && // Excluir elementos en modales
                    !select.closest(".dataTables_wrapper") // Excluir elementos en DataTables
                ) {
                    new Choices(select, {
                        searchEnabled: false,
                        itemSelectText: "",
                        classNames: {
                            containerOuter: "choices",
                            containerInner: "choices__inner",
                            input: "choices__input",
                            inputCloned: "choices__input--cloned",
                            list: "choices__list",
                            listItems: "choices__list--multiple",
                            listSingle: "choices__list--single",
                            listDropdown: "choices__list--dropdown",
                            item: "choices__item",
                            itemSelectable: "choices__item--selectable",
                            itemDisabled: "choices__item--disabled",
                            itemChoice: "choices__item--choice",
                            placeholder: "choices__placeholder",
                            group: "choices__group",
                            groupHeading: "choices__heading",
                            button: "choices__button",
                            activeState: "is-active",
                            focusState: "is-focused",
                            openState: "is-open",
                            disabledState: "is-disabled",
                            highlightedState: "is-highlighted",
                            selectedState: "is-selected",
                            flippedState: "is-flipped",
                            loadingState: "is-loading",
                            noResults: "has-no-results",
                            noChoices: "has-no-choices",
                        },
                    });
                    select.setAttribute("data-choices-initialized", "true");
                }
            });
        }

        // Fallback para checkboxes y radio buttons usando CSS puro
        if (typeof $ !== "undefined") {
            $('input[type="checkbox"], input[type="radio"]').each(function () {
                if (!$(this).hasClass("form-check-input")) {
                    $(this).addClass("form-check-input");
                }
            });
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
            void this.initCheckboxes();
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
