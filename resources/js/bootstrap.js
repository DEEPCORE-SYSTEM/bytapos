import _ from "lodash";
window._ = _;

/**
 * Reuse vendor-provided globals first so Vite doesn't duplicate the same
 * libraries inside init.js. Fall back to dynamic imports only when needed.
 */

let jqueryPromise;
let momentPromise;

async function loadJQueryFallback() {
    if (window.$ && window.jQuery) {
        return window.jQuery;
    }

    if (!jqueryPromise) {
        jqueryPromise = import("jquery").then(({ default: importedJQuery }) => {
            window.$ = window.$ || importedJQuery;
            window.jQuery = window.jQuery || importedJQuery;

            return window.jQuery;
        });
    }

    return jqueryPromise;
}

const existingGlobalJQuery = window.$ || window.jQuery;

if (existingGlobalJQuery) {
    window.$ = window.$ || existingGlobalJQuery;
    window.jQuery = window.jQuery || existingGlobalJQuery;
} else {
    void loadJQueryFallback();
}

window.loadJQuery = loadJQueryFallback;

try {
} catch (e) {}

async function loadMomentFallback() {
    if (window.moment) {
        return window.moment;
    }

    if (!momentPromise) {
        momentPromise = Promise.all([
            import("moment"),
            import("moment-timezone/builds/moment-timezone-with-data.min.js"),
        ]).then(([{ default: importedMoment }]) => {
            window.moment = importedMoment;

            return importedMoment;
        });
    }

    return momentPromise;
}

if (!window.moment) {
    void loadMomentFallback();
}

window.loadMoment = loadMomentFallback;

let highchartsPromise;
let highchartsMapPromise;

async function loadHighcharts(options = {}) {
    const { map = false } = options;

    if (window.Highcharts && (!map || typeof window.Highcharts.Map !== "undefined")) {
        return window.Highcharts;
    }

    if (map) {
        if (!highchartsMapPromise) {
            highchartsMapPromise = loadHighcharts().then(async (Highcharts) => {
                if (typeof Highcharts.Map !== "undefined") {
                    return Highcharts;
                }

                const { default: mapModule } = await import("highcharts/modules/map");
                mapModule(Highcharts);

                return Highcharts;
            });
        }

        return highchartsMapPromise;
    }

    if (!highchartsPromise) {
        highchartsPromise = Promise.all([
            import("highcharts"),
            import("highcharts/modules/exporting"),
            import("highcharts/modules/accessibility"),
        ]).then(
            ([{ default: Highcharts }, { default: exporting }, { default: accessibility }]) => {
                exporting(Highcharts);
                accessibility(Highcharts);
                window.Highcharts = Highcharts;

                return Highcharts;
            }
        );
    }

    return highchartsPromise;
}

window.loadHighcharts = loadHighcharts;

const uiLibraryLoaders = {
    choices: async () => {
        if (window.Choices) {
            return window.Choices;
        }

        const { default: Choices } = await import("choices.js");
        window.Choices = Choices;

        return Choices;
    },
    sweetalert2: async () => {
        if (window.Swal) {
            return window.Swal;
        }

        const { default: Swal } = await import("sweetalert2");
        window.Swal = Swal;

        return Swal;
    },
    notyf: async () => {
        if (window.Notyf) {
            return window.Notyf;
        }

        const { Notyf } = await import("notyf");
        window.Notyf = Notyf;

        return Notyf;
    },
    simplebar: async () => {
        if (window.SimpleBar) {
            return window.SimpleBar;
        }

        const { default: SimpleBar } = await import("simplebar");
        window.SimpleBar = SimpleBar;

        return SimpleBar;
    },
    overlayscrollbars: async () => {
        if (window.OverlayScrollbars) {
            return window.OverlayScrollbars;
        }

        const { OverlayScrollbars } = await import("overlayscrollbars");
        window.OverlayScrollbars = OverlayScrollbars;

        return OverlayScrollbars;
    },
    aos: async () => {
        if (window.AOS) {
            return window.AOS;
        }

        const { default: AOS } = await import("aos");
        window.AOS = AOS;

        return AOS;
    },
    screenfull: async () => {
        if (window.screenfull) {
            return window.screenfull;
        }

        const { default: screenfull } = await import("screenfull");
        window.screenfull = screenfull;

        return screenfull;
    },
    dragula: async () => {
        if (window.dragula) {
            return window.dragula;
        }

        const { default: dragula } = await import("dragula");
        window.dragula = dragula;

        return dragula;
    },
};
const uiLibraryPromises = {};

