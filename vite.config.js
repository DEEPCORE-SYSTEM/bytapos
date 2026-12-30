import fs from "fs/promises";
import path, { dirname, resolve } from "path";
import { fileURLToPath } from "url";
import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";

const rootDir = dirname(fileURLToPath(import.meta.url));
const hotFilePath = resolve(rootDir, "public/hot");
const legacyScriptAssets = [
    "app",
    "barcode-sku",
    "camera-scan-gate",
    "camera-scan-quantity",
    "camera-scanner",
    "common",
    "documents_and_note",
    "functions",
    "inline-forms",
    "help-tour",
    "home",
    "labels",
    "login",
    "opening_stock",
    "payment",
    "pos",
    "printer",
    "product",
    "product-image-camera",
    "product-equivalences",
    "purchase",
    "purchase_return",
    "repair",
    "report",
    "restaurant",
    "sell_return",
    "stock_adjustment",
    "stock_transfer",
    "sunat-integration",
].map((name) => ({
    originalFileName: `resources/legacy/js/${name}.js`,
    sourcePath: resolve(rootDir, `resources/legacy/js/${name}.js`),
}));
const generatedScriptAssets = [
    {
        originalFileName: "resources/legacy/js/auth-vendor.js",
        name: "auth-vendor.js",
        sourcePaths: [
            "node_modules/jquery/dist/jquery.min.js",
            "node_modules/bootstrap/dist/js/bootstrap.bundle.min.js",
            "resources/legacy/js/bootstrap5-compat.js",
            "resources/plugins/select2/select2.full.min.js",
            "resources/plugins/datepicker/bootstrap-datepicker.min.js",
            "resources/plugins/jquery-validation-1.16.0/dist/jquery.validate.min.js",
            "resources/plugins/jquery-validation-1.16.0/dist/additional-methods.min.js",
            "resources/plugins/toastr/toastr.min.js",
            "resources/plugins/bootstrap-fileinput/fileinput.min.js",
            "resources/plugins/jquery.steps/jquery.steps.min.js",
        ].map((relativePath) => resolve(rootDir, relativePath)),
    },
    {
        originalFileName: "resources/legacy/js/vendor.js",
        name: "vendor.js",
        sourcePaths: [
            "node_modules/jquery/dist/jquery.min.js",
            "node_modules/moment/min/moment.min.js",
            "node_modules/moment-timezone/builds/moment-timezone-with-data.min.js",
            "resources/plugins/pace/pace.min.js",
            "resources/plugins/jquery-ui/jquery-ui.min.js",
            "node_modules/bootstrap/dist/js/bootstrap.bundle.min.js",
            "resources/legacy/js/bootstrap5-compat.js",
            "resources/plugins/select2/select2.full.min.js",
            "resources/plugins/datepicker/bootstrap-datepicker.min.js",
            "resources/plugins/datatables/datatables.min.js",
            "resources/plugins/datatables/pdfmake-0.1.32/vfs_fonts.js",
            "resources/plugins/jquery-validation-1.16.0/dist/jquery.validate.min.js",
            "resources/plugins/jquery-validation-1.16.0/dist/additional-methods.min.js",
            "resources/plugins/toastr/toastr.min.js",
            "resources/plugins/bootstrap-fileinput/fileinput.min.js",
            "resources/plugins/accounting.min.js",
            "resources/plugins/bootstrap-datetimepicker/bootstrap-datetimepicker.min.js",
            "resources/plugins/daterangepicker/daterangepicker.js",
            "resources/plugins/mousetrap/mousetrap.min.js",
            "resources/plugins/sweetalert/sweetalert.min.js",
            "resources/plugins/printThis.js",
            "resources/plugins/admin-lte/dist/js/adminlte.min.js",
            "resources/plugins/jquery.steps/jquery.steps.min.js",
            "resources/plugins/decimal.min.js",
            "resources/plugins/jKanban/jKanbanBoard.js",
            "resources/plugins/jquery.top_scrollbar.js",
        ].map((relativePath) => resolve(rootDir, relativePath)),
    },
];
const generatedScriptAssetMap = new Map(
    generatedScriptAssets.map((asset) => [asset.originalFileName, asset])
);
const defaultDevServerPort = 5173;
const rawPluginAssets = [
    {
        originalFileName: "resources/legacy/css/camera-scanner.css",
        sourcePath: resolve(rootDir, "resources/legacy/css/camera-scanner.css"),
    },
    {
        originalFileName: "resources/legacy/css/product-image-camera.css",
        sourcePath: resolve(rootDir, "resources/legacy/css/product-image-camera.css"),
    },
    {
        originalFileName: "resources/plugins/pace/pace.min.js",
        sourcePath: resolve(rootDir, "resources/plugins/pace/pace.min.js"),
    },
    {
        originalFileName: "resources/plugins/pace/pace.min.css",
        sourcePath: resolve(rootDir, "resources/plugins/pace/pace.min.css"),
    },
    {
        originalFileName: "resources/plugins/fullcalendar/fullcalendar.min.js",
        sourcePath: resolve(rootDir, "resources/plugins/fullcalendar/fullcalendar.min.js"),
    },
    {
        originalFileName: "resources/plugins/calculator/calculator.js",
        sourcePath: resolve(rootDir, "resources/plugins/calculator/calculator.js"),
    },
    {
        originalFileName: "resources/plugins/calculator/calculator.css",
        sourcePath: resolve(rootDir, "resources/plugins/calculator/calculator.css"),
    },
    {
        originalFileName: "resources/plugins/onscan/onscan.min.js",
        sourcePath: resolve(rootDir, "node_modules/onscan.js/onscan.min.js"),
    },
    {
        originalFileName: "resources/plugins/html5-qrcode/html5-qrcode.min.js",
        sourcePath: resolve(rootDir, "node_modules/html5-qrcode/html5-qrcode.min.js"),
    },
    {
        originalFileName: "resources/plugins/dropzone/dropzone.js",
        sourcePath: resolve(rootDir, "resources/plugins/dropzone/dropzone.js"),
    },
];
const rawPluginAssetDirectories = [
    {
        originalPrefix: "resources/plugins/select2/lang",
        sourceDir: resolve(rootDir, "resources/plugins/select2/lang"),
        extensions: [".js"],
    },
    {
        originalPrefix:
            "resources/plugins/jquery-validation-1.16.0/src/localization",
        sourceDir: resolve(
            rootDir,
            "resources/plugins/jquery-validation-1.16.0/src/localization"
        ),
        extensions: [".js"],
    },
    {
        originalPrefix: "resources/plugins/fullcalendar/locale",
        sourceDir: resolve(rootDir, "resources/plugins/fullcalendar/locale"),
        extensions: [".js"],
    },
];

