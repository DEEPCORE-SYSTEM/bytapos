<?php

function pos_boot($ul, $pt, $lc, $em, $un, $type = 1, $pid = null)
{
    $ch = curl_init();
    $request_url = ($type == 1) ? base64_decode(config('author.lic1')) : base64_decode(config('author.lic2'));

    $pid = is_null($pid) ? config('author.pid') : $pid;

    $curlConfig = [CURLOPT_URL => $request_url,
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_POSTFIELDS => [
            'url' => $ul,
            'path' => $pt,
            'license_code' => $lc,
            'email' => $em,
            'username' => $un,
            'product_id' => $pid,
        ],
    ];
    curl_setopt_array($ch, $curlConfig);
    $result = curl_exec($ch);

    if (curl_errno($ch)) {
        $error_msg = 'C'.'U'.'RL '.'E'.'rro'.'r: ';
        $error_msg .= curl_errno($ch);

        return redirect()->back()
            ->with('error', $error_msg);
    }
    curl_close($ch);

    if ($result) {
        $result = json_decode($result, true);
        $result['flag'] = 'valid';
        if ($result['flag'] == 'valid') {
        } else {
            $msg = (isset($result['msg']) && ! empty($result['msg'])) ? $result['msg'] : 'I'.'nvali'.'d '.'Lic'.'ense Det'.'ails';

            return redirect()->back()
                ->with('error', $msg);
        }
    }
}

if (! function_exists('humanFilesize')) {
    function humanFilesize($size, $precision = 2)
    {
        $units = ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
        $step = 1024;
        $i = 0;

        while (($size / $step) > 0.9) {
            $size = $size / $step;
            $i++;
        }

        return round($size, $precision).$units[$i];
    }
}

if (! function_exists('isFileImage')) {
    function isFileImage($filename)
    {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $array = ['png', 'PNG', 'jpg', 'JPG', 'jpeg', 'JPEG', 'gif', 'GIF'];
        $output = in_array($ext, $array) ? true : false;

        return $output;
    }
}

function isAppInstalled()
{
    $envPath = base_path('.env');

    return file_exists($envPath);
}

function isPusherEnabled()
{
    $is_pusher_enabled = false;

    if (! empty(config('broadcasting.connections.pusher.key')) && ! empty(config('broadcasting.connections.pusher.secret')) && ! empty(config('broadcasting.connections.pusher.app_id')) && ! empty(config('broadcasting.connections.pusher.options.cluster')) && (config('broadcasting.connections.pusher.driver') == 'pusher')) {
        $is_pusher_enabled = true;
    }

    return $is_pusher_enabled;
}

if (! function_exists('isMobile')) {
    function isMobile()
    {
        $useragent = $_SERVER['HTTP_USER_AGENT'];

        if (preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows (ce|phone)|xda|xiino/i', $useragent) || preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i', substr($useragent, 0, 4))) {
            return true;
        } else {
            return false;
        }
    }
}

if (! function_exists('str_ordinal')) {
    function str_ordinal($value, $superscript = false)
    {
        $number = abs($value);

        $indicators = ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'];

        $suffix = $superscript ? '<sup>'.$indicators[$number % 10].'</sup>' : $indicators[$number % 10];
        if ($number % 100 >= 11 && $number % 100 <= 13) {
            $suffix = $superscript ? '<sup>th</sup>' : 'th';
        }

        return number_format($number).$suffix;
    }
}

if (! function_exists('format_date')) {
    function format_date($date, $show_time = false, $business_details = null)
    {
        if (empty($date)) {
            return null;
        }

        $format = ! empty($business_details) ? $business_details->date_format : session('business.date_format');
        
        if (! empty($show_time)) {
            $time_format = ! empty($business_details) ? $business_details->time_format : session('business.time_format');
            if ($time_format == 12) {
                $format .= ' h:i A';
            } else {
                $format .= ' H:i';
            }
        }

        return \Carbon\Carbon::createFromTimestamp(strtotime($date))->format($format);
    }
}

if (! function_exists('transaction_status')) {
    /**
     * Obtiene la clase CSS para el estado de una transacción.
     * 
     * @param string $status El estado de la transacción
     * @return string La clase CSS correspondiente
     */
    function transaction_status($status)
    {
        if ($status == 'ordered') {
            return 'text-bg-info';
        } elseif ($status == 'pending') {
            return 'text-bg-danger';
        } elseif ($status == 'received') {
            return 'text-bg-success';
        }
        
        return '';
    }
}

if (! function_exists('mac_verify_licence_code')) {
    /**
     * Verifica un código de licencia MAC.
     * Esta función puede ser sobrescrita por MacActivationKeyChecker.php si existe.
     * 
     * @param string $licence_code El código de licencia a verificar
     * @return bool True si el código es válido, false en caso contrario
     */
    function mac_verify_licence_code($licence_code)
    {
        // Si la función no está definida en MacActivationKeyChecker.php,
        // retornamos false por defecto para requerir validación
        return false;
    }
}

