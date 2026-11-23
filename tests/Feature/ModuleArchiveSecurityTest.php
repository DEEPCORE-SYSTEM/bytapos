<?php

namespace Tests\Feature;

use App\Http\Controllers\Install\ModulesController;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ModuleArchiveSecurityTest extends TestCase
{
    public function test_module_archive_rejects_parent_directory_traversal(): void
    {
        $archivePath = tempnam(sys_get_temp_dir(), 'module-security-');
        $zip = new ZipArchive;
        $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.php', '<?php echo "unsafe";');
        $zip->close();
        $zip->open($archivePath);

        $method = new ReflectionMethod(ModulesController::class, 'validateModuleArchive');

        try {
            $this->expectException(RuntimeException::class);
            $method->invoke(app(ModulesController::class), $zip);
        } finally {
            $zip->close();
            @unlink($archivePath);
        }
    }

    public function test_module_archive_accepts_one_safe_module_directory(): void
    {
        $archivePath = tempnam(sys_get_temp_dir(), 'module-security-');
        $zip = new ZipArchive;
        $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('SafeModule/module.json', json_encode(['name' => 'SafeModule']));
        $zip->addFromString('SafeModule/README.md', 'safe');
        $zip->close();
        $zip->open($archivePath);

        $method = new ReflectionMethod(ModulesController::class, 'validateModuleArchive');

        try {
            $this->assertSame('SafeModule', $method->invoke(app(ModulesController::class), $zip));
        } finally {
            $zip->close();
            @unlink($archivePath);
        }
    }
}
