<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Unit;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class UnitController extends Controller
{
    protected $commonUtil;

    public $user;

    public function __construct(Util $commonUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        if (! $this->user->can('unit.view') && ! $this->user->can('unit.create')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $unit = Unit::where('business_id', $business_id)
                ->with(['base_unit'])
                ->select([
                    'actual_name',
                    'short_name',
                    'allow_decimal',
                    'id',
                    'base_unit_id',
                    'base_unit_multiplier'
                ]);

            return Datatables::of($unit)
                ->addColumn(
                    'action',
                    '@can("unit.update")
                    <button type="button" data-href="{{action(\'UnitController@edit\', [$id])}}" class="btn btn-sm btn-outline-primary edit_unit_button"><i class="fas fa-edit"></i> @lang("messages.edit")</button>
                        &nbsp;
                    @endcan
                    @can("unit.delete")
                        <button type="button" data-href="{{action(\'UnitController@destroy\', [$id])}}" class="btn btn-sm btn-outline-danger delete_unit_button"><i class="fas fa-trash"></i> @lang("messages.delete")</button>
                    @endcan'
                )
                ->editColumn('allow_decimal', function ($row) {
                    if ($row->allow_decimal) {
                        return __('messages.yes');
                    } else {
                        return __('messages.no');
                    }
                })
                ->editColumn('actual_name', function ($row) {
                    if (! empty($row->base_unit_id)) {
                        return $row->actual_name . ' (' . (float) $row->base_unit_multiplier . $row->base_unit->short_name . ')';
                    }

                    return $row->actual_name;
                })
                ->removeColumn('id')
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('unit.index');
    }

    public function create()
    {
        if (! $this->user->can('unit.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $quick_add = false;
        if (! empty(request()->input('quick_add'))) {
            $quick_add = true;
        }

        $units = Unit::forDropdown($business_id);

        return view('unit.create')
            ->with(compact('quick_add', 'units'));
    }

    public function store(Request $request)
    {
        if (! $this->user->can('unit.create')) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateUnitForm($request);

        try {
            $input = $request->only(['actual_name', 'short_name', 'allow_decimal']);
            $input['business_id'] = $request->session()->get('user.business_id');
            $input['created_by'] = $this->user->id;

            if ($request->has('define_base_unit')) {
                if (! empty($request->input('base_unit_id')) && ! empty($request->input('base_unit_multiplier'))) {
                    $base_unit_multiplier = $this->commonUtil->num_uf($request->input('base_unit_multiplier'));
                    if ($base_unit_multiplier != 0) {
                        $input['base_unit_id'] = $request->input('base_unit_id');
                        $input['base_unit_multiplier'] = $base_unit_multiplier;
                    }
                }
            }

            $unit = Unit::create($input);
            $output = [
                'success' => true,
                'data' => $unit,
                'msg' => __('unit.added_success'),
            ];
        } catch (\Exception $e) {
            Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function show($id) {}

    public function edit($id)
    {
        if (! $this->user->can('unit.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $unit = Unit::where('business_id', $business_id)->findOrFail($id);

            $units = Unit::forDropdown($business_id);

            return view('unit.edit')
                ->with(compact('unit', 'units'));
        }
    }

    public function update(Request $request, $id)
    {
        if (! $this->user->can('unit.update')) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateUnitForm($request);

        if (request()->ajax()) {
            try {
                $input = $request->only(['actual_name', 'short_name', 'allow_decimal']);
                $business_id = $request->session()->get('user.business_id');

                $unit = Unit::where('business_id', $business_id)->findOrFail($id);
                $unit->actual_name = $input['actual_name'];
                $unit->short_name = $input['short_name'];
                $unit->allow_decimal = $input['allow_decimal'];

                if ($request->has('define_base_unit')) {
                    if (! empty($request->input('base_unit_id')) && ! empty($request->input('base_unit_multiplier'))) {
                        $base_unit_multiplier = $this->commonUtil->num_uf($request->input('base_unit_multiplier'));
                        if ($base_unit_multiplier != 0) {
                            $unit->base_unit_id = $request->input('base_unit_id');
                            $unit->base_unit_multiplier = $base_unit_multiplier;
                        }
                    }
                } else {
                    $unit->base_unit_id = null;
                    $unit->base_unit_multiplier = null;
                }

                $unit->save();

                $output = [
                    'success' => true,
                    'msg' => __('unit.updated_success'),
                ];
            } catch (\Exception $e) {
                Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    private function validateUnitForm(Request $request): void
    {
        $business_id = $request->session()->get('user.business_id');

        $request->validate([
            'actual_name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:50'],
            'allow_decimal' => ['required', 'in:0,1'],
            'base_unit_id' => [
                'nullable',
                'required_if:define_base_unit,1',
                Rule::exists('units', 'id')->where('business_id', $business_id),
            ],
            'base_unit_multiplier' => ['nullable', 'required_if:define_base_unit,1'],
        ]);
    }

    public function destroy($id)
    {
        if (! $this->user->can('unit.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = $this->user->business_id;

                $unit = Unit::where('business_id', $business_id)->findOrFail($id);

                $exists = Product::where('unit_id', $unit->id)
                    ->exists();
                if (! $exists) {
                    $unit->delete();
                    $output = [
                        'success' => true,
                        'msg' => __('unit.deleted_success'),
                    ];
                } else {
                    $output = [
                        'success' => false,
                        'msg' => __('lang_v1.unit_cannot_be_deleted'),
                    ];
                }
            } catch (\Exception $e) {
                Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }
}
