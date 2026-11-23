import { defineModuleViteConfig } from "../../vite.module.config.mjs";

export default defineModuleViteConfig({
    moduleName: "Ecommerce",
    moduleAlias: "ecommerce",
    styleDirectories: [
        "Resources/assets/css/styles",
    ],
});
