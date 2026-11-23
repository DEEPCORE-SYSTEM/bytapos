<?php

namespace App\Http\Controllers;

use App\Models\DashboardConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardConfiguratorController extends Controller
{
    public $user;

    public function __construct()
    {
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
    }

    public function show($id)
    {
    }

    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        $dashboard = DashboardConfiguration::where('business_id', $business_id)->findorfail($id);
        $dashboard->configuration = json_decode($dashboard->configuration, true);

        $available_widgets = [
            'widget1' => ['title' => 'Widget 1'],
            'widget2' => ['title' => 'Widget 2'],
            'widget3' => ['title' => 'Widget 3'],
        ];

        return view('dashboard_configurator.edit', compact('dashboard', 'available_widgets'));
    }

    public function update(Request $request, $id)
    {
        if (! $this->user->can('configure_dashboard')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['configuration']);
            $business_id = $request->session()->get('user.business_id');

            $dashboard = DashboardConfiguration::where('business_id', $business_id)->findOrFail($id);
            $dashboard->configuration = $input['configuration'];
            $dashboard->save();

            $output = ['success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return back()->with('status', $output);
    }

    public function destroy($id)
    {
    }
}
