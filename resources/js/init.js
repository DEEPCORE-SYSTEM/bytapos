import "./bootstrap";

const vueComponentSelectors = [
    "example",
    "passport-clients",
    "passport-authorized-clients",
    "passport-personal-access-tokens",
    "[data-vue-app]",
];

function pageNeedsVueRuntime() {
    const appElement = document.getElementById("app");

    if (!appElement) {
        return false;
    }

    return vueComponentSelectors.some((selector) =>
        appElement.querySelector(selector)
    );
}

async function bootVueIfNeeded() {
    if (!pageNeedsVueRuntime()) {
        return;
    }

    const { mountVueApp } = await import("./app");
    mountVueApp();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
        void bootVueIfNeeded();
    });
} else {
    void bootVueIfNeeded();
}