if (! function_exists('frontend_source_asset')) {
    /**
     * Map legacy public asset paths to Vite source files.
     */
    function frontend_source_asset(string $path): ?string
    {
        $path = ltrim($path, '/');

        $specialAssets = [
            'css/app.css' => 'resources/legacy/css/app.css',
            'css/vendor.css' => 'resources/sass/entries/vendor.scss',
            'css/rtl.css' => 'resources/sass/entries/rtl.scss',
            'js/init.js' => 'resources/js/init.js',
            'js/auth-vendor.js' => 'resources/legacy/js/auth-vendor.js',
            'js/vendor.js' => 'resources/legacy/js/vendor.js',
        ];

        if (isset($specialAssets[$path])) {
            return $specialAssets[$path];
        }

        $dynamicAssetPrefixes = [
            'plugins/pace/' => 'resources/plugins/pace/',
            'plugins/select2/lang/' => 'resources/plugins/select2/lang/',
            'js/jquery-validation-1.16.0/src/localization/' => 'resources/plugins/jquery-validation-1.16.0/src/localization/',
            'plugins/calculator/' => 'resources/plugins/calculator/',
            'plugins/dropzone/' => 'resources/plugins/dropzone/',
            'plugins/fullcalendar/' => 'resources/plugins/fullcalendar/',
            'plugins/fullcalendar/locale/' => 'resources/plugins/fullcalendar/locale/',
            'plugins/html5-qrcode/' => 'resources/plugins/html5-qrcode/',
            'plugins/onscan/' => 'resources/plugins/onscan/',
        ];

        foreach ($dynamicAssetPrefixes as $publicPrefix => $sourcePrefix) {
            if (str_starts_with($path, $publicPrefix)) {
                $relativePath = substr($path, strlen($publicPrefix));
                return $sourcePrefix.$relativePath;
            }
        }

        $legacyCandidate = base_path('resources/legacy/'.$path);

        if (file_exists($legacyCandidate)) {
            return 'resources/legacy/'.$path;
        }

        return null;
    }
}

if (! function_exists('frontend_asset_exists')) {
    /**
     * Determine if an asset can be resolved from Vite sources or public/.
     */
    function frontend_asset_exists(string $path): bool
    {
        $path = ltrim($path, '/');
        $source = frontend_source_asset($path);

        if (! empty($source)) {
            try {
                app(\Illuminate\Foundation\Vite::class)->asset($source);

                return true;
            } catch (\Throwable $exception) {
                if (file_exists(base_path($source))) {
                    return true;
                }
            }
        }

        return file_exists(public_path($path));
    }
}

if (! function_exists('frontend_asset')) {
    /**
     * Resolve an asset through Vite's build manifest with a legacy fallback.
     */
    function frontend_asset(string $path): string
    {
        $path = ltrim($path, '/');
        $source = frontend_source_asset($path);

        if (empty($source)) {
            return asset($path);
        }

        try {
            return app(\Illuminate\Foundation\Vite::class)->asset($source);
        } catch (\Throwable $exception) {
            return asset($path);
        }
    }
}

if (! function_exists('module_frontend_alias')) {
    /**
     * Resolve the filesystem alias used by an installable module's frontend build.
     */
    function module_frontend_alias(string $module): string
    {
        static $aliases = [];

        if (isset($aliases[$module])) {
            return $aliases[$module];
        }

        $moduleJsonPath = base_path("Modules/{$module}/module.json");
        $alias = null;

        if (file_exists($moduleJsonPath)) {
            $contents = file_get_contents($moduleJsonPath);
            $decoded = json_decode($contents, true);
            $alias = $decoded['alias'] ?? null;
        }

        $aliases[$module] = ! empty($alias)
            ? trim((string) $alias)
            : \Illuminate\Support\Str::lower($module);

        return $aliases[$module];
    }
}

if (! function_exists('module_frontend_build_directory')) {
    /**
     * Build directory used by a module-specific Vite manifest.
     */
    function module_frontend_build_directory(string $module): string
    {
        return 'build-'.module_frontend_alias($module);
    }
}

if (! function_exists('module_frontend_hot_file')) {
    /**
     * Hot file path used by a module-specific Vite dev server.
     */
    function module_frontend_hot_file(string $module): string
    {
        return storage_path('vite.'.module_frontend_alias($module).'.hot');
    }
}

if (! function_exists('module_frontend_vite')) {
    /**
     * Render Vite tags for an installable module without mutating the global Vite state.
     *
     * @param  string|array<int, string>  $entryPoints
     */
    function module_frontend_vite(string $module, string|array $entryPoints): \Illuminate\Support\HtmlString
    {
        $entryPoints = array_values(array_filter((array) $entryPoints));

        if (empty($entryPoints)) {
            return new \Illuminate\Support\HtmlString('');
        }

        $vite = new \Illuminate\Foundation\Vite;

        return ($vite
            ->useHotFile(module_frontend_hot_file($module))
            ->useBuildDirectory(module_frontend_build_directory($module)))($entryPoints);
    }
}