async function collectDirectoryAssets({ originalPrefix, sourceDir, extensions }) {
    const entries = await fs.readdir(sourceDir, { withFileTypes: true });

    return entries
        .filter(
            (entry) =>
                entry.isFile() &&
                extensions.some((extension) => entry.name.endsWith(extension))
        )
        .map((entry) => ({
            originalFileName: `${originalPrefix}/${entry.name}`,
            sourcePath: resolve(sourceDir, entry.name),
        }));
}

async function emitTinyMceAssets(emitFile) {
    const sourceDir = resolve(rootDir, "node_modules/tinymce");
    const directories = ["icons", "models", "plugins", "skins", "themes"];
    const entries = await Promise.all(
        directories.map(async (directory) => {
            const files = await fs.readdir(resolve(sourceDir, directory), {
                recursive: true,
                withFileTypes: true,
            });
            return files.filter((file) => file.isFile()).map((file) =>
                path.relative(sourceDir, path.join(file.parentPath, file.name))
            );
        })
    );
    const files = ["tinymce.min.js", "license.md", "notices.txt", ...entries.flat()];

    await Promise.all(files.map(async (file) => {
        emitFile({
            type: "asset",
            fileName: `tinymce/${file.split(path.sep).join("/")}`,
            source: await fs.readFile(resolve(sourceDir, file)),
        });
    }));
}

