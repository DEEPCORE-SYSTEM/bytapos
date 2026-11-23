<?php

namespace App\Http\Controllers;

use App\Models\Warranty;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Log;

class WarrantyController extends Controller
{
    public $user;

    public function __construct()
    {
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $warranties = Warranty::where('business_id', $business_id)
                ->select(['id', 'name', 'description', 'duration', 'duration_type']);

            return Datatables::of($warranties)
                ->addColumn(
                    'action',
                    '<button type="button" data-href="{{action(\'WarrantyController@edit\', [$id])}}" class="btn btn-sm btn-outline-primary btn-modal" data-container=".view_modal"><i class="fas fa-edit"></i> @lang("messages.edit")</button>'
                )
                ->removeColumn('id')
                ->editColumn('duration', function ($row) {
                    return $row->duration.' '.__('lang_v1.'.$row->duration_type);
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('warranties.index');
    }

    public function create()
    {
        return view('warranties.create');
    }

    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        try {
            $input = $request->only(['name', 'description', 'duration', 'duration_type']);
            $input['business_id'] = $business_id;

            $status = Warranty::create($input);

            $output = ['success' => true,
                'msg' => __('lang_v1.added_success'),
            ];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function show(Warranty $warranty)
    {
    }

    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $warranty = Warranty::where('business_id', $business_id)->find($id);

            return view('warranties.edit')
                ->with(compact('warranty'));
        }
    }

    public function update(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            try {
                $input = $request->only(['name', 'description', 'duration', 'duration_type']);

                $warranty = Warranty::where('business_id', $business_id)->findOrFail($id);

                $warranty->update($input);

                $output = ['success' => true,
                    'msg' => __('lang_v1.updated_success'),
                ];
            } catch (\Exception $e) {
                Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function destroy(Warranty $warranty)
    {
        if (! $this->user->can('warranty.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                // Verificar que la garantía pertenece al negocio
                if ($warranty->business_id != $business_id) {
                    abort(404);
                }
                $warranty->delete();

                $output = ['success' => true,
                    'msg' => __('lang_v1.deleted_success'),
                ];
            } catch (\Exception $e) {
                Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function restore($id)
    {
        if (! $this->user->can('warranty.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $warranty = Warranty::onlyTrashed()->findOrFail($id);
        $warranty->restore();
    }

    public function forceDelete($id)
    {
        if (! $this->user->can('warranty.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $warranty = Warranty::onlyTrashed()->findOrFail($id);
        $warranty->forceDelete();
    }
}
