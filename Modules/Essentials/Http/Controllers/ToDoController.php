<?php

namespace Modules\Essentials\Http\Controllers;

use App\Models\Media;
use App\Models\User;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\Essentials\Entities\EssentialsTodoComment;
use Modules\Essentials\Entities\ToDo;
use Modules\Essentials\Notifications\NewTaskCommentNotification;
use Modules\Essentials\Notifications\NewTaskDocumentNotification;
use Modules\Essentials\Notifications\NewTaskNotification;
use Modules\Spreadsheet\Entities\SheetRelateToTodo;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class ToDoController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param CommonUtil
     * @return void
     */
    public function __construct(Util $commonUtil, ModuleUtil $moduleUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->moduleUtil = $moduleUtil;

        $this->priority_colors = [
            'low' => 'text-bg-success',
            'medium' => 'text-bg-warning',
            'high' => 'text-bg-info',
            'urgent' => 'text-bg-danger',
        ];

        $this->status_colors = [
            'new' => 'text-bg-warning',
            'in_progress' => 'text-bg-info',
            'on_hold' => 'text-bg-danger',
            'completed' => 'text-bg-success',
        ];
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        $auth_id = auth()->user()->id;

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        if (request()->ajax()) {
            $todos = ToDo::where('business_id', $business_id)
                ->with(['users', 'assigned_by'])
                ->select('*');

            if (! empty($request->priority)) {
                $todos->where('priority', $request->priority);
            }

            if (! empty($request->status)) {
                $todos->where('status', $request->status);
            }

            // If not admin show only assigned task
            if (! $is_admin) {
                $todos->where(function ($query) use ($auth_id) {
                    $query->where('created_by', $auth_id)
                        ->orWhereHas('users', function ($q) use ($auth_id) {
                            $q->where('user_id', $auth_id);
                        });
                });
            }

            // Filter by user id.
            if (! empty($request->user_id)) {
                $user_id = $request->user_id;
                $todos->whereHas('users', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                });
            }

            // Filter by date.
            if (! empty($request->start_date) && ! empty($request->end_date)) {
                $start = $request->start_date;
                $end = $request->end_date;
                $todos->whereDate('date', '>=', $start)
                    ->whereDate('date', '<=', $end);
            }

            return Datatables::of($todos)
                ->addColumn(
                    'action',
                    function ($row) use ($is_admin, $auth_id) {
                        $html = '<div class="btn-group">
                            <button type="button" class="btn btn-outline-info dropdown-toggle btn-sm" data-bs-toggle="dropdown" aria-expanded="false">'.__('messages.actions').'<span class="caret"></span><span class="visually-hidden">Toggle Dropdown</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" role="menu">
                            <li><a class="dropdown-item btn-modal" href="#" data-href="'.action('\Modules\Essentials\Http\Controllers\ToDoController@edit', [$row->id]).'" data-container="#task_modal"><i class="fas fa-edit"></i> '.__('messages.edit').'</a></li>';

                        if ($is_admin || $row->created_by == $auth_id) {
                            $html .= '<li><a class="dropdown-item delete_task" href="#" data-href="'.action('\Modules\Essentials\Http\Controllers\ToDoController@destroy', [$row->id]).'" ><i class="fa fa-trash"></i> '.__('messages.delete').'</a></li>';
                        }

                        $html .= '<li><a class="dropdown-item" href="'.action('\Modules\Essentials\Http\Controllers\ToDoController@show', [$row->id]).'" ><i class="fa fa-eye"></i> '.__('messages.view').'</a></li>';

                        $html .= '<li><a href="#" class="dropdown-item change_status" data-status="'.$row->status.'" data-task_id="'.$row->id.'"><i class="fas fa-check-circle"></i> '.__('essentials::lang.change_status').'</a></li></ul></div>';

                        return $html;
                    }
                )
                ->editColumn('task', function ($row) use ($priorities) {
                    $html = '<a href="'.action('\Modules\Essentials\Http\Controllers\ToDoController@show', [$row->id]).'" >'.e($row->task).'</a> <br>
                        <a data-href="'.action('\Modules\Essentials\Http\Controllers\ToDoController@viewSharedDocs', [$row->id]).'" class="btn btn-outline-primary btn-sm view-shared-docs">'.__('essentials::lang.docs').'</a>';

                    if (! empty($row->priority)) {
                        $bg_color = ! empty($this->priority_colors[$row->priority]) ? $this->priority_colors[$row->priority] : 'text-bg-secondary';

                        $html .= ' &nbsp; <span class="badge '.$bg_color.'"> '.$priorities[$row->priority].'</span>';
                    }

                    return $html;
                })
                ->addColumn('assigned_by', function ($row) {
                    return optional($row->assigned_by)->user_full_name;
                })
                ->editColumn('users', function ($row) {
                    $users = [];
                    foreach ($row->users as $user) {
                        $users[] = $user->user_full_name;
                    }

                    return implode(', ', $users);
                })
                ->editColumn('created_at', '{{@format_datetime($created_at)}}')
                ->editColumn('date', '{{@format_datetime($date)}}')
                ->editColumn('end_date', '@if(!empty($end_date)) {{@format_datetime($end_date)}} @endif')
                ->editColumn('status', function ($row) use ($task_statuses) {
                    $html = '';
                    if (! empty($task_statuses[$row->status])) {
                        $bg_color = ! empty($this->status_colors[$row->status]) ? $this->status_colors[$row->status] : 'text-bg-secondary';

                        $html = '<a href="#" class="change_status" data-status="'.$row->status.'" data-task_id="'.$row->id.'"><span class="badge '.$bg_color.'"> '.$task_statuses[$row->status].'</span></a>';
                    }

                    return $html;
                })
                ->removeColumn('id')
                ->rawColumns(['task', 'action', 'status'])
                ->make(true);
        }

        $users = [];
        if (auth()->user()->can('essentials.assign_todos')) {
            $users = User::forDropdown($business_id, false);
        }

        return view('essentials::todo.index')->with(compact('users', 'task_statuses', 'priorities'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $users = [];
        if (auth()->user()->can('essentials.assign_todos')) {
            $users = User::forDropdown($business_id, false);
        }
        if (! empty(request()->input('from_calendar'))) {
            $users = [];
        }

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        return view('essentials::todo.create')->with(compact('users', 'task_statuses', 'priorities'));
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        $query = ToDo::where('business_id', $business_id)
            ->with([
                'assigned_by',
                'comments',
                'comments.added_by',
                'media',
                'users',
                'media.uploaded_by_user',
            ]);

        // If not admin show only assigned task
        if (! $is_admin) {
            $query->where(function ($query) {
                $query->where('created_by', auth()->user()->id)
                    ->orWhereHas('users', function ($q) {
                        $q->where('user_id', auth()->user()->id);
                    });
            });
        }

        $todo = $query->findOrFail($id);

        $users = [];
        foreach ($todo->users as $user) {
            $users[] = $user->user_full_name;
        }
        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        $activities = Activity::forSubject($todo)
            ->with(['causer', 'subject'])
            ->latest()
            ->get();

        return view('essentials::todo.view')->with(compact(
            'todo',
            'users',
            'task_statuses',
            'priorities',
            'activities'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $user_id = auth()->user()->id;
        $query = ToDo::where('business_id', $business_id);

        // Non admin can update only assigned tasks
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! $is_admin) {
            $query->where(function ($query) {
                $query->where('created_by', auth()->user()->id)
                    ->orWhereHas('users', function ($q) {
                        $q->where('user_id', auth()->user()->id);
                    });
            });
        }

        $todo = $query->with(['users'])->findOrFail($id);

        $users = [];
        if (auth()->user()->can('essentials.assign_todos')) {
            $users = User::forDropdown($business_id, false);
        }
        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        return view('essentials::todo.edit')->with(compact('users', 'todo', 'task_statuses', 'priorities'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $request->validate([
                'task' => ['required', 'string', 'max:255'],
                'date' => ['required', 'string', 'max:50'],
                'end_date' => ['nullable', 'string', 'max:50'],
                'description' => ['nullable', 'string', 'max:5000'],
                'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:100000'],
                'priority' => ['nullable', Rule::in(array_keys(ToDo::getTaskPriorities()))],
                'status' => ['nullable', Rule::in(array_keys(ToDo::getTaskStatus()))],
                'users' => ['nullable', 'array', 'max:500'],
                'users.*' => ['integer', 'distinct'],
            ]);
            try {
                $created_by = $request->session()->get('user.id');
                $input = $request->only(
                    'task',
                    'date',
                    'description',
                    'estimated_hours',
                    'priority',
                    'status',
                    'end_date'
                );

                $input['date'] = $this->commonUtil->uf_date($input['date'], true);
                $input['end_date'] = ! empty($input['end_date']) ? $this->commonUtil->uf_date($input['end_date'], true) : null;
                $input['business_id'] = $business_id;
                $input['created_by'] = $created_by;
                $input['status'] = ! empty($input['status']) ? $input['status'] : 'new';

                $users = $request->input('users');
                // Can add only own tasks if permission not given
                if (! auth()->user()->can('essentials.assign_todos') || empty($users)) {
                    $users = [$created_by];
                } else {
                    $users = $this->validatedBusinessUserIds((array) $users, (int) $business_id);
                }

                $ref_count = $this->commonUtil->setAndGetReferenceCount('essentials_todos');
                // Generate reference number
                $settings = request()->session()->get('business.essentials_settings');
                $settings = ! empty($settings) ? json_decode($settings, true) : [];
                $prefix = ! empty($settings['essentials_todos_prefix']) ? $settings['essentials_todos_prefix'] : '';
                $input['task_id'] = $this->commonUtil->generateReferenceNumber('essentials_todos', $ref_count, null, $prefix);

                $to_dos = ToDo::create($input);

                $to_dos->users()->sync($users);

                // Exclude created user from notification
                $users = $to_dos->users->filter(function ($item) use ($created_by) {
                    return $item->id != $created_by;
                });

                $this->commonUtil->activityLog($to_dos, 'added');

                \Notification::send($users, new NewTaskNotification($to_dos));

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                    'todo_id' => $to_dos->id,
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $updateRules = [
                'end_date' => ['nullable', 'string', 'max:50'],
                'description' => ['nullable', 'string', 'max:5000'],
                'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:100000'],
                'priority' => ['nullable', Rule::in(array_keys(ToDo::getTaskPriorities()))],
                'status' => ['required', Rule::in(array_keys(ToDo::getTaskStatus()))],
                'users' => ['nullable', 'array', 'max:500'],
                'users.*' => ['integer', 'distinct'],
            ];
            if (! $request->has('only_status')) {
                $updateRules['task'] = ['required', 'string', 'max:255'];
                $updateRules['date'] = ['required', 'string', 'max:50'];
            }
            $request->validate($updateRules);
            try {
                if (! $request->has('only_status')) {
                    $input = $request->only(
                        'task',
                        'date',
                        'description',
                        'estimated_hours',
                        'priority',
                        'status',
                        'end_date'
                    );

                    $input['date'] = $this->commonUtil->uf_date($input['date'], true);
                    $input['end_date'] = ! empty($input['end_date']) ? $this->commonUtil->uf_date($input['end_date'], true) : null;

                    $input['status'] = ! empty($input['status']) ? $input['status'] : 'new';
                } else {
                    $input = ['status' => ! empty($request->input('status')) ? $request->input('status') : null];
                }

                $query = ToDo::where('business_id', $business_id);

                // Non admin can update only assigned tasks
                $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
                if (! $is_admin) {
                    $query->where(function ($query) {
                        $query->where('created_by', auth()->user()->id)
                            ->orWhereHas('users', function ($q) {
                                $q->where('user_id', auth()->user()->id);
                            });
                    });
                }

                $todo = $query->findOrFail($id);

                $todo_before = $todo->replicate();

                $todo->update($input);

                if (auth()->user()->can('essentials.assign_todos') && ! $request->has('only_status')) {
                    $users = $this->validatedBusinessUserIds((array) $request->input('users', []), (int) $business_id);
                    $todo->users()->sync($users);
                }

                $this->commonUtil->activityLog($todo, 'edited', $todo_before);

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

                $todo = ToDo::where('business_id', $business_id);
                // Can destroy only own created tasks if not admin
                if (! $is_admin) {
                    $todo->where('created_by', auth()->user()->id);
                }
                $todo->where('id', $id)
                    ->delete();

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Add comment to the task
     *
     * @return Response
     */
    public function addComment(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $input = $request->validate([
                    'task_id' => ['required', 'integer'],
                    'comment' => ['required', 'string', 'max:5000'],
                ]);
                $query = ToDo::where('business_id', $business_id)
                    ->with('users');
                $auth_id = auth()->user()->id;

                // Non admin can add comment to only assigned tasks
                $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
                if (! $is_admin) {
                    $query->where(function ($query) {
                        $query->where('created_by', auth()->user()->id)
                            ->orWhereHas('users', function ($q) {
                                $q->where('user_id', auth()->user()->id);
                            });
                    });
                }

                $todo = $query->findOrFail($input['task_id']);

                $input['comment_by'] = $auth_id;

                $comment = EssentialsTodoComment::create($input);

                $comment_html = View::make('essentials::todo.comment')
                    ->with(compact('comment'))
                    ->render();
                $output = [
                    'success' => true,
                    'comment_html' => $comment_html,
                    'msg' => __('lang_v1.success'),
                ];

                // Remove auth user from users collection
                $users = $todo->users->filter(function ($user) use ($auth_id) {
                    return $user->id != $auth_id;
                });

                \Notification::send($users, new NewTaskCommentNotification($comment));
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Upload documents for a task
     *
     * @return Response
     */
    public function uploadDocument(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'task_id' => ['required', 'integer'],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*' => ['required', 'file', 'max:'.(int) ceil(config('constants.document_size_limit') / 1024)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $task_id = $validated['task_id'];
            $query = ToDo::with('users')->where('business_id', $business_id);
            $auth_id = auth()->user()->id;

            // Non admin can add comment to only assigned tasks
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            if (! $is_admin) {
                $query->where(function ($query) {
                    $query->where('created_by', auth()->user()->id)
                        ->orWhereHas('users', function ($q) {
                            $q->where('user_id', auth()->user()->id);
                        });
                });
            }

            $todo = $query->findOrFail($task_id);

            foreach ($request->file('documents', []) as $file) {
                $path = Media::uploadPrivateFile($file, 'essentials/todo/'.$business_id.'/'.$todo->id);
                abort_unless($path, 422, 'Uno de los archivos no es válido.');
                $todo->media()->save(new Media([
                    'file_name' => $path,
                    'business_id' => $business_id,
                    'description' => $validated['description'] ?? null,
                    'uploaded_by' => $auth_id,
                    'model_media_type' => 'private_todo_document',
                ]));
            }

            // Remove auth user from users collection
            $users = $todo->users->filter(function ($user) use ($auth_id) {
                return $user->id != $auth_id;
            });

            $data = [
                'task_id' => $todo->task_id,
                'uploaded_by' => $auth_id,
                'id' => $todo->id,
                'uploaded_by_user_name' => auth()->user()->user_full_name,
            ];

            \Notification::send($users, new NewTaskDocumentNotification($data));

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return back()->with('status', $output);
    }

    /**
     * Delete comment of a task
     *
     * @param  int  $id
     * @return Response
     */
    public function deleteComment($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $comment = EssentialsTodoComment::where('comment_by', auth()->id())->findOrFail($id);
            $this->accessibleTodoQuery((int) $business_id)->findOrFail($comment->task_id);
            $comment->delete();
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Delete comment of a task
     *
     * @param  int  $id
     * @return Response
     */
    public function deleteDocument($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $media = Media::where('business_id', $business_id)->findOrFail($id);
            if ($media->model_type == 'Modules\Essentials\Entities\ToDo') {
                $todo = $this->accessibleTodoQuery((int) $business_id)->findOrFail($media->model_id);

                $isAdmin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
                abort_unless($isAdmin || (int) $media->uploaded_by === (int) auth()->id() || (int) $todo->created_by === (int) auth()->id(), 403);
                $this->deleteTodoMediaFile($media);
                $media->delete();
            }
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function viewSharedDocs($id)
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $todo = $this->accessibleTodoQuery((int) $business_id)->with('media')->findOrFail($id);

            $sheets = SheetRelateToTodo::join('sheet_spreadsheets as SS', 'sheet_relate_to_todos.sheet_id', '=', 'SS.id')
                ->where('sheet_relate_to_todos.todo_id', $id)
                ->where('sheet_relate_to_todos.business_id', $business_id)
                ->select('SS.id as sheet_id', 'SS.name as sheet_name')
                ->get();

            return view('essentials::todo.view_shared_docs')
                ->with(compact('sheets', 'todo'));
        }
    }

    public function downloadDocument($id)
    {
        $businessId = (int) request()->session()->get('user.business_id');
        $media = Media::where('business_id', $businessId)
            ->where('model_type', ToDo::class)
            ->findOrFail($id);
        $this->accessibleTodoQuery($businessId)->findOrFail($media->model_id);

        $isPrivate = $media->model_media_type === 'private_todo_document';
        $disk = $isPrivate ? 'private' : 'local';
        $path = $isPrivate ? $media->file_name : 'media/'.basename($media->file_name);
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, $media->display_name, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function accessibleTodoQuery(int $businessId)
    {
        $query = ToDo::where('business_id', $businessId);
        if (! $this->moduleUtil->is_admin(auth()->user(), $businessId)) {
            $query->where(function ($access) {
                $access->where('created_by', auth()->id())
                    ->orWhereHas('users', fn ($users) => $users->where('user_id', auth()->id()));
            });
        }

        return $query;
    }

    private function validatedBusinessUserIds(array $userIds, int $businessId): array
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $validIds = User::where('business_id', $businessId)
            ->whereIn('id', $userIds)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        abort_unless(count($validIds) === count($userIds), 422, 'Uno o más usuarios no pertenecen a esta empresa.');

        return $validIds;
    }

    private function deleteTodoMediaFile(Media $media): void
    {
        if ($media->model_media_type === 'private_todo_document') {
            Storage::disk('private')->delete($media->file_name);
        } else {
            Storage::disk('local')->delete('media/'.basename($media->file_name));
        }
    }
}
