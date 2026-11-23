import fs from "fs/promises";
import path from "path";
import process from "process";
import { spawn } from "child_process";

const rootDir = process.cwd();
const viteBin = path.join(rootDir, "node_modules", "vite", "bin", "vite.js");
const cliArgs = new Set(process.argv.slice(2));
const shouldBuildCore = !cliArgs.has("--modules-only");
const shouldBuildModules = !cliArgs.has("--core-only");

async function pathExists(targetPath) {
    try {
        await fs.access(targetPath);
        return true;
    } catch {
        return false;
    }
}

async function directoryHasFiles(targetPath, extensions = []) {
    try {
        const entries = await fs.readdir(targetPath, { withFileTypes: true });

        return entries.some((entry) => {
            if (!entry.isFile()) {
                return false;
            }

            if (extensions.length === 0) {
                return true;
            }

            return extensions.some((extension) => entry.name.endsWith(extension));
        });
    } catch (error) {
        if (error.code === "ENOENT") {
            return false;
        }

        throw error;
    }
}

async function moduleHasFrontendSources(moduleDir) {
    const jsDir = path.join(moduleDir, "Resources", "assets", "js");
    const sassDir = path.join(moduleDir, "Resources", "assets", "sass");

    const [hasJsEntries, hasStyleEntries] = await Promise.all([
        directoryHasFiles(jsDir, [".js", ".jsx", ".ts", ".tsx"]),
        directoryHasFiles(sassDir, [".scss", ".css"]),
    ]);

    return hasJsEntries || hasStyleEntries;
}

async function loadAvailableModules() {
    const modulesDir = path.join(rootDir, "Modules");

    if (!(await pathExists(modulesDir))) {
        return [];
    }

    const entries = await fs.readdir(modulesDir, { withFileTypes: true });
    const modules = [];

    for (const entry of entries) {
        if (
            entry.isDirectory() &&
            (await pathExists(path.join(modulesDir, entry.name, "module.json")))
        ) {
            modules.push(entry.name);
        }
    }

    return modules.sort((left, right) => left.localeCompare(right));
}

function runVite(args, cwd) {
    return new Promise((resolvePromise, rejectPromise) => {
        const child = spawn(process.execPath, [viteBin, ...args], {
            cwd,
            stdio: "inherit",
        });

        child.on("exit", (code) => {
            if (code === 0) {
                resolvePromise();
                return;
            }

            rejectPromise(
                new Error(`Vite exited with code ${code ?? "unknown"} in ${cwd}`)
            );
        });

        child.on("error", rejectPromise);
    });
}

async function buildAvailableModules() {
    const availableModules = await loadAvailableModules();

    for (const moduleName of availableModules) {
        const moduleDir = path.join(rootDir, "Modules", moduleName);
        const configPath = path.join(moduleDir, "vite.config.js");

        if (!(await pathExists(moduleDir))) {
            console.log(`Skipping ${moduleName}: module directory not found.`);
            continue;
        }

        if (!(await pathExists(configPath))) {
            if (await moduleHasFrontendSources(moduleDir)) {
                throw new Error(
                    `Module "${moduleName}" has frontend assets but no vite.config.js. Migrate this module to Vite before building.`
                );
            }

            console.log(`Skipping ${moduleName}: no frontend assets and no Vite config.`);
            continue;
        }

        console.log(`Building module ${moduleName}...`);
        await runVite(["build", "--config", "vite.config.js"], moduleDir);
    }
}

async function main() {
    if (shouldBuildCore) {
        console.log("Building core frontend...");
        await runVite(["build", "--config", "vite.config.js"], rootDir);
    }

    if (shouldBuildModules) {
        await buildAvailableModules();
    }
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
