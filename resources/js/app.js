import { createApp } from "vue";

/**
 * Next, we will create a fresh Vue application instance and attach it to
 * the page. Then, you may begin adding components to this application
 * or customize the JavaScript scaffolding to fit your unique needs.
 */

// Import components
import Example from "./components/Example.vue";
import PassportClients from "./components/passport/ClientsVue3.vue";
import PassportAuthorizedClients from "./components/passport/AuthorizedClients.vue";
import PassportPersonalAccessTokens from "./components/passport/PersonalAccessTokens.vue";

function mountVueApp() {
    const appElement = document.getElementById("app");

    if (!appElement || appElement.hasAttribute("data-vue-mounted")) {
        return;
    }

    const app = createApp({});
    app.config.globalProperties.$t = (key) => window.LANG?.[key] ?? window.LANG_FALLBACK?.[key] ?? key;

    app.component("example", Example);
    app.component("passport-clients", PassportClients);
    app.component("passport-authorized-clients", PassportAuthorizedClients);
    app.component("passport-personal-access-tokens", PassportPersonalAccessTokens);

    app.mount("#app");
    appElement.setAttribute("data-vue-mounted", "true");
}

export { mountVueApp };
