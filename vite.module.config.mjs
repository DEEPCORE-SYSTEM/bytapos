import fs from "fs/promises";
import { resolve } from "path";
import { defineConfig } from "vite";

async function collectEntries(moduleDir, subDirectory, extensions) {
    const sourceDir = resolve(moduleDir, subDirectory);

    try {
        const entries = await fs.readdir(sourceDir, { withFileTypes: true });

        return entries
            .filter(
                (entry) =>
                    entry.isFile() &&
                    extensions.some((extension) => entry.name.endsWith(extension))
            )
            .map((entry) => `${subDirectory}/${entry.name}`)
            .sort((left, right) => left.localeCompare(right));
    } catch (error) {
        if (error.code === "ENOENT") {
            return [];
        }

        throw error;
    }
}

function moduleDevPort(alias) {
    return (
        5200 +
        Array.from(alias).reduce(
            (hash, character) => hash + character.charCodeAt(0),
            0
        )
    );
}

function parseUrl(url, fallbackHost = "localhost") {
    try {
        return new URL(url);
    } catch {
        return new URL(`http://${fallbackHost}`);
    }
}

function resolveModuleDevServerOptions(alias, port) {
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

async function writeHotFile(hotFilePath, server) {
    const devServerUrl =
        server.config.server.origin ??
        server.resolvedUrls?.local[0] ??
        server.resolvedUrls?.network[0] ??
        `http://localhost:${server.config.server.port}`;

    let devServerOrigin = devServerUrl;

    try {
        devServerOrigin = new URL(devServerUrl).origin;
    } catch {
        devServerOrigin = devServerUrl.replace(/\/+$/, "");
    }

    await fs.writeFile(hotFilePath, devServerOrigin);
}

async function removeHotFile(hotFilePath) {
    try {
        await fs.rm(hotFilePath, { force: true });
    } catch (error) {
        if (error.code !== "ENOENT") {
            throw error;
        }
    }
}

function moduleHotFilePlugin(hotFilePath) {
    const cleanup = () => {
        void removeHotFile(hotFilePath);
    };

    return {
        name: "module-hot-file",
        apply: "serve",
        configureServer(server) {
            server.httpServer?.once("listening", () => {
                void writeHotFile(hotFilePath, server);
            });
            server.httpServer?.once("close", cleanup);

            process.once("SIGINT", cleanup);
            process.once("SIGTERM", cleanup);
            process.once("exit", cleanup);
        },
    };
}

export function defineModuleViteConfig({
    moduleName,
    moduleAlias,
    plugins = [],
    resolve: customResolve = {},
    styleDirectories = ["Resources/assets/sass"],
}) {
    return defineConfig(async () => {
        const moduleDir = process.cwd();
        const rootDir = resolve(moduleDir, "../..");
        const hotFilePath = resolve(rootDir, `storage/vite.${moduleAlias}.hot`);
        const devServerPort = moduleDevPort(moduleAlias);
        const devServerOptions = resolveModuleDevServerOptions(
            moduleAlias,
            devServerPort
        );
        const scriptEntriesPromise = collectEntries(moduleDir, "Resources/assets/js", [
            ".js",
            ".jsx",
            ".ts",
            ".tsx",
        ]);
        const styleEntriesPromise = Promise.all(
            styleDirectories.map((directory) =>
                collectEntries(moduleDir, directory, [".scss", ".css"])
            )
        );
        const [scriptEntries, styleEntriesByDirectory] = await Promise.all([
            scriptEntriesPromise,
            styleEntriesPromise,
        ]);
        const styleEntries = styleEntriesByDirectory.flat();
        const input = [...styleEntries, ...scriptEntries];

        if (input.length === 0) {
            throw new Error(
                `No frontend entry files were found for the ${moduleName} module.`
            );
        }

        return {
            base: `/build-${moduleAlias}/`,
            publicDir: false,
            plugins: [...plugins, moduleHotFilePlugin(hotFilePath)],
            server: {
                host: devServerOptions.host,
                origin: devServerOptions.origin,
                hmr: devServerOptions.hmr,
                cors: true,
                port: devServerPort,
                strictPort: true,
            },
            resolve: {
                alias: {
                    node_modules: resolve(rootDir, "node_modules"),
                    ...(customResolve.alias ?? {}),
                },
                ...Object.fromEntries(
                    Object.entries(customResolve).filter(([key]) => key !== "alias")
                ),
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
                outDir: resolve(rootDir, `public/build-${moduleAlias}`),
                emptyOutDir: true,
                manifest: "manifest.json",
                rollupOptions: {
                    input,
                },
            },
        };
    });
}