function emitLegacyAssets() {
    return {
        name: "emit-legacy-assets",
        apply: "build",
        async generateBundle() {
            await emitTinyMceAssets((file) => this.emitFile(file));
            const directoryAssets = await Promise.all(
                rawPluginAssetDirectories.map((assetDirectory) =>
                    collectDirectoryAssets(assetDirectory)
                )
            );
            const rawAssets = await Promise.all(
                [
                    ...legacyScriptAssets,
                    ...rawPluginAssets,
                    ...directoryAssets.flat(),
                ].map(
                    async ({ originalFileName, sourcePath }) => ({
                        originalFileName,
                        name: path.basename(originalFileName),
                        source: await fs.readFile(sourcePath, "utf8"),
                    })
                )
            );

            for (const asset of rawAssets) {
                this.emitFile({
                    type: "asset",
                    name: asset.name,
                    originalFileName: asset.originalFileName,
                    source: asset.source,
                });
            }

            for (const asset of generatedScriptAssets) {
                const source = (
                    await Promise.all(
                        asset.sourcePaths.map((sourcePath) =>
                            fs.readFile(sourcePath, "utf8")
                        )
                    )
                ).join("\n;\n");

                this.emitFile({
                    type: "asset",
                    name: asset.name,
                    originalFileName: asset.originalFileName,
                    source: `/* Generated by Vite. Edit source files under resources/. */\n${source}\n`,
                });
            }
        },
    };
}

async function buildGeneratedAssetSource(asset) {
    return (
        await Promise.all(
            asset.sourcePaths.map((sourcePath) => fs.readFile(sourcePath, "utf8"))
        )
    ).join("\n;\n");
}

function parseUrl(url, fallbackHost = "localhost") {
    try {
        return new URL(url);
    } catch {
        return new URL(`http://${fallbackHost}`);
    }
}

function resolveDevServerOptions(port = defaultDevServerPort) {
    const appUrl = process.env.APP_URL ?? "http://localhost";
    const parsedAppUrl = parseUrl(appUrl);
    const browserHost =
        process.env.VITE_DEV_SERVER_PUBLIC_HOST ??
        process.env.VITE_HMR_HOST ??
        parsedAppUrl.hostname ??
        "localhost";
    const protocol =
        process.env.VITE_DEV_SERVER_PROTOCOL ??
        parsedAppUrl.protocol.replace(":", "") ??
        "http";
    const listenHost = process.env.VITE_DEV_SERVER_HOST ?? "0.0.0.0";
    const origin = `${protocol}://${browserHost}:${port}`;

    return {
        host: listenHost,
        origin,
        hmr: {
            host: browserHost,
            port,
            protocol: protocol === "https" ? "wss" : "ws",
        },
    };
}

async function writeHotFile(server) {
    const devServerUrl =
        server.config.server.origin ??
        server.resolvedUrls?.local[0] ??
        server.resolvedUrls?.network[0] ??
        `http://localhost:${server.config.server.port ?? defaultDevServerPort}`;

    let devServerOrigin = devServerUrl;

    try {
        devServerOrigin = new URL(devServerUrl).origin;
    } catch {
        devServerOrigin = devServerUrl.replace(/\/+$/, "");
    }

    await fs.writeFile(hotFilePath, devServerOrigin);
}

async function removeHotFile() {
    try {
        await fs.rm(hotFilePath, { force: true });
    } catch (error) {
        if (error.code !== "ENOENT") {
            throw error;
        }
    }
}