async function loadUiLibrary(name) {
    const loader = uiLibraryLoaders[name];

    if (!loader) {
        throw new Error(`Unknown UI library requested: ${name}`);
    }

    if (!uiLibraryPromises[name]) {
        uiLibraryPromises[name] = loader();
    }

    return uiLibraryPromises[name];
}

window.loadUiLibrary = loadUiLibrary;

import PatternLock from "patternlock/dist/patternlock.min.js";
window.PatternLock = PatternLock;

import Tagify from "@yaireo/tagify/dist/tagify.min.js";
window.Tagify = Tagify;

import * as Ladda from "ladda/js/ladda.js";
window.Ladda = Ladda;

import "./ui-utils.js";

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from "axios";
window.axios = axios;

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

/**
 * Next we will register the CSRF Token as a common header with Axios so that
 * all outgoing HTTP requests automatically have it attached. This is just
 * a simple convenience so we don't have to attach every token manually.
 */

function setupCsrfToken() {
    let token = document.head.querySelector('meta[name="csrf-token"]');

    if (token) {
        window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
    } else {
        console.error(
            "CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token"
        );
    }
}

// Setup CSRF token immediately if DOM is ready, or wait for it
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupCsrfToken);
} else {
    setupCsrfToken();
}

async function loadTinymceFallback() {
    if (typeof window.tinymce !== "undefined") {
        if (!window.tinymce.baseURL) {
            window.tinymce.baseURL = "https://cdn.jsdelivr.net/npm/tinymce@8.10.1";
        }

        return window.tinymce;
    }

    const [{ default: tinymce }] = await Promise.all([
        import("tinymce/tinymce"),
        import("tinymce/themes/silver"),
        import("tinymce/plugins/advlist"),
        import("tinymce/plugins/autolink"),
        import("tinymce/plugins/lists"),
        import("tinymce/plugins/link"),
        import("tinymce/plugins/image"),
        import("tinymce/plugins/charmap"),
        import("tinymce/plugins/preview"),
        import("tinymce/plugins/anchor"),
        import("tinymce/plugins/searchreplace"),
        import("tinymce/plugins/visualblocks"),
        import("tinymce/plugins/code"),
        import("tinymce/plugins/fullscreen"),
        import("tinymce/plugins/insertdatetime"),
        import("tinymce/plugins/media"),
        import("tinymce/plugins/table"),
        import("tinymce/plugins/help"),
        import("tinymce/plugins/wordcount"),
    ]);

    tinymce.baseURL = "https://cdn.jsdelivr.net/npm/tinymce@8.10.1";
    window.tinymce = tinymce;

    return tinymce;
}

window.loadTinymce = loadTinymceFallback;

if (
    typeof window.tinymce === "undefined" &&
    document.querySelector(
        "textarea.tinymce, textarea#product_description, textarea#description, textarea#email_body, textarea#content, textarea#message, textarea#docs_note_description, textarea#edit_description_of_task"
    )
) {
    void loadTinymceFallback();
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */
async function setupRealtimeNotifications() {
    if (typeof APP == "undefined" || !APP.PUSHER_ENABLED) {
        return;
    }

    const [{ default: Echo }, { default: Pusher }] = await Promise.all([
        import("laravel-echo"),
        import("pusher-js"),
    ]);

    window.Pusher = Pusher;
    window.Echo = new Echo({
        authEndpoint: base_path + "/broadcasting/auth",
        broadcaster: "pusher",
        key: APP.PUSHER_APP_KEY,
        cluster: APP.PUSHER_APP_CLUSTER,
        forceTLS: true,
    });

    if (
        Notification.permission !== "denied" ||
        Notification.permission === "default"
    ) {
        Notification.requestPermission();
    }

    window.Echo.private("App.User." + APP.USER_ID).notification(
        (notification) => {
            if (Notification.permission === "granted") {
                var options = {
                    body: notification.body,
                };

                if (_.isUndefined(notification.title)) {
                    notification.title = "";
                }

                var notification_obj = new Notification(
                    notification.title,
                    options
                );

                if (!_.isUndefined(notification.link)) {
                    notification_obj.onclick = function () {
                        window.open(notification.link);
                    };
                }
            }
        }
    );
}

void setupRealtimeNotifications();
