<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class ExpenseCategoryController extends Controller
{
    public $user;

    public function __construct()
    {
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $expense_category = ExpenseCategory::where('business_id', $business_id)
                ->select(['name', 'code', 'id']);

            return Datatables::of($expense_category)
                ->addColumn(
                    'action',
                    '<button type="button" data-href="{{action(\'ExpenseCategoryController@edit\', [$id])}}" class="btn btn-sm btn-outline-primary btn-modal" data-container=".expense_category_modal"><i class="fas fa-edit"></i>  @lang("messages.edit")</button>
                        &nbsp;
                        <button type="button" data-href="{{action(\'ExpenseCategoryController@destroy\', [$id])}}" class="btn btn-sm btn-outline-danger delete_expense_category"><i class="fas fa-trash"></i> @lang("messages.delete")</button>'
                )
                ->removeColumn('id')
                ->rawColumns([2])
                ->make(false);
        }

        return view('expense_category.index');
    }

    public function create()
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        return view('expense_category.create');
    }

    public function store(Request $request)
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['name', 'code']);
            $input['business_id'] = $request->session()->get('user.business_id');

            ExpenseCategory::create($input);
            $output = ['success' => true,
                'msg' => __('expense.added_success'),
            ];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function show(ExpenseCategory $expenseCategory)
    {
    }

    public function edit($id)
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $expense_category = ExpenseCategory::where('business_id', $business_id)->find($id);

            return view('expense_category.edit')
                ->with(compact('expense_category'));
        }
    }

    public function update(Request $request, $id)
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $input = $request->only(['name', 'code']);
                $business_id = $request->session()->get('user.business_id');

                $expense_category = ExpenseCategory::where('business_id', $business_id)->findOrFail($id);
                $expense_category->name = $input['name'];
                $expense_category->code = $input['code'];
                $expense_category->save();

                $output = ['success' => true,
                    'msg' => __('expense.updated_success'),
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

    public function destroy($id)
    {
        if (! ($this->user->can('expense.add') || $this->user->can('expense.edit'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $expense_category = ExpenseCategory::where('business_id', $business_id)->findOrFail($id);
                $expense_category->delete();

                $output = ['success' => true,
                    'msg' => __('expense.deleted_success'),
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
}
