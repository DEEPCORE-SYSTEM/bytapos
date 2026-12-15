<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class LoginController extends Controller
{

    use AuthenticatesUsers;

    protected $businessUtil;

    protected $moduleUtil;

    public function __construct(BusinessUtil $businessUtil, ModuleUtil $moduleUtil)
    {
        $this->middleware('guest')->except('logout');
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;
    }

    public function username()
    {
        return 'username';
    }

    public function logout(Request $request)
    {
        $this->businessUtil->activityLog(Auth::user(), 'logout');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    protected function authenticated(Request $request, $user)
    {
        $request->session()->regenerate();

        $selectedLanguage = $request->input('language');
        if (! empty($selectedLanguage) && array_key_exists($selectedLanguage, config('constants.langs'))) {
            $request->session()->put('login_language', $selectedLanguage);
            App::setLocale($selectedLanguage);
        }

        if ($this->isSuspiciousLogin($request, $user)) {
            Log::warning('Suspicious login attempt detected', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()
            ]);
            
        }
        
        $this->businessUtil->activityLog($user, 'login', null, [], false, $user->business_id);

        if (! $user->business->is_active) {
            Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.business_inactive')]
                );
        } elseif ($user->status != 'active') {
            Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.user_inactive')]
                );
        } elseif (! $user->allow_login) {
            Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.login_not_allowed')]
                );
        } elseif (($user->user_type == 'user_customer') && ! $this->moduleUtil->hasThePermissionInSubscription($user->business_id, 'crm_module')) {
            Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.business_dont_have_crm_subscription')]
                );
        }
        app(\App\Services\Licensing\LicenseManager::class)->refresh(oncePerDay: true);

        if (class_exists(\Modules\SecurityAlerts\Services\SecurityEventRecorder::class)) {
            try {
                app(\Modules\SecurityAlerts\Services\SecurityEventRecorder::class)->record(
                    (int) $user->business_id, 'login', ['usuario' => $user->username, 'ip' => $request->ip()], (int) $user->id
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    protected function redirectTo()
    {
        /** @var User|null $user */
        $user = Auth::user();
        
        if (! $user) {
            return '/login';
        }
        
        if (! $user->can('dashboard.data') && $user->can('sell.create')) {
            return '/pos/create';
        }

        if ($user->user_type == 'user_customer') {
            return 'contact/contact-dashboard';
        }

        return '/home';
    }

    private function isSuspiciousLogin(Request $request, $user)
    {
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        
        $knownIps = Cache::get("user_known_ips_{$user->id}", []);
        
        $knownUserAgents = Cache::get("user_known_agents_{$user->id}", []);
        
        $isNewIp = !in_array($ip, $knownIps);
        $isNewUserAgent = !in_array($userAgent, $knownUserAgents);
        
        if ($isNewIp) {
            $knownIps[] = $ip;
            Cache::put("user_known_ips_{$user->id}", $knownIps, 86400 * 30); // 30 días
        }
        
        if ($isNewUserAgent) {
            $knownUserAgents[] = $userAgent;
            Cache::put("user_known_agents_{$user->id}", $knownUserAgents, 86400 * 30); // 30 días
        }
        
        $failedAttempts = Cache::get("failed_login_attempts_{$ip}", 0);
        
        return $isNewIp || $isNewUserAgent || $failedAttempts > 3;
    }
}
