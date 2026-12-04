<?php

namespace Modules\Ai\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\Ai\Utils\AiAccess;
use Modules\Ai\Utils\AiUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [[
            'name' => 'ai_module',
            'label' => __('ai::lang.ai_center'),
            'default' => false,
        ]];
    }

    /**
     * Permisos que aparecen en el editor de roles en cuanto se instala el módulo.
     */
    public function user_permissions(): array
    {
        return [
            ['value' => AiAccess::VIEW_DASHBOARD, 'label' => 'Ver panel de AI Center', 'default' => false, 'group' => 'General'],
            ['value' => AiAccess::VIEW_COMMERCIAL, 'label' => 'Ver inteligencia comercial (datos de ventas)', 'default' => false, 'group' => 'General'],
            ['value' => AiAccess::USE_LAB, 'label' => 'Usar el laboratorio de pruebas (consume tokens)', 'default' => false, 'group' => 'General'],
            ['value' => AiAccess::SETTINGS_SUPPORT, 'label' => 'Configurar asistente de soporte (proveedor, modelo, prompt, alcance)', 'default' => false, 'group' => 'Ajustes'],
            ['value' => AiAccess::SETTINGS_VISION, 'label' => 'Configurar visión (proveedor, modelo, casos de uso)', 'default' => false, 'group' => 'Ajustes'],
            ['value' => AiAccess::MANAGE_API_KEYS, 'label' => 'Gestionar API keys y opciones avanzadas (entrenamiento)', 'default' => false, 'group' => 'Ajustes'],
            ['value' => AiAccess::VIEW_DOCUMENTS, 'label' => 'Ver documentos de conocimiento', 'default' => false, 'group' => 'Documentos'],
            ['value' => AiAccess::MANAGE_DOCUMENTS, 'label' => 'Subir documentos de conocimiento', 'default' => false, 'group' => 'Documentos'],
            ['value' => AiAccess::VIEW_DATASETS, 'label' => 'Ver datasets de visión', 'default' => false, 'group' => 'Datasets y entrenamiento'],
            ['value' => AiAccess::MANAGE_DATASETS, 'label' => 'Crear datasets de visión', 'default' => false, 'group' => 'Datasets y entrenamiento'],
            ['value' => AiAccess::VIEW_RUNS, 'label' => 'Ver entrenamientos', 'default' => false, 'group' => 'Datasets y entrenamiento'],
            ['value' => AiAccess::MANAGE_RUNS, 'label' => 'Crear y sincronizar entrenamientos', 'default' => false, 'group' => 'Datasets y entrenamiento'],
            ['value' => AiAccess::REPAIR_VISION, 'label' => 'Analizar hojas de trabajo de Reparación con IA', 'default' => false, 'group' => 'Integraciones'],
        ];
    }

    public function adminMenuModule(): string
    {
        return 'Ai';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 50;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $businessId = (int) session()->get('user.business_id');
        if (! app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'ai_module')) {
            return;
        }

        $user = auth()->user();
        $A = AiAccess::class;
        $links = [
            [[$A::VIEW_DASHBOARD], 'AiController@index', 'fa-chart-line', __('ai::lang.dashboard')],
            [[$A::VIEW_COMMERCIAL], 'AiController@commercial', 'fa-briefcase', __('ai::lang.commercial_intelligence')],
            [[$A::USE_LAB], 'AiLabController@index', 'fa-flask', __('ai::lang.lab')],
            [array_keys($A::SETTINGS_FIELDS), 'AiController@settings', 'fa-sliders-h', __('ai::lang.settings')],
            [[$A::VIEW_DOCUMENTS, $A::MANAGE_DOCUMENTS], 'AiController@documents', 'fa-book', __('ai::lang.documents')],
            [[$A::VIEW_DATASETS, $A::MANAGE_DATASETS], 'AiController@datasets', 'fa-database', __('ai::lang.datasets')],
            [[$A::VIEW_RUNS, $A::MANAGE_RUNS], 'AiController@runs', 'fa-microchip', __('ai::lang.training_runs')],
        ];

        $subMenu = AdminLTEPresenter::submenu();
        $hasLinks = false;
        foreach ($links as [$permissions, $action, $icon, $label]) {
            if (AiAccess::canAny($user, $permissions)) {
                $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\'.$action), '<i class="fa fas '.$icon.'"></i> <span>'.$label.'</span>'));
                $hasLinks = true;
            }
        }

        if (! $hasLinks) {
            return;
        }

        $menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-robot', __('ai::lang.ai_center')),
            $subMenu
        );
    }
}
