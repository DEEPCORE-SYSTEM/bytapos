<?php

namespace App\Http\Middleware;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Models\User;
use App\Utils\ModuleUtil;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class AdminSidebarMenu
{
    /** Subir este número invalida todos los menús guardados (p. ej. al cambiar su estructura). */
    private const CACHE_VERSION = 1;

    private const CACHE_MINUTES = 10;

    private $menu;

    private $context;

    public function handle($request, Closure $next)
    {
        if ($request->ajax() || ! Auth::check()) {
            return $next($request);
        }

        try {
            $locale = $this->resolveLocale($request);
            App::setLocale($locale);

            $this->context = $this->getMenuContext();

            View::share('admin_sidebar_menu_html', $this->cachedMenuHtml($request, $locale));
        } catch (\Exception $e) {
            Log::error('Error creating menu: '.$e->getMessage());
        }

        return $next($request);
    }

    /**
     * El menú se arma igual mientras no cambie nada de lo que lo define, así que se
     * guarda en caché (armarlo cuesta ~150 ms: cientos de permisos y 13 módulos).
     *
     * La clave incluye todo lo que el menú consulta: usuario, empresa, idioma,
     * roles y permisos, datos de la empresa en sesión, módulos instalados, licencia
     * y dominio (los enlaces son absolutos). Si algo cambia, cambia la clave y se
     * arma de nuevo. La vigencia acota lo que no está en la clave (p. ej. la
     * suscripción del módulo Superadmin). La opción activa la marca el navegador
     * (layouts/partials/javascripts.blade.php), por eso el HTML no depende de la URL.
     */
    private function cachedMenuHtml($request, string $locale): string
    {
        $build = function (): string {
            $this->menu = Menu::new()
                ->addClass('nav sidebar-menu flex-column')
                ->setAttribute('data-lte-toggle', 'treeview')
                ->setAttribute('data-accordion', 'false')
                ->setAttribute('role', 'menu');

            $this->buildMenu();

            return $this->renderMenu();
        };

        try {
            $key = $this->menuCacheKey($request, $locale);
        } catch (\Throwable $e) {
            return $build();
        }

        try {
            $cached = Cache::get($key);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        } catch (\Throwable $e) {
            return $build();
        }

        $html = $build();

        try {
            Cache::put($key, $html, now()->addMinutes(self::CACHE_MINUTES));
        } catch (\Throwable $e) {
            // Sin caché el menú sigue funcionando; solo se arma en cada petición.
        }

        return $html;
    }

    private function menuCacheKey($request, string $locale): string
    {
        /** @var User $user */
        $user = $this->context['user'];
        $licenseModules = [];
        try {
            $license = app(\App\Services\Licensing\LicenseManager::class)->status();
            $licenseModules = [$license->state, $license->payload()?->modules];
        } catch (\Throwable $e) {
            $licenseModules = ['unknown'];
        }

        $business = session('business');

        $fingerprint = [
            'v' => self::CACHE_VERSION,
            'user' => $user->id,
            'business' => session('user.business_id'),
            'locale' => $locale,
            'host' => $request->getSchemeAndHttpHost(),
            'roles' => $user->getRoleNames()->sort()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
            // La empresa en sesión es un modelo: se usan sus columnas (ajustes, módulos activos, etc.).
            'business_session' => $business instanceof \Illuminate\Database\Eloquent\Model ? $business->getAttributes() : $business,
            'modules' => $this->context['menu_contributors']->map(fn ($c) => $c->adminMenuModule())->all(),
            'license' => $licenseModules,
        ];

        return 'admin_sidebar_menu:'.$user->id.':'.md5(serialize($fingerprint));
    }

    private function resolveLocale($request)
    {
        $availableLanguages = array_keys(config('constants.langs', []));

        $candidates = [
            $request->get('lang'),
            $request->session()->get('login_language'),
            $request->session()->get('user.language'),
            optional(Auth::user())->language,
            config('app.locale'),
        ];

        foreach ($candidates as $candidate) {
            if (! empty($candidate) && in_array($candidate, $availableLanguages, true)) {
                return $candidate;
            }
        }

        return config('app.locale');
    }

    private function getMenuContext()
    {
        /** @var User|null $user */
        $user = Auth::user();
        $moduleUtil = new ModuleUtil;
        $menuContributors = collect(app()->tagged(AdminMenuContributor::TAG))
            ->filter(fn ($contributor) => $contributor instanceof AdminMenuContributor)
            ->filter(fn (AdminMenuContributor $contributor) => $moduleUtil->isModuleInstalled($contributor->adminMenuModule()))
            ->sortBy(fn (AdminMenuContributor $contributor) => $contributor->adminMenuPriority())
            ->values();

        return [
            'enabled_modules' => session('business.enabled_modules', []),
            'common_settings' => session('business.common_settings', []),
            'pos_settings' => json_decode((string) session('business.pos_settings', ''), true) ?: [],
            'is_admin' => $user ? $user->hasRole('Admin#'.session('business.id')) : false,
            'user' => $user,
            'moduleUtil' => $moduleUtil,
            'menu_contributors' => $menuContributors,
        ];
    }

    private function buildMenu()
    {
        // 1. MODULES BEFORE HOME
        $this->addModuleMenus(AdminMenuContributor::SLOT_BEFORE_HOME);

        // 2. HOME
        $this->addHomeMenu();

        // 3. USER MANAGEMENT
        $this->addUserManagementMenu();

        // 4. CONTACTS
        $this->addContactsMenu();

        // 5. PRODUCTS
        $this->addProductsMenu();

        // 6-7. MODULES AFTER PRODUCTS
        $this->addModuleMenus(AdminMenuContributor::SLOT_AFTER_PRODUCTS);

        // 8. PURCHASES
        $this->addPurchasesMenu();

        // 9. SELL
        $this->addSalesMenu();

        // 10. STOCK TRANSFERS
        $this->addStockTransfersMenu();

        // 11. STOCK ADJUSTMENT
        $this->addStockAdjustmentMenu();

        // 12. EXPENSES
        $this->addExpensesMenu();

        // 13. PAYMENT ACCOUNTS
        $this->addPaymentAccountsMenu();

        // 14. REPORTS
        $this->addReportsMenu();

        // 15. MODULES
        $this->addModulesManagementMenu();

        // 16-18. RESTAURANT MENUS
        $this->addRestaurantMenus();

        // 20. NOTIFICATION TEMPLATES
        $this->addNotificationTemplatesMenu();

        // 21. SETTINGS
        $this->addSettingsMenu();

        // 22+. MODULE MENUS
        $this->addModuleMenus(AdminMenuContributor::SLOT_AFTER_SETTINGS);
    }

    private function addHomeMenu()
    {
        $this->menu->add(
            Link::to(action('HomeController@index'), '<i class="fa fas fa-tachometer-alt"></i> <span>'.__('home.home').'</span>')
        );
    }

    private function addUserManagementMenu()
    {
        $user = $this->context['user'];

        if (! ($user->can('user.view') || $user->can('user.create') || $user->can('roles.view'))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($user->can('user.view')) {
            $subMenu->add(Link::to(action('ManageUserController@index'), '<i class="fa fa-long-arrow-right"></i> <span>'.__('user.users').'</span>'));
        }
        if ($user->can('roles.view')) {
            $subMenu->add(Link::to(action('RoleController@index'), '<i class="fa fas fa-briefcase"></i> <span>'.__('user.roles').'</span>'));
        }
        if ($user->can('user.create')) {
            $subMenu->add(Link::to(action('SalesCommissionAgentController@index'), '<i class="fa fas fa-handshake"></i> <span>'.__('lang_v1.sales_commission_agents').'</span>'));
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-users', __('user.user_management')),
            $subMenu
        );
    }

    private function addContactsMenu()
    {
        $user = $this->context['user'];

        if (! ($user->can('supplier.view') || $user->can('customer.view') || $user->can('supplier.view_own') || $user->can('customer.view_own'))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($user->can('supplier.view') || $user->can('supplier.view_own')) {
            $subMenu->add(Link::to(action('ContactController@index', ['type' => 'supplier']), '<i class="fa fas fa-star"></i> <span>'.__('report.supplier').'</span>'));
        }
        if ($user->can('customer.view') || $user->can('customer.view_own')) {
            $subMenu->add(Link::to(action('ContactController@index', ['type' => 'customer']), '<i class="fa fas fa-star"></i> <span>'.__('report.customer').'</span>'));
            $subMenu->add(Link::to(action('CustomerGroupController@index'), '<i class="fa fas fa-users"></i> <span>'.__('lang_v1.customer_groups').'</span>'));
        }
        if ($user->can('supplier.create') || $user->can('customer.create')) {
            $subMenu->add(Link::to(action('ContactController@getImportContacts'), '<i class="fa fas fa-download"></i> <span>'.__('lang_v1.import_contacts').'</span>'));
        }
        if (! empty(env('GOOGLE_MAP_API_KEY'))) {
            $subMenu->add(Link::to(action('ContactController@contactMap'), '<i class="fa fas fa-map-marker-alt"></i> <span>'.__('lang_v1.map').'</span>'));
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-address-book', __('contact.contacts')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step4');
    }

    private function addProductsMenu()
    {
        $user = $this->context['user'];

        if (! ($user->can('product.view') || $user->can('product.create') || $user->can('brand.view') || $user->can('unit.view') || $user->can('category.view') || $user->can('brand.create') || $user->can('unit.create') || $user->can('category.create'))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($user->can('product.view')) {
            $subMenu->add(Link::to(action('ProductController@index'), '<i class="fa fas fa-list"></i> <span>'.__('lang_v1.list_products').'</span>'));
        }
        if ($user->can('product.create')) {
            $subMenu->add(Link::to(action('ProductController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('product.add_product').'</span>'));
            if ($this->context['moduleUtil']->isModuleInstalled('ProductOcr')
                && ($user->can('superadmin') || $user->can('productocr.use'))) {
                $ocrIncluded = $this->context['moduleUtil']->hasThePermissionInSubscription((int) session('user.business_id'), 'productocr_module');
                $ocrLabel = '<i class="fa fas fa-camera"></i> <span>Agregar con OCR'.($ocrIncluded ? '' : ' (no incluido en plan)').'</span>';
                $subMenu->add($ocrIncluded
                    ? Link::to(action('ProductController@create').'#product-ocr', $ocrLabel)
                    : Link::to('#', $ocrLabel)->addClass('disabled'));
            }
        }
        if ($user->can('product.view')) {
            $subMenu->add(Link::to(action('LabelsController@show'), '<i class="fa fas fa-barcode"></i> <span>'.__('barcode.print_labels').'</span>'));
        }
        if ($user->can('product.create')) {
            $subMenu->add(Link::to(action('VariationTemplateController@index'), '<i class="fa fas fa-circle"></i> <span>'.__('product.variations').'</span>'));
            $subMenu->add(Link::to(action('ImportProductsController@index'), '<i class="fa fas fa-download"></i> <span>'.__('product.import_products').'</span>'));
        }
        if ($user->can('product.opening_stock')) {
            $subMenu->add(Link::to(action('ImportOpeningStockController@index'), '<i class="fa fas fa-download"></i> <span>'.__('lang_v1.import_opening_stock').'</span>'));
        }
        if ($user->can('product.create')) {
            $subMenu->add(Link::to(action('SellingPriceGroupController@index'), '<i class="fa fas fa-circle"></i> <span>'.__('lang_v1.selling_price_group').'</span>'));
        }
        if ($user->can('unit.view') || $user->can('unit.create')) {
            $subMenu->add(Link::to(action('UnitController@index'), '<i class="fa fas fa-balance-scale"></i> <span>'.__('unit.units').'</span>'));
        }
        if ($user->can('category.view') || $user->can('category.create')) {
            $subMenu->add(Link::to(action('TaxonomyController@index').'?type=product', '<i class="fa fas fa-tags"></i> <span>'.__('category.categories').'</span>'));
        }
        if ($user->can('brand.view') || $user->can('brand.create')) {
            $subMenu->add(Link::to(action('BrandController@index'), '<i class="fa fas fa-gem"></i> <span>'.__('brand.brands').'</span>'));
        }
        $subMenu->add(Link::to(action('WarrantyController@index'), '<i class="fa fas fa-shield-alt"></i> <span>'.__('lang_v1.warranties').'</span>'));

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-cubes', __('sale.products')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step5');
    }

    private function addPurchasesMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];
        $common_settings = $this->context['common_settings'];

        if (! (in_array('purchases', $enabled_modules) && ($user->can('purchase.view') || $user->can('purchase.create') || $user->can('purchase.update')))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if (! empty($common_settings['enable_purchase_order']) && ($user->can('purchase_order.view_all') || $user->can('purchase_order.view_own'))) {
            $subMenu->add(Link::to(action('PurchaseOrderController@index'), '<i class="fa fas fa-list"></i> <span>'.__('lang_v1.purchase_order').'</span>'));
        }
        if ($user->can('purchase.view') || $user->can('view_own_purchase')) {
            $subMenu->add(Link::to(action('PurchaseController@index'), '<i class="fa fas fa-list"></i> <span>'.__('purchase.list_purchase').'</span>'));
        }
        if ($user->can('purchase.create')) {
            $subMenu->add(Link::to(action('PurchaseController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('purchase.add_purchase').'</span>'));
        }
        if ($user->can('purchase.update')) {
            $subMenu->add(Link::to(action('PurchaseReturnController@index'), '<i class="fa fas fa-undo"></i> <span>'.__('lang_v1.list_purchase_return').'</span>'));
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-arrow-circle-down', __('purchase.purchases')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step6');
    }

    private function addSalesMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];
        $pos_settings = $this->context['pos_settings'];
        $is_admin = $this->context['is_admin'];

        if (! ($is_admin || $user->hasAnyPermission(['sell.view', 'sell.create', 'direct_sell.access', 'view_own_sell_only', 'view_commission_agent_sell', 'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping', 'access_sell_return', 'direct_sell.view', 'direct_sell.update', 'access_own_sell_return']))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if (! empty($pos_settings['enable_sales_order']) && ($is_admin || $user->hasAnyPermission(['so.view_own', 'so.view_all', 'so.create']))) {
            $subMenu->add(Link::to(action('SalesOrderController@index'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('lang_v1.sales_order').'</span>'));
        }
        if ($is_admin || $user->hasAnyPermission(['sell.view', 'sell.create', 'direct_sell.access', 'direct_sell.view', 'view_own_sell_only', 'view_commission_agent_sell', 'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping'])) {
            $subMenu->add(Link::to(action('SellController@index'), '<i class="fa fas fa-list"></i> <span>'.__('lang_v1.all_sales').'</span>'));
        }
        if (in_array('add_sale', $enabled_modules) && $user->can('direct_sell.access')) {
            $subMenu->add(Link::to(action('SellController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('sale.add_sale').'</span>'));
        }
        if ($user->can('sell.create')) {
            if (in_array('pos_sale', $enabled_modules)) {
                if ($user->can('sell.view')) {
                    $subMenu->add(Link::to(action('SellPosController@index'), '<i class="fa fas fa-list"></i> <span>'.__('sale.list_pos').'</span>'));
                }
                $subMenu->add(Link::to(action('SellPosController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('sale.pos_sale').'</span>'));
            }
        }
        if (in_array('add_sale', $enabled_modules) && $user->can('direct_sell.access')) {
            $subMenu->add(Link::to(action('SellController@create', ['status' => 'draft']), '<i class="fa fas fa-plus-circle"></i> <span>'.__('lang_v1.add_draft').'</span>'));
        }
        if (in_array('add_sale', $enabled_modules) && ($is_admin || $user->hasAnyPermission(['draft.view_all', 'draft.view_own']))) {
            $subMenu->add(Link::to(action('SellController@getDrafts'), '<i class="fa fas fa-pen-square"></i> <span>'.__('lang_v1.list_drafts').'</span>'));
        }
        if (in_array('add_sale', $enabled_modules) && $user->can('direct_sell.access')) {
            $subMenu->add(Link::to(action('SellController@create', ['status' => 'quotation']), '<i class="fa fas fa-plus-circle"></i> <span>'.__('lang_v1.add_quotation').'</span>'));
        }
        if (in_array('add_sale', $enabled_modules) && ($is_admin || $user->hasAnyPermission(['quotation.view_all', 'quotation.view_own']))) {
            $subMenu->add(Link::to(action('SellController@getQuotations'), '<i class="fa fas fa-pen-square"></i> <span>'.__('lang_v1.list_quotations').'</span>'));
        }
        if ($user->can('access_sell_return') || $user->can('access_own_sell_return')) {
            $subMenu->add(Link::to(action('SellReturnController@index'), '<i class="fa fas fa-undo"></i> <span>'.__('lang_v1.list_sell_return').'</span>'));
        }
        if ($is_admin || $user->hasAnyPermission(['access_shipping', 'access_own_shipping', 'access_commission_agent_shipping'])) {
            $subMenu->add(Link::to(action('SellController@shipments'), '<i class="fa fas fa-truck"></i> <span>'.__('lang_v1.shipments').'</span>'));
        }
        if ($user->can('discount.access')) {
            $subMenu->add(Link::to(action('DiscountController@index'), '<i class="fa fas fa-percent"></i> <span>'.__('lang_v1.discounts').'</span>'));
        }
        if (in_array('subscription', $enabled_modules) && $user->can('direct_sell.access')) {
            $subMenu->add(Link::to(action('SellPosController@listSubscriptions'), '<i class="fa fas fa-recycle"></i> <span>'.__('lang_v1.subscriptions').'</span>'));
        }
        if ($user->can('sell.create')) {
            $subMenu->add(Link::to(action('ImportSalesController@index'), '<i class="fa fas fa-file-import"></i> <span>'.__('lang_v1.import_sales').'</span>'));
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-arrow-circle-up', __('sale.sale')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step7');
    }

    private function addStockTransfersMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];

        if (! (in_array('stock_transfers', $enabled_modules) && ($user->can('purchase.view') || $user->can('purchase.create')))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        if ($user->can('purchase.view')) {
            $subMenu->add(Link::to(action('StockTransferController@index'), '<i class="fa fas fa-list"></i> <span>'.__('lang_v1.list_stock_transfers').'</span>'));
        }
        if ($user->can('purchase.create')) {
            $subMenu->add(Link::to(action('StockTransferController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('lang_v1.add_stock_transfer').'</span>'));
        }
        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-truck', __('lang_v1.stock_transfers')),
            $subMenu
        );
    }

    private function addStockAdjustmentMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];

        if (! (in_array('stock_adjustment', $enabled_modules) && ($user->can('purchase.view') || $user->can('purchase.create')))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        if ($user->can('purchase.view')) {
            $subMenu->add(Link::to(action('StockAdjustmentController@index'), '<i class="fa fas fa-list"></i> <span>'.__('stock_adjustment.list').'</span>'));
        }
        if ($user->can('purchase.create')) {
            $subMenu->add(Link::to(action('StockAdjustmentController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('stock_adjustment.add').'</span>'));
        }
        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-database', __('stock_adjustment.stock_adjustment')),
            $subMenu
        );
    }

    private function addExpensesMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];

        if (! (in_array('expenses', $enabled_modules) && ($user->can('all_expense.access') || $user->can('view_own_expense')))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        $subMenu->add(Link::to(action('ExpenseController@index'), '<i class="fa fas fa-list"></i> <span>'.__('lang_v1.list_expenses').'</span>'));
        if ($user->can('expense.add')) {
            $subMenu->add(Link::to(action('ExpenseController@create'), '<i class="fa fas fa-plus-circle"></i> <span>'.__('expense.add_expense').'</span>'));
        }
        if ($user->can('expense.add') || $user->can('expense.edit')) {
            $subMenu->add(Link::to(action('ExpenseCategoryController@index'), '<i class="fa fas fa-circle"></i> <span>'.__('expense.expense_categories').'</span>'));
        }
        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-minus-circle', __('expense.expenses')),
            $subMenu
        );
    }

    private function addPaymentAccountsMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];

        if (! ($user->can('account.access') && in_array('account', $enabled_modules))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        $subMenu->add(Link::to(action('AccountController@index'), '<i class="fa fas fa-list"></i> <span>'.__('account.list_accounts').'</span>'));
        $subMenu->add(Link::to(action('AccountReportsController@balanceSheet'), '<i class="fa fas fa-book"></i> <span>'.__('account.balance_sheet').'</span>'));
        $subMenu->add(Link::to(action('AccountReportsController@trialBalance'), '<i class="fa fas fa-balance-scale"></i> <span>'.__('account.trial_balance').'</span>'));
        $subMenu->add(Link::to(action('AccountController@cashFlow'), '<i class="fa fas fa-exchange-alt"></i> <span>'.__('lang_v1.cash_flow').'</span>'));
        $subMenu->add(Link::to(action('AccountReportsController@paymentAccountReport'), '<i class="fa fas fa-file-alt"></i> <span>'.__('account.payment_account_report').'</span>'));

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-money-check-alt', __('lang_v1.payment_accounts')),
            $subMenu
        );
    }

    private function addReportsMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];
        $is_admin = $this->context['is_admin'];

        if (! ($user->can('purchase_n_sell_report.view') || $user->can('contacts_report.view') || $user->can('stock_report.view') || $user->can('tax_report.view') || $user->can('trending_product_report.view') || $user->can('sales_representative.view') || $user->can('register_report.view') || $user->can('expense_report.view'))) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($user->can('profit_loss_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getProfitLoss'), '<i class="fa fas fa-file-invoice-dollar"></i> <span>'.__('report.profit_loss').'</span>'));
        }
        if (config('constants.show_report_606') == true) {
            $subMenu->add(Link::to(action('ReportController@purchaseReport'), '<i class="fa fas fa-arrow-circle-down"></i> <span>Report 606 ('.__('lang_v1.purchase').')</span>'));
        }
        if (config('constants.show_report_607') == true) {
            $subMenu->add(Link::to(action('ReportController@saleReport'), '<i class="fa fas fa-arrow-circle-up"></i> <span>Report 607 ('.__('business.sale').')</span>'));
        }
        if ((in_array('purchases', $enabled_modules) || in_array('add_sale', $enabled_modules) || in_array('pos_sale', $enabled_modules)) && $user->can('purchase_n_sell_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getPurchaseSell'), '<i class="fa fas fa-exchange-alt"></i> <span>'.__('report.purchase_sell_report').'</span>'));
        }
        if ($user->can('tax_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getTaxReport'), '<i class="fa fas fa-percent"></i> <span>'.__('report.tax_report').'</span>'));
        }
        if ($user->can('contacts_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getCustomerSuppliers'), '<i class="fa fas fa-address-book"></i> <span>'.__('report.contacts').'</span>'));
            $subMenu->add(Link::to(action('ReportController@getCustomerGroup'), '<i class="fa fas fa-users"></i> <span>'.__('lang_v1.customer_groups_report').'</span>'));
        }
        if ($user->can('stock_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getStockReport'), '<i class="fa fas fa-hourglass-half"></i> <span>'.__('report.stock_report').'</span>'));
            if (session('business.enable_product_expiry') == 1) {
                $subMenu->add(Link::to(action('ReportController@getStockExpiryReport'), '<i class="fa fas fa-calendar-times"></i> <span>'.__('report.stock_expiry_report').'</span>'));
            }
            if (session('business.enable_lot_number') == 1) {
                $subMenu->add(Link::to(action('ReportController@getLotReport'), '<i class="fa fas fa-hourglass-half"></i> <span>'.__('lang_v1.lot_report').'</span>'));
            }
            if (in_array('stock_adjustment', $enabled_modules)) {
                $subMenu->add(Link::to(action('ReportController@getStockAdjustmentReport'), '<i class="fa fas fa-sliders-h"></i> <span>'.__('report.stock_adjustment_report').'</span>'));
            }
        }
        if ($user->can('trending_product_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getTrendingProducts'), '<i class="fa fas fa-chart-line"></i> <span>'.__('report.trending_products').'</span>'));
        }
        if ($user->can('purchase_n_sell_report.view')) {
            $subMenu->add(Link::to(action('ReportController@itemsReport'), '<i class="fa fas fa-tasks"></i> <span>'.__('lang_v1.items_report').'</span>'));
            $subMenu->add(Link::to(action('ReportController@getproductPurchaseReport'), '<i class="fa fas fa-arrow-circle-down"></i> <span>'.__('lang_v1.product_purchase_report').'</span>'));
            $subMenu->add(Link::to(action('ReportController@getproductSellReport'), '<i class="fa fas fa-arrow-circle-up"></i> <span>'.__('lang_v1.product_sell_report').'</span>'));
            $subMenu->add(Link::to(action('ReportController@purchasePaymentReport'), '<i class="fa fas fa-search-dollar"></i> <span>'.__('lang_v1.purchase_payment_report').'</span>'));
            $subMenu->add(Link::to(action('ReportController@sellPaymentReport'), '<i class="fa fas fa-search-dollar"></i> <span>'.__('lang_v1.sell_payment_report').'</span>'));
        }
        if (in_array('expenses', $enabled_modules) && $user->can('expense_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getExpenseReport'), '<i class="fa fas fa-search-minus"></i> <span>'.__('report.expense_report').'</span>'));
        }
        if ($user->can('register_report.view')) {
            $subMenu->add(Link::to(action('ReportController@getRegisterReport'), '<i class="fa fas fa-briefcase"></i> <span>'.__('report.register_report').'</span>'));
        }
        if ($user->can('sales_representative.view')) {
            $subMenu->add(Link::to(action('ReportController@getSalesRepresentativeReport'), '<i class="fa fas fa-user"></i> <span>'.__('report.sales_representative').'</span>'));
        }
        if ($user->can('purchase_n_sell_report.view') && in_array('tables', $enabled_modules)) {
            $subMenu->add(Link::to(action('ReportController@getTableReport'), '<i class="fa fas fa-table"></i> <span>'.__('restaurant.table_report').'</span>'));
        }
        if ($user->can('sales_representative.view') && in_array('service_staff', $enabled_modules)) {
            $subMenu->add(Link::to(action('ReportController@getServiceStaffReport'), '<i class="fa fas fa-user-secret"></i> <span>'.__('restaurant.service_staff_report').'</span>'));
        }
        if ($is_admin) {
            $subMenu->add(Link::to(action('ReportController@activityLog'), '<i class="fa fas fa-user-secret"></i> <span>'.__('lang_v1.activity_log').'</span>'));
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-chart-bar', __('report.reports')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step8');
    }

    private function addModulesManagementMenu()
    {
        if ($this->context['user']->can('manage_modules')) {
            $this->menu->add(Link::to(action('Install\ModulesController@index'), '<i class="fa fas fa-plug"></i> <span>'.__('lang_v1.modules').'</span>'));
        }
    }

    private function addRestaurantMenus()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];

        if (in_array('booking', $enabled_modules) && ($user->can('crud_all_bookings') || $user->can('crud_own_bookings'))) {
            $this->menu->add(Link::to(action('Restaurant\BookingController@index'), '<i class="fas fa fa-calendar-check"></i> <span>'.__('restaurant.bookings').'</span>'));
        }

        if (in_array('kitchen', $enabled_modules)) {
            $this->menu->add(Link::to(action('Restaurant\KitchenController@index'), '<i class="fa fas fa-fire"></i> <span>'.__('restaurant.kitchen').'</span>'));
        }

        if (in_array('service_staff', $enabled_modules)) {
            $this->menu->add(Link::to(action('Restaurant\OrderController@index'), '<i class="fa fas fa-list-alt"></i> <span>'.__('restaurant.orders').'</span>'));
        }
    }

    private function addNotificationTemplatesMenu()
    {
        if ($this->context['user']->can('send_notification')) {
            $this->menu->add(Link::to(action('NotificationTemplateController@index'), '<i class="fa fas fa-envelope"></i> <span>'.__('lang_v1.notification_templates').'</span>'));
        }
    }

    private function addSettingsMenu()
    {
        $user = $this->context['user'];
        $enabled_modules = $this->context['enabled_modules'];
        $subMenu = AdminLTEPresenter::submenu();

        if ($user->can('business_settings.access')) {
            $subMenu->add(Link::to(action('BusinessController@getBusinessSettings'), '<i class="fa fas fa-cogs"></i> <span>'.__('business.business_settings').'</span>')->setAttribute('id', 'tour_step2'));
            $subMenu->add(Link::to(action('BusinessLocationController@index'), '<i class="fa fas fa-map-marker"></i> <span>'.__('business.business_locations').'</span>'));
        }
        if ($user->can('invoice_settings.access')) {
            $subMenu->add(Link::to(action('InvoiceSchemeController@index'), '<i class="fa fas fa-file"></i> <span>'.__('invoice.invoice_settings').'</span>'));
        }
        if ($user->can('barcode_settings.access')) {
            $subMenu->add(Link::to(action('BarcodeController@index'), '<i class="fa fas fa-barcode"></i> <span>'.__('barcode.barcode_settings').'</span>'));
        }
        if ($user->can('access_printers')) {
            $subMenu->add(Link::to(action('PrinterController@index'), '<i class="fa fas fa-share-alt"></i> <span>'.__('printer.receipt_printers').'</span>'));
        }
        if ($user->can('tax_rate.view') || $user->can('tax_rate.create')) {
            $subMenu->add(Link::to(action('TaxRateController@index'), '<i class="fa fas fa-bolt"></i> <span>'.__('tax_rate.tax_rates').'</span>'));
        }
        if (in_array('tables', $enabled_modules) && $user->can('access_tables')) {
            $subMenu->add(Link::to(action('Restaurant\TableController@index'), '<i class="fa fas fa-table"></i> <span>'.__('restaurant.tables').'</span>'));
        }
        if (in_array('modifiers', $enabled_modules) && ($user->can('product.view') || $user->can('product.create'))) {
            $subMenu->add(Link::to(action('Restaurant\ModifierSetsController@index'), '<i class="fa fas fa-pizza-slice"></i> <span>'.__('restaurant.modifiers').'</span>'));
        }
        if (in_array('types_of_service', $enabled_modules) && $user->can('access_types_of_service')) {
            $subMenu->add(Link::to(action('TypesOfServiceController@index'), '<i class="fa fas fa-user-circle"></i> <span>'.__('lang_v1.types_of_service').'</span>'));
        }
        $this->addModuleMenus(AdminMenuContributor::SLOT_SETTINGS, $subMenu);

        if (count($subMenu) === 0) {
            return;
        }

        $this->menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-cog', __('business.settings')),
            $subMenu
        );
        $subMenu->setParentAttribute('id', 'tour_step3');
    }

    private function renderMenu()
    {
        AdminLTEPresenter::build($this->menu);

        return $this->normalizeAdminLte4Markup($this->menu->render());
    }

    private function normalizeAdminLte4Markup(string $html): string
    {
        if (! class_exists(\DOMDocument::class)) {
            return $html;
        }

        $internalErrors = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML(
                '<?xml encoding="UTF-8"><div id="admin-sidebar-menu-root">'.$html.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            $xpath = new \DOMXPath($dom);
            $addClass = static function (\DOMElement $element, string $class): void {
                $classes = preg_split('/\s+/', trim($element->getAttribute('class'))) ?: [];
                $classes = array_values(array_unique(array_filter([...$classes, ...preg_split('/\s+/', $class)])));
                $element->setAttribute('class', implode(' ', $classes));
            };

            $rootMenus = $xpath->query("//div[@id='admin-sidebar-menu-root']/ul");
            if ($rootMenus !== false) {
                foreach ($rootMenus as $rootMenu) {
                    if (! $rootMenu instanceof \DOMElement) {
                        continue;
                    }

                    $rootMenu->setAttribute('class', 'nav sidebar-menu flex-column');
                    $rootMenu->setAttribute('data-lte-toggle', 'treeview');
                    $rootMenu->setAttribute('data-accordion', 'false');
                    $rootMenu->setAttribute('role', 'menu');
                }
            }

            $menuItems = $xpath->query("//div[@id='admin-sidebar-menu-root']//li");
            if ($menuItems !== false) {
                foreach ($menuItems as $menuItem) {
                    if (! $menuItem instanceof \DOMElement) {
                        continue;
                    }

                    if (str_contains(' '.$menuItem->getAttribute('class').' ', ' header ')) {
                        $menuItem->setAttribute('class', 'nav-header text-info');
                        continue;
                    }

                    $addClass($menuItem, 'nav-item');
                    $hasDirectSubmenu = false;
                    foreach ($menuItem->childNodes as $childNode) {
                        if ($childNode instanceof \DOMElement && $childNode->tagName === 'ul') {
                            $hasDirectSubmenu = true;
                            break;
                        }
                    }

                    if ($hasDirectSubmenu && str_contains(' '.$menuItem->getAttribute('class').' ', ' active ')) {
                        $addClass($menuItem, 'menu-open');
                    }

                    foreach ($menuItem->childNodes as $childNode) {
                        if ($childNode instanceof \DOMElement && $childNode->tagName === 'a') {
                            $addClass($childNode, 'nav-link');
                            if ($hasDirectSubmenu) {
                                $childNode->setAttribute('aria-expanded', str_contains(' '.$menuItem->getAttribute('class').' ', ' menu-open ') ? 'true' : 'false');
                            }
                            if (str_contains(' '.$menuItem->getAttribute('class').' ', ' active ')) {
                                $addClass($childNode, 'active bg-white text-primary');
                            } else {
                                $addClass($childNode, 'text-white');
                            }

                            foreach (iterator_to_array($childNode->childNodes) as $linkChild) {
                                if (! $linkChild instanceof \DOMElement || $linkChild->tagName !== 'span') {
                                    continue;
                                }

                                $label = $dom->createElement('p');
                                while ($linkChild->firstChild !== null) {
                                    $label->appendChild($linkChild->firstChild);
                                }
                                $childNode->replaceChild($label, $linkChild);
                                break;
                            }
                            break;
                        }
                    }
                }
            }

            $submenuLinks = $xpath->query(
                "//ul[contains(concat(' ', normalize-space(@class), ' '), ' nav-treeview ')]/li/a"
            );

            if ($submenuLinks === false) {
                return $html;
            }

            foreach ($submenuLinks as $link) {
                if (! $link instanceof \DOMElement) {
                    continue;
                }

                $classes = trim($link->getAttribute('class').' compact-submenu-link');
                $link->setAttribute('class', preg_replace('/\s+/', ' ', $classes));

                $hasIcon = false;
                foreach ($link->childNodes as $linkChild) {
                    if ($linkChild instanceof \DOMElement && $linkChild->tagName === 'i') {
                        $hasIcon = true;
                        break;
                    }
                }

                if (! $hasIcon) {
                    $icon = $dom->createElement('i');
                    $icon->setAttribute('class', 'nav-icon bi bi-circle');
                    $icon->setAttribute('aria-hidden', 'true');
                    $link->insertBefore($icon, $link->firstChild);
                }
            }

            $menuIcons = $xpath->query("//div[@id='admin-sidebar-menu-root']//a/i[1]");
            if ($menuIcons !== false) {
                foreach ($menuIcons as $menuIcon) {
                    if ($menuIcon instanceof \DOMElement) {
                        $addClass($menuIcon, 'nav-icon');
                    }
                }
            }

            $root = $dom->getElementById('admin-sidebar-menu-root');

            if (! $root instanceof \DOMElement) {
                return $html;
            }

            $normalizedHtml = '';
            foreach ($root->childNodes as $childNode) {
                $normalizedHtml .= $dom->saveHTML($childNode);
            }

            return $normalizedHtml;
        } catch (\Throwable $e) {
            Log::warning('Unable to normalize AdminLTE 4 sidebar markup: '.$e->getMessage());

            return $html;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($internalErrors);
        }
    }

    /**
     * Adds menus registered by enabled module service providers.
     */
    private function addModuleMenus(string $slot, ?Menu $target = null): void
    {
        $target ??= $this->menu;

        $this->context['menu_contributors']
            ->filter(fn (AdminMenuContributor $contributor) => in_array($slot, $contributor->adminMenuSlots(), true))
            ->each(function (AdminMenuContributor $contributor) use ($target, $slot): void {
                try {
                    $contributor->modifyAdminMenu($target, $slot);
                } catch (\Throwable $exception) {
                    Log::warning('Unable to add module menu.', [
                        'module' => $contributor->adminMenuModule(),
                        'slot' => $slot,
                        'exception' => $exception,
                    ]);
                }
            });
    }
}
