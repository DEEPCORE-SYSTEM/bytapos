<?php

namespace App\Support\Modules;

use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Module;

/**
 * Makes every module present in the Modules directory available to Laravel.
 *
 * Installation remains a separate concern: ModuleUtil checks the version saved
 * in the system table before exposing an installed module's functionality.
 */
class AlwaysAvailableActivator implements ActivatorInterface
{
    public function enable(Module $module): void
    {
        // Availability is determined by the module directory, not mutable state.
    }

    public function disable(Module $module): void
    {
        // Modules are removed or uninstalled instead of being hidden by a flag.
    }

    public function hasStatus(Module|string $module, bool $status): bool
    {
        return $status;
    }

    public function setActive(Module $module, bool $active): void
    {
        // Kept as a no-op for compatibility with laravel-modules commands.
    }

    public function setActiveByName(string $name, bool $active): void
    {
        // Kept as a no-op for compatibility with module generation.
    }

    public function delete(Module $module): void
    {
        // There is no activation state to delete.
    }

    public function reset(): void
    {
        // There is no activation state to reset.
    }
}
