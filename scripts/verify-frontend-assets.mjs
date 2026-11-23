import fs from "fs/promises";
import path from "path";
import process from "process";

const rootDir = process.cwd();
const coreManifestPath = path.join(rootDir, "public/build/manifest.json");
const frontendAssetRegex = /frontend_asset\('([^']+)'\)/g;
const literalAssetRegex = /asset\('([^']+)'\)/g;
const moduleFrontendViteRegex =
    /module_frontend_vite\(\s*'([^']+)'\s*,\s*(\[[\s\S]*?\]|'[^']+')\s*\)/g;
const staticAssetPrefixes = ["js/", "css/", "AdminLTE/", "plugins/", "modules/"];

function isStaticAssetPath(assetPath) {
    return staticAssetPrefixes.some((prefix) => assetPath.startsWith(prefix));
}

async function pathExists(targetPath) {
    try {
        await fs.access(targetPath);
        return true;
    } catch {
        return false;
    }
}

async function loadJson(targetPath) {
    const contents = await fs.readFile(targetPath, "utf8");
    return JSON.parse(contents);
}

async function loadCoreManifest() {
    return loadJson(coreManifestPath);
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

async function moduleAlias(moduleName) {
    const moduleJsonPath = path.join(rootDir, "Modules", moduleName, "module.json");

    if (!(await pathExists(moduleJsonPath))) {
        return moduleName.toLowerCase();
    }

    const moduleJson = await loadJson(moduleJsonPath);

    return moduleJson.alias ?? moduleName.toLowerCase();
}

async function loadModuleManifest(moduleName) {
    const alias = await moduleAlias(moduleName);
    const manifestPath = path.join(rootDir, `public/build-${alias}/manifest.json`);

    if (!(await pathExists(manifestPath))) {
        return null;
    }

    return loadJson(manifestPath);
}

async function walk(directory) {
    const entries = await fs.readdir(directory, { withFileTypes: true });
    const files = [];

    for (const entry of entries) {
        const fullPath = path.join(directory, entry.name);

        if (entry.isDirectory()) {
            files.push(...(await walk(fullPath)));
            continue;
        }

        files.push(fullPath);
    }

    return files;
}

function frontendSourceAsset(assetPath) {
    const normalizedPath = assetPath.replace(/^\/+/, "");
    const specialAssets = new Map([
        ["css/app.css", "resources/legacy/css/app.css"],
        ["css/vendor.css", "resources/sass/entries/vendor.scss"],
        ["css/rtl.css", "resources/sass/entries/rtl.scss"],
        ["js/init.js", "resources/js/init.js"],
        ["js/vendor.js", "resources/legacy/js/vendor.js"],
    ]);

    if (specialAssets.has(normalizedPath)) {
        return specialAssets.get(normalizedPath);
    }

    const dynamicAssetPrefixes = [
        ["plugins/pace/", "resources/plugins/pace/"],
        [
            "plugins/select2/lang/",
            "resources/plugins/select2/lang/",
        ],
        [
            "js/jquery-validation-1.16.0/src/localization/",
            "resources/plugins/jquery-validation-1.16.0/src/localization/",
        ],
        ["plugins/calculator/", "resources/plugins/calculator/"],
        ["plugins/dropzone/", "resources/plugins/dropzone/"],
        ["plugins/fullcalendar/", "resources/plugins/fullcalendar/"],
        ["plugins/fullcalendar/locale/", "resources/plugins/fullcalendar/locale/"],
        ["plugins/html5-qrcode/", "resources/plugins/html5-qrcode/"],
        ["plugins/onscan/", "resources/plugins/onscan/"],
    ];

    for (const [publicPrefix, sourcePrefix] of dynamicAssetPrefixes) {
        if (!normalizedPath.startsWith(publicPrefix)) {
            continue;
        }

        return sourcePrefix + normalizedPath.slice(publicPrefix.length);
    }

    return `resources/legacy/${normalizedPath}`;
}

async function resolveFrontendAsset(assetPath, manifest) {
    const normalizedPath = assetPath.replace(/^\/+/, "");
    const sourcePath = frontendSourceAsset(normalizedPath);

    if (manifest[sourcePath]) {
        return true;
    }

    if (await pathExists(path.join(rootDir, sourcePath))) {
        return true;
    }

    return pathExists(path.join(rootDir, "public", normalizedPath));
}

async function resolveLiteralAsset(assetPath, manifest) {
    const normalizedPath = assetPath.replace(/^\/+/, "");

    if (await pathExists(path.join(rootDir, "public", normalizedPath))) {
        return true;
    }

    if (!isStaticAssetPath(normalizedPath)) {
        return true;
    }

    return resolveFrontendAsset(normalizedPath, manifest);
}

function collectMatches(contents, regex) {
    const matches = [];
    let match;

    while ((match = regex.exec(contents)) !== null) {
        matches.push(match[1]);
    }

    return matches;
}

function collectModuleViteMatches(contents) {
    const matches = [];
    let match;

    while ((match = moduleFrontendViteRegex.exec(contents)) !== null) {
        const entryPoints = [];
        const entryRegex = /'([^']+)'/g;
        let entryMatch;

        while ((entryMatch = entryRegex.exec(match[2])) !== null) {
            entryPoints.push(entryMatch[1]);
        }

        matches.push({
            moduleName: match[1],
            entryPoints,
        });
    }

    return matches;
}