function serveLegacyDevAssets() {
    const cleanup = () => {
        void removeHotFile();
    };

    return {
        name: "serve-legacy-dev-assets",
        apply: "serve",
        configureServer(server) {
            server.middlewares.use(async (req, res, next) => {
                const requestUrl = req.url ? new URL(req.url, "http://vite.local") : null;
                const requestPath = requestUrl?.pathname?.replace(/^\/+/, "");
                const generatedAsset = requestPath
                    ? generatedScriptAssetMap.get(requestPath)
                    : null;

                if (!generatedAsset) {
                    return next();
                }

                try {
                    const source = await buildGeneratedAssetSource(generatedAsset);
                    res.setHeader("Content-Type", "application/javascript");
                    res.end(
                        `/* Generated by Vite dev server. Edit source files under resources/. */\n${source}\n`
                    );
                } catch (error) {
                    next(error);
                }
            });

            server.httpServer?.once("listening", () => {
                void writeHotFile(server);
            });
            server.httpServer?.once("close", cleanup);

            process.once("SIGINT", cleanup);
            process.once("SIGTERM", cleanup);
            process.once("exit", cleanup);
        },
    };
}

function fullReloadOnBackendChanges() {
    const watchTargets = [
        resolve(rootDir, "resources/views/**/*.blade.php"),
        resolve(rootDir, "Modules/**/Resources/views/**/*.blade.php"),
        resolve(rootDir, "resources/lang/**/*.php"),
        resolve(rootDir, "Modules/**/Resources/lang/**/*.php"),
        resolve(rootDir, "routes/**/*.php"),
        resolve(rootDir, "app/**/*.php"),
        resolve(rootDir, "Modules/**/*.php"),
    ];

    const shouldReload = (file) =>
        file.endsWith(".blade.php") ||
        file.endsWith(".php");

    return {
        name: "full-reload-on-backend-changes",
        apply: "serve",
        configureServer(server) {
            server.watcher.add(watchTargets);

            server.watcher.on("change", (file) => {
                if (!shouldReload(file)) {
                    return;
                }

                server.ws.send({
                    type: "full-reload",
                    path: "*",
                });
            });
        },
    };
}

export default defineConfig(async () => {
    const devServerOptions = resolveDevServerOptions();

    return {
        base: "/build/",
        publicDir: false,
        plugins: [
            vue(),
            {
                name: "pwa-release",
                apply: "build",
                generateBundle() {
                    this.emitFile({
                        type: "asset",
                        fileName: "pwa-version.json",
                        source: JSON.stringify({ version: new Date().toISOString() }) + "\n",
                    });
                },
            },
            emitLegacyAssets(),
            serveLegacyDevAssets(),
            fullReloadOnBackendChanges(),
        ],
        define: {
            __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: "false",
            __VUE_OPTIONS_API__: "true",
            __VUE_PROD_DEVTOOLS__: "false",
        },
        server: {
            host: devServerOptions.host,
            origin: devServerOptions.origin,
            hmr: devServerOptions.hmr,
            cors: true,
            port: defaultDevServerPort,
            strictPort: true,
        },
        resolve: {
            alias: {
                "@": resolve(rootDir, "resources/js"),
                "~": resolve(rootDir, "resources"),
                node_modules: resolve(rootDir, "node_modules"),
            },
        },
        css: {
            preprocessorOptions: {
                scss: {
                    loadPaths: [resolve(rootDir, "node_modules")],
                    quietDeps: true,
                },
            },
        },
        build: {
            outDir: "public/build",
            emptyOutDir: true,
            manifest: "manifest.json",
            rollupOptions: {
                input: [
                    resolve(rootDir, "resources/js/init.js"),
                    resolve(rootDir, "resources/sass/entries/vendor.scss"),
                    resolve(rootDir, "resources/sass/entries/rtl.scss"),
                    resolve(rootDir, "resources/legacy/css/app.css"),
                ],
                output: {
                    manualChunks(id) {
                        if (!id.includes("node_modules")) {
                            return;
                        }

                        if (
                            id.includes("laravel-echo") ||
                            id.includes("pusher-js")
                        ) {
                            return "realtime";
                        }

                        if (
                            id.includes("vue") ||
                            id.includes("@vue") ||
                            id.includes("axios") ||
                            id.includes("lodash")
                        ) {
                            return "framework";
                        }
                    },
                },
            },
        },
    };
});
