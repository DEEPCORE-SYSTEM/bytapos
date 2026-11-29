<?php

namespace Tests;

use App\Services\Licensing\LicenseManager;
use App\Services\Licensing\LicenseStatus;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas generales corren como SaaS (sin licencia local) mediante un
     * doble de LicenseManager. Las pruebas de licencias ponen esto en false.
     */
    protected bool $licenseSaasMode = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->licenseSaasMode) {
            $this->app->scoped(LicenseManager::class, fn () => new class extends LicenseManager
            {
                public function __construct() {}

                public function status(bool $fresh = false): LicenseStatus
                {
                    return new LicenseStatus(LicenseStatus::SAAS);
                }
            });
            $this->app->forgetScopedInstances();
        }
    }
}
