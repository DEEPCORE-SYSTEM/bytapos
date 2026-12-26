<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $guarded = ['id', 'business_id', 'user_type', 'is_active', 'is_cmmsn_agnt'];

    protected $hidden = [
        'password', 'remember_token',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class);
    }

    public function scopeUser($query)
    {
        return $query->where('users.user_type', 'user');
    }

    public function contactAccess()
    {
        return $this->belongsToMany(\App\Models\Contact::class, 'user_contact_access');
    }

    public function documentsAndnote()
    {
        return $this->morphMany(\App\Models\DocumentAndNote::class, 'notable');
    }

    public static function create_user($details)
    {
        $user = User::create([
            'surname' => $details['surname'],
            'first_name' => $details['first_name'],
            'last_name' => $details['last_name'],
            'username' => $details['username'],
            'email' => $details['email'],
            'password' => Hash::make($details['password']),
            'language' => ! empty($details['language']) ? $details['language'] : 'en',
        ]);

        return $user;
    }

    public function permitted_locations($business_id = null)
    {
        $user = $this;

        if ($user->can('access_all_locations')) {
            return 'all';
        } else {
            $business_id = ! is_null($business_id) ? $business_id : request()->session()->get('user.business_id');
            $permitted_locations = [];
            $all_locations = BusinessLocation::where('business_id', $business_id)->get();
            foreach ($all_locations as $location) {
                if ($user->can('location.'.$location->id)) {
                    $permitted_locations[] = $location->id;
                }
            }

            return $permitted_locations;
        }
    }

    public static function can_access_this_location($location_id, $business_id = null)
    {
        $permitted_locations = auth()->user()->permitted_locations($business_id);

        if ($permitted_locations == 'all' || in_array($location_id, $permitted_locations)) {
            return true;
        }

        return false;
    }

    public function scopeOnlyPermittedLocations($query)
    {
        $user = auth()->user();
        $permitted_locations = $user->permitted_locations();
        $is_admin = $user->hasAnyPermission('Admin#'.$user->business_id);
        if ($permitted_locations != 'all' && ! $user->can('superadmin') && ! $is_admin) {
            $permissions = ['access_all_locations'];
            foreach ($permitted_locations as $location_id) {
                $permissions[] = 'location.'.$location_id;
            }

            return $query->whereHas('permissions', function ($q) use ($permissions) {
                $q->whereIn('permissions.name', $permissions);
            });

        } else {
            return $query;
        }
    }

    public static function forDropdown($business_id, $prepend_none = true, $include_commission_agents = false, $prepend_all = false, $check_location_permission = false)
    {
        $query = User::where('business_id', $business_id)
            ->user();

        if (! $include_commission_agents) {
            $query->where('is_cmmsn_agnt', 0);
        }

        if ($check_location_permission) {
            $query->onlyPermittedLocations();
        }

        $all_users = $query->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"))->get();
        $users = $all_users->pluck('full_name', 'id');

        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        if ($prepend_all) {
            $users = $users->prepend(__('lang_v1.all'), '');
        }

        return $users;
    }

    public static function saleCommissionAgentsDropdown($business_id, $prepend_none = true)
    {
        $all_cmmsn_agnts = User::where('business_id', $business_id)
            ->where('is_cmmsn_agnt', 1)
            ->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"));

        $users = $all_cmmsn_agnts->pluck('full_name', 'id');

        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        return $users;
    }

    public static function allUsersDropdown($business_id, $prepend_none = true, $prepend_all = false)
    {
        $all_users = User::where('business_id', $business_id)
            ->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"));

        $users = $all_users->pluck('full_name', 'id');

        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        if ($prepend_all) {
            $users = $users->prepend(__('lang_v1.all'), '');
        }

        return $users;
    }

    public function getUserFullNameAttribute()
    {
        return "{$this->surname} {$this->first_name} {$this->last_name}";
    }

    public static function isSelectedContacts($user_id)
    {
        $user = User::findOrFail($user_id);

        return (bool) $user->selected_contacts;
    }

    public function getRoleNameAttribute()
    {
        $role_name_array = $this->getRoleNames();
        $role_name = ! empty($role_name_array[0]) ? explode('#', $role_name_array[0])[0] : '';

        return $role_name;
    }

    public function media()
    {
        return $this->morphOne(\App\Models\Media::class, 'model');
    }

    public function findForPassport($username)
    {
        return $this->where('username', $username)->first();
    }

    public function contact() {}

    public function canAccessContacts()
    {
        return $this->canAny(['supplier.view', 'supplier.view_own', 'customer.view', 'customer.view_own']);
    }

    public function canAccessUserManagement()
    {
        return $this->canAny(['user.create', 'user.view', 'user.update', 'user.delete']);
    }

    public function canAccessProducts()
    {
        return $this->canAny(['product.view', 'product.create', 'product.update', 'product.delete']);
    }

    public function canAccessPurchases()
    {
        return $this->canAny(['purchase.view', 'purchase.create', 'purchase.update', 'purchase.delete']);
    }

    public function canAccessSales()
    {
        return $this->canAny(['sell.view', 'sell.create', 'sell.update', 'sell.delete']);
    }

    public function canAccessReports()
    {
        return $this->canAny(['report.view', 'report.profit_loss', 'report.tax', 'report.stock']);
    }

    public function canAccessSettings()
    {
        return $this->canAny(['business_settings.access', 'system_settings.access']);
    }

    public function canAccessAllLocations()
    {
        return $this->can('access_all_locations');
    }

    public function isAdmin()
    {
        return $this->hasRole('Admin#'.$this->business_id);
    }

    public function isSuperAdmin()
    {
        return $this->can('superadmin');
    }

    public function canAccessSalesOrder()
    {
        return $this->canAny(['so.view', 'so.create', 'so.update', 'so.delete']);
    }

    public function canAccessPurchaseOrder()
    {
        return $this->canAny(['po.view', 'po.create', 'po.update', 'po.delete']);
    }

    public function canAccessSellReturns()
    {
        return $this->canAny(['sell_return.view', 'sell_return.create', 'sell_return.update', 'sell_return.delete']);
    }

    public function canAccessShipping()
    {
        return $this->canAny(['shipping.view', 'shipping.create', 'shipping.update', 'shipping.delete']);
    }

    public function canAccessDiscounts()
    {
        return $this->canAny(['discount.view', 'discount.create', 'discount.update', 'discount.delete']);
    }

    public function canManageModules()
    {
        return $this->can('manage_modules');
    }

    public function canSendNotifications()
    {
        return $this->can('send_notification');
    }

    public function canAccessPrinters()
    {
        return $this->canAny(['printer.view', 'printer.create', 'printer.update', 'printer.delete']);
    }

    public function canAccessProfitLossReport()
    {
        return $this->can('report.profit_loss');
    }

    public function canAccessTaxReport()
    {
        return $this->can('report.tax');
    }

    public function canAccessContactsReport()
    {
        return $this->can('report.contacts');
    }

    public function canAccessStockReport()
    {
        return $this->can('report.stock');
    }

    public function canAccessTrendingProductsReport()
    {
        return $this->can('report.trending_products');
    }

    public function canAccessExpenseReport()
    {
        return $this->can('report.expense');
    }

    public function canAccessRegisterReport()
    {
        return $this->can('report.register');
    }

    public function canAccessSalesRepresentativeReport()
    {
        return $this->can('report.sales_representative');
    }

    public function canAccessModule($moduleName)
    {
        $modulePermissions = [
            'restaurant' => ['restaurant.view', 'restaurant.create', 'restaurant.update', 'restaurant.delete'],
            'manufacturing' => ['manufacturing.view', 'manufacturing.create', 'manufacturing.update', 'manufacturing.delete'],
            'repair' => ['repair.view', 'repair.create', 'repair.update', 'repair.delete'],
            'project' => ['project.view', 'project.create', 'project.update', 'project.delete'],
            'essentials' => ['essentials.view', 'essentials.create', 'essentials.update', 'essentials.delete'],
            'connector' => ['connector.view', 'connector.create', 'connector.update', 'connector.delete'],
            'productcatalogue' => ['productcatalogue.view', 'productcatalogue.create', 'productcatalogue.update', 'productcatalogue.delete'],
        ];

        $permissions = $modulePermissions[$moduleName] ?? [];

        if (empty($permissions)) {
            return true; // No specific permissions required
        }

        return $this->canAny($permissions);
    }

    /**
     * Borrar definitivamente un usuario borra en cascada todo lo que registró.
     */
    public function hasRecords(): bool
    {
        $references = [
            'transactions' => ['created_by', 'expense_for'],
            'cash_registers' => ['user_id'],
            'products' => ['created_by'],
            'contacts' => ['created_by'],
            'categories' => ['created_by'],
            'brands' => ['created_by'],
            'units' => ['created_by'],
            'tax_rates' => ['created_by'],
            'bookings' => ['created_by'],
            'business' => ['owner_id'],
        ];
        foreach ($references as $table => $columns) {
            foreach ($columns as $column) {
                if (\Illuminate\Support\Facades\DB::table($table)->where($column, $this->id)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