async function main() {
    const coreManifest = await loadCoreManifest();
    const availableModules = await loadAvailableModules();
    const moduleManifests = new Map();
    const viewRoots = [path.join(rootDir, "resources/views")];
    const missingAssets = [];

    for (const moduleName of availableModules) {
        const moduleViewsPath = path.join(
            rootDir,
            "Modules",
            moduleName,
            "Resources/views"
        );

        if (!(await pathExists(moduleViewsPath))) {
            continue;
        }

        viewRoots.push(moduleViewsPath);
        moduleManifests.set(moduleName, await loadModuleManifest(moduleName));
    }

    for (const root of viewRoots) {
        const files = await walk(root);

        for (const file of files) {
            if (!file.endsWith(".blade.php")) {
                continue;
            }

            const contents = await fs.readFile(file, "utf8");
            const frontendAssets = collectMatches(contents, frontendAssetRegex);
            const literalAssets = collectMatches(contents, literalAssetRegex).filter(
                isStaticAssetPath
            );
            const moduleAssets = collectModuleViteMatches(contents);

            for (const assetPath of frontendAssets) {
                if (!(await resolveFrontendAsset(assetPath, coreManifest))) {
                    missingAssets.push({
                        file: path.relative(rootDir, file),
                        type: "frontend_asset",
                        assetPath,
                    });
                }
            }

            for (const assetPath of literalAssets) {
                if (!(await resolveLiteralAsset(assetPath, coreManifest))) {
                    missingAssets.push({
                        file: path.relative(rootDir, file),
                        type: "asset",
                        assetPath,
                    });
                }
            }

            for (const moduleAsset of moduleAssets) {
                const moduleManifest = moduleManifests.get(moduleAsset.moduleName);
                const hasAllEntries =
                    moduleManifest &&
                    moduleAsset.entryPoints.every((entryPoint) => moduleManifest[entryPoint]);

                if (!hasAllEntries) {
                    missingAssets.push({
                        file: path.relative(rootDir, file),
                        type: "module_frontend_vite",
                        assetPath: `${moduleAsset.moduleName}:${moduleAsset.entryPoints.join(",")}`,
                    });
                }
            }
        }
    }

    if (missingAssets.length === 0) {
        console.log("Frontend asset verification passed.");
        return;
    }

    console.error("Missing frontend assets detected:");

    for (const missingAsset of missingAssets) {
        console.error(
            `- ${missingAsset.type} ${missingAsset.assetPath} referenced from ${missingAsset.file}`
        );
    }

    process.exit(1);
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
