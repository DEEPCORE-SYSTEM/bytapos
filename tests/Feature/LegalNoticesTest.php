<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegalNoticesTest extends TestCase
{
    public function test_documents_have_public_routes_and_render_without_database_access(): void
    {
        config(['legal.provider' => 'Proveedor de prueba', 'legal.ruc' => '12345678901', 'legal.privacy_email' => 'privacidad@example.test']);
        foreach (['terms', 'privacy', 'cookies', 'ai'] as $document) {
            $route = Route::getRoutes()->getByName('legal.'.$document);
            $this->assertNotNull($route);
            $this->assertNotContains('auth', $route->gatherMiddleware());
            $html = view('legal.document', ['document' => $document, 'title' => 'Información'])->render();
            $this->assertStringContainsString('Proveedor de prueba', $html);
            $this->assertStringContainsString('privacidad@example.test', $html);
        }
    }

    public function test_missing_provider_information_is_not_presented_as_a_complete_notice(): void
    {
        config(['legal.provider' => null, 'legal.ruc' => null, 'legal.privacy_email' => null]);
        $html = view('legal.document', ['document' => 'privacy', 'title' => 'Privacidad'])->render();
        $this->assertStringContainsString('Aviso pendiente de completar', $html);
    }
}
