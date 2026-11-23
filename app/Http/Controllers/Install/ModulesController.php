<?php

namespace App\Http\Controllers\Install;

use App\Http\Controllers\Controller;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module;
use ZipArchive;

class ModulesController extends Controller
{
    protected $moduleUtil;

    public $user;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        if (! $this->user->can('manage_modules')) {
            abort(403, 'Unauthorized action.');
        }

        $modules = Module::toCollection()->toArray();

        foreach ($modules as $module => $details) {
            $modules[$module]['is_installed'] = $this->moduleUtil->isModuleInstalled($details['name']) ? true : false;

            if ($modules[$module]['is_installed']) {
                $modules[$module]['version'] = $this->moduleUtil->getModuleVersionInfo($details['name']);
            }

            try {
                $modules[$module]['install_link'] = action('\Modules\\'.$details['name'].'\Http\Controllers\InstallController@index');
            } catch (\Exception $e) {
                $modules[$module]['install_link'] = '#';
            }

            try {
                $modules[$module]['update_link'] = action('\Modules\\'.$details['name'].'\Http\Controllers\InstallController@update');
            } catch (\Exception $e) {
                $modules[$module]['update_link'] = '#';
            }

            try {
                $modules[$module]['uninstall_link'] = action('\Modules\\'.$details['name'].'\Http\Controllers\InstallController@uninstall');
            } catch (\Exception $e) {
                $modules[$module]['uninstall_link'] = '#';
            }
        }

        $is_demo = (config('app.env') == 'demo');
        $mods = $this->__available_modules();

        return view('install.modules.index')
            ->with(compact('modules', 'is_demo', 'mods'));

    }

    public function create() {}

    public function store(Request $request) {}

    public function show($id) {}

    public function edit($id) {}

    public function destroy($module_name)
    {
        if (! $this->user->can('manage_modules')) {
            abort(403, 'Unauthorized action.');
        }

        $notAllowed = $this->moduleUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }

        try {
            $module = Module::find($module_name);
            $module->delete();

            $output = ['success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            $output = ['success' => false,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    public function uploadModule(Request $request)
    {
        if (! $this->user->can('manage_modules')) {
            abort(403, 'Unauthorized action.');
        }

        $notAllowed = $this->moduleUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }

        $request->validate(['module' => ['required', 'file', 'mimes:zip', 'max:51200']]);
        $temporaryPath = storage_path('app/private/module_uploads/'.Str::uuid());

        try {
            $module = $request->file('module');
            $zip = new ZipArchive;
            if ($zip->open($module->getRealPath()) !== true) {
                throw new \RuntimeException('Invalid module archive.');
            }

            $topDirectory = $this->validateModuleArchive($zip);
            File::makeDirectory($temporaryPath, 0700, true);
            if (! $zip->extractTo($temporaryPath)) {
                $zip->close();
                throw new \RuntimeException('Unable to extract module archive.');
            }
            $zip->close();

            $moduleRoot = $temporaryPath.DIRECTORY_SEPARATOR.$topDirectory;
            $manifestPath = $moduleRoot.DIRECTORY_SEPARATOR.'module.json';
            $manifest = json_decode((string) File::get($manifestPath), true, 32, JSON_THROW_ON_ERROR);
            $moduleName = $manifest['name'] ?? null;
            if (! is_string($moduleName) || ! preg_match('/\A[A-Za-z][A-Za-z0-9_-]{0,63}\z/', $moduleName)) {
                throw new \RuntimeException('Invalid module manifest.');
            }

            $modulesPath = base_path('Modules');
            File::ensureDirectoryExists($modulesPath, 0755);
            $destination = $modulesPath.DIRECTORY_SEPARATOR.$moduleName;
            if (File::exists($destination)) {
                throw new \RuntimeException('A module with this name already exists.');
            }
            if (! File::moveDirectory($moduleRoot, $destination)) {
                throw new \RuntimeException('Unable to install module files.');
            }

            $output = ['success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            report($e);
            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        } finally {
            if (File::isDirectory($temporaryPath)) {
                File::deleteDirectory($temporaryPath);
            }
        }

        return redirect()->back()->with(['status' => $output]);
    }

    private function __available_modules() {}

    private function validateModuleArchive(ZipArchive $zip): string
    {
        if ($zip->numFiles < 1 || $zip->numFiles > 5000) {
            throw new \RuntimeException('Invalid archive entry count.');
        }

        $topDirectories = [];
        $uncompressedBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
            $segments = explode('/', trim($name, '/'));
            if ($name === '' || str_contains($name, "\0") || str_starts_with($name, '/')
                || preg_match('/\A[A-Za-z]:\//', $name) || in_array('..', $segments, true)) {
                throw new \RuntimeException('Unsafe archive path.');
            }

            $topDirectory = $segments[0] ?? '';
            if (! preg_match('/\A[A-Za-z][A-Za-z0-9_-]{0,63}\z/', $topDirectory)) {
                throw new \RuntimeException('Invalid module directory.');
            }
            $topDirectories[$topDirectory] = true;
            $uncompressedBytes += (int) ($stat['size'] ?? 0);
            if ($uncompressedBytes > 200 * 1024 * 1024) {
                throw new \RuntimeException('Module archive is too large when extracted.');
            }

            $opsys = 0;
            $attributes = 0;
            if ($zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
                $fileType = ($attributes >> 16) & 0xF000;
                if ($fileType === 0xA000) {
                    throw new \RuntimeException('Symbolic links are not allowed in module archives.');
                }
            }
        }

        if (count($topDirectories) !== 1) {
            throw new \RuntimeException('The archive must contain one module directory.');
        }

        $topDirectory = array_key_first($topDirectories);
        if ($zip->locateName($topDirectory.'/module.json', ZipArchive::FL_NOCASE) === false) {
            throw new \RuntimeException('Module manifest is missing.');
        }

        return $topDirectory;
    }
}
