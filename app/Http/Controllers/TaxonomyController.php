<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class TaxonomyController extends Controller
{
    protected $moduleUtil;

    public $user;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        $category_type = request()->get('type');
        if ($category_type == 'product' && ! $this->user->can('category.view') && ! $this->user->can('category.create')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $category = Category::where('business_id', $business_id)
                ->where('category_type', $category_type)
                ->select(['name', 'short_code', 'description', 'id', 'parent_id']);

            return Datatables::of($category)
                ->addColumn('action', function ($row) use ($category_type) {
                    $actions = [];
                    if ($category_type != 'product' || $this->user->can('category.update')) {
                        $actions[] = '<button type="button" data-href="'.action('TaxonomyController@edit', [$row->id]).'?type='.$category_type.'" class="btn btn-sm btn-outline-primary edit_category_button"><i class="fas fa-edit"></i> '.__('messages.edit').'</button>';
                    }
                    if ($category_type != 'product' || $this->user->can('category.delete')) {
                        $actions[] = '<button type="button" data-href="'.action('TaxonomyController@destroy', [$row->id]).'" class="btn btn-sm btn-outline-danger delete_category_button"><i class="fas fa-trash"></i> '.__('messages.delete').'</button>';
                    }

                    return empty($actions) ? '—' : '<div class="d-flex flex-wrap gap-1">'.implode('', $actions).'</div>';
                })
                ->editColumn('name', function ($row) {
                    if ($row->parent_id != 0) {
                        return '--'.$row->name;
                    } else {
                        return $row->name;
                    }
                })
                ->removeColumn('id')
                ->removeColumn('parent_id')
                ->rawColumns(['action'])
                ->make(true);
        }

        $module_category_data = $this->moduleUtil->getTaxonomyData($category_type);

        return view('taxonomy.index')->with(compact('module_category_data', 'module_category_data'));
    }

    public function create()
    {
        $category_type = request()->get('type');
        if ($category_type == 'product' && ! $this->user->can('category.create')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->session()->get('user.business_id');

        $module_category_data = $this->moduleUtil->getTaxonomyData($category_type);

        $categories = Category::where('business_id', $business_id)
            ->where('parent_id', 0)
            ->where('category_type', $category_type)
            ->select(['name', 'short_code', 'id'])
            ->get();

        $parent_categories = [];
        if (! empty($categories)) {
            foreach ($categories as $category) {
                $parent_categories[$category->id] = $category->name;
            }
        }

        return view('taxonomy.create')
            ->with(compact('parent_categories', 'module_category_data', 'category_type'));
    }

    public function store(Request $request)
    {
        $category_type = request()->input('category_type');
        if ($category_type == 'product' && ! $this->user->can('category.create')) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateTaxonomyForm($request, $category_type);

        try {
            $input = $request->only(['name', 'short_code', 'category_type', 'description']);
            if (! empty($request->input('add_as_sub_cat')) && $request->input('add_as_sub_cat') == 1 && ! empty($request->input('parent_id'))) {
                $input['parent_id'] = $request->input('parent_id');
            } else {
                $input['parent_id'] = 0;
            }
            $input['business_id'] = $request->session()->get('user.business_id');
            $input['created_by'] = $this->user->id;

            $category = Category::create($input);
            $output = ['success' => true,
                'data' => $category,
                'msg' => __('category.added_success'),
            ];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function show(Category $category)
    {
    }

    public function edit($id)
    {
        $category_type = request()->get('type');

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $category = Category::where('business_id', $business_id)->findOrFail($id);
            if ($category->category_type == 'product' && ! $this->user->can('category.update')) {
                abort(403, 'Unauthorized action.');
            }

            $module_category_data = $this->moduleUtil->getTaxonomyData($category_type);

            $parent_categories = Category::where('business_id', $business_id)
                ->where('parent_id', 0)
                ->where('category_type', $category_type)
                ->where('id', '!=', $id)
                ->pluck('name', 'id');
            $is_parent = false;

            if ($category->parent_id == 0) {
                $is_parent = true;
                $selected_parent = null;
            } else {
                $selected_parent = $category->parent_id;
            }

            return view('taxonomy.edit')
                ->with(compact('category', 'parent_categories', 'is_parent', 'selected_parent', 'module_category_data'));
        }
    }

    public function update(Request $request, $id)
    {
        if (request()->ajax()) {
            $business_id = $request->session()->get('user.business_id');
            $category = Category::where('business_id', $business_id)->findOrFail($id);
            if ($category->category_type == 'product' && ! $this->user->can('category.update')) {
                abort(403, 'Unauthorized action.');
            }

            $this->validateTaxonomyForm($request, $category->category_type, $category->id);

            try {
                $input = $request->only(['name', 'description']);
                $category->name = $input['name'];
                $category->description = $input['description'];
                $category->short_code = $request->input('short_code');

                if (! empty($request->input('add_as_sub_cat')) && $request->input('add_as_sub_cat') == 1 && ! empty($request->input('parent_id'))) {
                    $category->parent_id = $request->input('parent_id');
                } else {
                    $category->parent_id = 0;
                }
                $category->save();

                $output = ['success' => true,
                    'msg' => __('category.updated_success'),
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

    private function validateTaxonomyForm(Request $request, string $category_type, ?int $id = null): void
    {
        $business_id = $request->session()->get('user.business_id');
        $parent_rule = Rule::exists('categories', 'id')->where(function ($query) use ($business_id, $category_type, $id) {
            $query->where('business_id', $business_id)
                ->where('category_type', $category_type)
                ->where('parent_id', 0);
            if ($id !== null) {
                $query->where('id', '!=', $id);
            }
        });

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_code' => ['nullable', 'string', 'max:50'],
            'parent_id' => ['nullable', 'required_if:add_as_sub_cat,1', $parent_rule],
        ]);
    }

    public function destroy($id)
    {

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $category = Category::where('business_id', $business_id)->findOrFail($id);
                if ($category->category_type == 'product' && ! $this->user->can('category.delete')) {
                    abort(403, 'Unauthorized action.');
                }
                $category->delete();

                $output = ['success' => true,
                    'msg' => __('category.deleted_success'),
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

    public function getCategoriesApi()
    {
        try {
            $api_token = request()->header('API-TOKEN');

            $api_settings = $this->moduleUtil->getApiSettings($api_token);

            $categories = Category::catAndSubCategories($api_settings->business_id);
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return $this->respondWentWrong($e);
        }

        return $this->respond($categories);
    }

    public function getTaxonomyIndexPage(Request $request)
    {
        if (request()->ajax()) {
            $category_type = $request->get('category_type');
            $module_category_data = $this->moduleUtil->getTaxonomyData($category_type);

            return view('taxonomy.ajax_index')
                ->with(compact('module_category_data', 'category_type'));
        }
    }
}
