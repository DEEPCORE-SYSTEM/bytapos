<?php

namespace Modules\Project\Http\Controllers;

use App\Models\User;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\View;
use Modules\Project\Entities\Project;
use Modules\Project\Entities\ProjectMember;
use Modules\Project\Entities\ProjectTask;
use Modules\Project\Utils\ProjectUtil;
use Yajra\DataTables\Facades\DataTables;

class TaskController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    protected $projectUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param CommonUtil, ProjectUtil, ModuleUtil
     * @return void
     */
    public function __construct(Util $commonUtil, ProjectUtil $projectUtil, ModuleUtil $moduleUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->projectUtil = $projectUtil;
        $this->moduleUtil = $moduleUtil;
        $this->priority_colors = ProjectTask::priorityColors();
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->commonUtil->is_admin(auth()->user(), $business_id);
        $user = request()->session()->get('user');
        $statuses = ProjectTask::taskStatuses();

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'project_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $project = null;
            $project_id = request()->integer('project_id');
            if ($project_id) {
                $project = $this->projectUtil->accessibleProject((int) $business_id, auth()->user(), $project_id);
            }

            $project_task = ProjectTask::with(['members', 'createdBy', 'project', 'comments'])
                ->where('business_id', $business_id)
                ->select('*');

            // if user is not admin get assiged task only
            $user_id = $user['id'];
            if (empty(request()->get('project_id')) && ! $is_admin) {
                $project_task->whereHas('members', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                });
            }

            // filter by project id
            if ($project_id) {
                $project_task->where('project_id', $project_id);
            }

            // filter by assigned to
            if (! empty(request()->get('user_id'))) {
                $user_id = request()->get('user_id');
                $project_task->whereHas('members', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                });
            }

            // filter by status
            if (! empty(request()->get('status'))) {
                $project_task->where('status', request()->get('status'));
            }

            // filter by priority
            if (! empty(request()->get('priority'))) {
                $project_task->where('priority', request()->get('priority'));
            }

            // filter by due date
            if (! empty(request()->get('due_date'))) {
                if (request()->get('due_date') == 'overdue') {
                    $project_task->where('due_date', '<', Carbon::today())
                        ->where('status', '!=', 'completed');
                } elseif (request()->get('due_date') == 'today') {
                    $project_task->where('due_date', Carbon::today())
                        ->where('status', '!=', 'completed');
                } elseif (request()->get('due_date') == 'less_than_one_week') {
                    $project_task->whereBetween('due_date', [Carbon::today(), Carbon::today()->addWeek()])
                        ->where('status', '!=', 'completed');
                }
            }

            // check if user can crud task
            $can_crud = $project && $this->canCrudTask($project);

            if (request()->get('task_view') == 'list_view') {
                return Datatables::of($project_task)
                    ->addColumn('action', function ($row) use ($can_crud) {
                        $html = '<div class="btn-group">
                                    <button class="btn btn-outline-info dropdown-toggle btn-sm" type="button"  data-bs-toggle="dropdown" aria-expanded="false">
                                        '.__('messages.action').'
                                        <span class="caret"></span>
                                        <span class="visually-hidden">'
                                           .__('messages.action').'
                                        </span>
                                    </button>
                                      <ul class="dropdown-menu dropdown-menu-start" role="menu">
                                       <li>
                                            <a data-href="'.action('\Modules\Project\Http\Controllers\TaskController@show', ['id' => $row->id, 'project_id' => $row->project_id]).'" class="cursor-pointer view_a_project_task">
                                                <i class="fa fa-eye"></i>
                                                '.__('messages.view').'
                                            </a>
                                        </li>
                                        <li>
                                            <a data-href="'.action('\Modules\Project\Http\Controllers\TaskController@getTaskStatus', ['id' => $row->id, 'project_id' => $row->project_id]).'"class="cursor-pointer change_status_of_project_task">
                                                <i class="fa fa-check"></i>
                                                '.__('project::lang.change_status').'
                                            </a>
                                        </li>';

                        if ($can_crud) {
                            $html .= '<li>
                                    <a data-href="'.action('\Modules\Project\Http\Controllers\TaskController@edit', ['id' => $row->id, 'project_id' => $row->project_id]).'" class="cursor-pointer edit_a_project_task">
                                        <i class="fa fa-edit"></i>
                                        '.__('messages.edit').'
                                    </a>
                                </li>
                                <li>
                                    <a data-href="'.action('\Modules\Project\Http\Controllers\TaskController@destroy', ['id' => $row->id, 'project_id' => $row->project_id]).'" class="cursor-pointer delete_a_project_task">
                                        <i class="fas fa-trash"></i>
                                        '.__('messages.delete').'
                                    </a>
                                </li>';
                        }

                        $html .= '</ul>
                                </div>';

                        return $html;
                    })
                    ->editColumn('priority', function ($row) {
                        $priority = __('project::lang.'.$row->priority);

                        $html = '<span class="badge '.$this->priority_colors[$row->priority].'">'.
                                $priority
                            .'</span>';

                        return $html;
                    })
                    ->editColumn('start_date', '
                            @if(isset($start_date))
                                {{@format_date($start_date)}}
                            @endif
                    ')
                    ->editColumn('due_date', '
                            @if(isset($due_date))
                                {{@format_date($due_date)}}
                            @endif
                    ')
                    ->editColumn('createdBy', function ($row) {
                        return optional($row->createdBy)->user_full_name;
                    })
                    ->editColumn('project', function ($row) {
                        return $row->project->name;
                    })
                    ->editColumn('members', function ($row) {
                        $html = '&nbsp;';
                        foreach ($row->members as $member) {
                            if (isset($member->media->display_url)) {
                                $html .= '<img class="user_avatar" src="'.$member->media->display_url.'" data-bs-toggle="tooltip" title="'.$member->user_full_name.'">';
                            } else {
                                $html .= '<img class="user_avatar" src="https://ui-avatars.com/api/?name='.$member->first_name.'" data-bs-toggle="tooltip" title="'.$member->user_full_name.'">';
                            }
                        }

                        return $html;
                    })
                    ->editColumn('status', function ($row) {
                        if ($row->status == 'completed') {
                            $status = __('project::lang.completed');
                            $bg = 'text-bg-success';
                        } elseif ($row->status == 'cancelled') {
                            $status = __('project::lang.cancelled');
                            $bg = 'text-bg-danger';
                        } elseif ($row->status == 'on_hold') {
                            $status = __('project::lang.on_hold');
                            $bg = 'text-bg-warning';
                        } elseif ($row->status == 'in_progress') {
                            $status = __('project::lang.in_progress');
                            $bg = 'text-bg-info';
                        } elseif ($row->status == 'not_started') {
                            $status = __('project::lang.not_started');
                            $bg = 'text-bg-danger';
                        }

                        $href = action("\Modules\Project\Http\Controllers\TaskController@getTaskStatus", ['id' => $row->id, 'project_id' => $row->project_id]);

                        $html = '<span class="badge cursor-pointer change_status_of_project_task '.$bg.'" data-href="'.$href.'">
                                '.
                                    $status
                                .'</span>';

                        return $html;
                    })
                    ->editColumn('subject', '
                            <a data-href="{{action("\Modules\Project\Http\Controllers\TaskController@show", ["id" => $id, "project_id" => $project_id])}}" class="cursor-pointer view_a_project_task text-black">
                                {{$subject}} <code>{{$task_id}}</code>
                            </a>
                        ')
                    ->removeColumn('id')
                    ->rawColumns(['action', 'project', 'subject', 'members', 'priority', 'start_date', 'due_date', 'status', 'createdBy'])
                    ->make(true);
            } elseif (request()->get('task_view') == 'kanban') {
                $project_task = $project_task->get()->groupBy('status');

                // sort array based on status
                $project_tasks = [];
                foreach ($statuses as $key => $value) {
                    if (! isset($project_task[$key])) {
                        $project_tasks[$key] = [];
                    } else {
                        $project_tasks[$key] = $project_task[$key];
                    }
                }

                $kanban_tasks = [];
                foreach ($project_tasks as $key => $tasks) {
                    // get all the card for particular board(status)
                    $cards = [];
                    foreach ($tasks as $task) {
                        $edit = '';
                        $delete = '';
                        if ($can_crud) {
                            $edit = action('\Modules\Project\Http\Controllers\TaskController@edit', ['id' => $task->id, 'project_id' => $task->project_id]);

                            $delete = action('\Modules\Project\Http\Controllers\TaskController@destroy', ['id' => $task->id, 'project_id' => $task->project_id]);
                        }

                        $view = action('\Modules\Project\Http\Controllers\TaskController@show', ['id' => $task->id, 'project_id' => $task->project_id]);

                        // if member then get their avatar
                        if ($task->members->count() > 0) {
                            $assigned_to = [];
                            foreach ($task->members as $member) {
                                if (isset($member->media->display_url)) {
                                    $assigned_to[$member->user_full_name] = $member->media->display_url;
                                } else {
                                    $assigned_to[$member->user_full_name] = 'https://ui-avatars.com/api/?name='.$member->first_name;
                                }
                            }
                        }

                        $cards[] = [
                            'id' => $task->id,
                            'title' => $task->subject,
                            'project_id' => $task->project_id,
                            'project' => $task->project->name,
                            'subtitle' => $task->task_id,
                            'viewUrl' => $view,
                            'viewUrlClass' => 'view_a_project_task',
                            'editUrl' => $edit,
                            'editUrlClass' => 'edit_a_project_task',
                            'deleteUrl' => $delete,
                            'deleteUrlClass' => 'delete_a_project_task',
                            'hasDescription' => ! empty($task->description) ?: false,
                            'hasComments' => ($task->comments->count() > 0) ?: false,
                            'dueDate' => $task->due_date,
                            'assigned_to' => $assigned_to,
                            'tags' => [__('project::lang.'.$task->priority)],
                        ];
                    }

                    // get all the card & board title for particular board(status)
                    $kanban_tasks[] = [
                        'id' => $key,
                        'title' => __('project::lang.'.$key),
                        'cards' => $cards,
                    ];
                }

                $output = [
                    'success' => true,
                    'project_tasks' => $kanban_tasks,
                    'msg' => __('lang_v1.success'),
                ];

                return $output;
            }
        }

        $business_id = request()->session()->get('user.business_id');
        $users = User::forDropdown($business_id, false);
        $priorities = ProjectTask::prioritiesDropdown();
        $due_dates = ProjectTask::dueDatesDropdown();

        // if not admin get assigned project for filter
        $user_id = null;
        if (! $is_admin) {
            $user_id = $user['id'];
        }

        $projects = Project::projectDropdown($business_id, $user_id);

        return view('project::my_task.index')
            ->with(compact('users', 'statuses', 'priorities', 'due_dates', 'projects', 'is_admin'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');
        $project_members = ProjectMember::projectMembersDropdown($project_id);
        $priorities = ProjectTask::prioritiesDropdown();
        $statuses = ProjectTask::taskStatuses();

        return view('project::task.create')
            ->with(compact('project_members', 'priorities', 'project_id', 'statuses'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'project_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:not_started,in_progress,on_hold,cancelled,completed'],
            'user_id' => ['nullable', 'array'],
            'user_id.*' => ['integer'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $validated['project_id']);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');
        $members = $this->validatedProjectMemberIds($project, $request->input('user_id', []));

        try {
            DB::beginTransaction();
            $input = $request->only('subject', 'project_id', 'description', 'priority', 'custom_field_1', 'custom_field_2', 'custom_field_3', 'custom_field_4', 'status');
            $input['start_date'] = ! empty($request->input('start_date')) ? $this->commonUtil->uf_date($request->input('start_date')) : null;
            $input['due_date'] = ! empty($request->input('due_date')) ? $this->commonUtil->uf_date($request->input('due_date')) : null;
            $input['created_by'] = $request->user()->id;
            $input['business_id'] = $business_id;
            $input['task_id'] = $this->projectUtil->generateTaskId($input['business_id'], $input['project_id']);

            $project_task = ProjectTask::create($input);
            $task_members = $project_task->members()->sync($members);

            // send notification to task members
            if (! empty($task_members['attached'])) {
                // check if user is a creator then don't notify him
                foreach ($task_members['attached'] as $key => $value) {
                    if ($value == $project_task->created_by) {
                        unset($task_members['attached'][$key]);
                    }
                }

                // Used for broadcast notification
                $project_task['title'] = __('project::lang.task');
                $project_task['body'] = strip_tags(__(
                    'project::lang.new_task_assgined_notification',
                    [
                        'created_by' => $request->user()->user_full_name,
                        'subject' => $project_task->subject,
                        'task_id' => $project_task->task_id,
                    ]
                ));
                $project_task['link'] = action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project_task->project_id]);

                $this->projectUtil->notifyUsersAboutAssignedTask($task_members['attached'], $project_task);
            }

            DB::commit();
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);

        $project_task = ProjectTask::with(['members', 'createdBy', 'project',
            'comments' => function ($query) {
                $query->latest();
            },
            'comments.media', 'comments.commentedBy', 'timeLogs', 'timeLogs.user'])
            ->where('project_id', $project_id)
            ->where('business_id', $business_id)
            ->findOrFail($id);

        $is_admin = $this->commonUtil->is_admin(auth()->user(), $business_id);
        $is_lead = (int) $project->lead_id === (int) auth()->id();

        $is_lead_or_admin = false;
        if ($is_admin || $is_lead) {
            $is_lead_or_admin = true;
        }

        $can_crud_timelog = $this->projectUtil->canMemberCrudTimelog($business_id, auth()->user()->id, $project_id);

        return view('project::task.show')
            ->with(compact('project_task', 'is_lead_or_admin', 'can_crud_timelog'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');
        $project_task = ProjectTask::with('members')
            ->where('project_id', $project_id)
            ->where('business_id', $business_id)
            ->findOrFail($id);

        $project_members = ProjectMember::projectMembersDropdown($project_id);
        $priorities = ProjectTask::prioritiesDropdown();
        $statuses = ProjectTask::taskStatuses();

        return view('project::task.edit')
            ->with(compact('project_members', 'priorities', 'project_task', 'statuses'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'project_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:not_started,in_progress,on_hold,cancelled,completed'],
            'user_id' => ['nullable', 'array'],
            'user_id.*' => ['integer'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $validated['project_id']);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');
        $members = $this->validatedProjectMemberIds($project, $request->input('user_id', []));

        try {
            DB::beginTransaction();
            $input = $request->only('subject', 'description', 'priority', 'custom_field_1', 'custom_field_2', 'custom_field_3', 'custom_field_4', 'status');
            $input['start_date'] = ! empty($request->input('start_date')) ? $this->commonUtil->uf_date($request->input('start_date')) : null;
            $input['due_date'] = ! empty($request->input('due_date')) ? $this->commonUtil->uf_date($request->input('due_date')) : null;
            $project_id = (int) $validated['project_id'];
            $project_task = ProjectTask::where('project_id', $project_id)
                ->where('business_id', $business_id)
                ->findOrFail($id);

            $project_task->update($input);
            $task_members = $project_task->members()->sync($members);

            // send notification to task members
            if (! empty($task_members['attached'])) {
                // check if user is a creator then don't notify him
                foreach ($task_members['attached'] as $key => $value) {
                    if ($value == $project_task->created_by) {
                        unset($task_members['attached'][$key]);
                    }
                }
                // Used for broadcast notification
                $project_task['title'] = __('project::lang.task');
                $project_task['body'] = strip_tags(__(
                    'project::lang.new_task_assgined_notification',
                    [
                        'created_by' => $request->user()->user_full_name,
                        'subject' => $project_task->subject,
                        'task_id' => $project_task->task_id,
                    ]
                ));
                $project_task['link'] = action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project_task->project_id]);

                $this->projectUtil->notifyUsersAboutAssignedTask($task_members['attached'], $project_task);
            }

            DB::commit();
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');

        try {
            $project_task = ProjectTask::where('project_id', $project_id)
                ->where('business_id', $business_id)
                ->findOrFail($id);

            $project_task->delete();

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * get task status for update.
     *
     * @return Response
     */
    public function getTaskStatus()
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $task_id = request()->integer('id');
        $project_id = request()->integer('project_id');
        $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        $statuses = ProjectTask::taskStatuses();
        $project_task = ProjectTask::where('project_id', $project_id)
            ->where('business_id', $business_id)
            ->findOrFail($task_id);

        return view('project::task.change_status')
            ->with(compact('project_task', 'statuses'));
    }

    /**
     * update task status
     *
     * @return Response
     */
    public function postTaskStatus($id)
    {
        request()->validate([
            'project_id' => ['required', 'integer'],
            'status' => ['required', 'in:not_started,in_progress,on_hold,cancelled,completed'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);

        try {
            $project_task = ProjectTask::where('project_id', $project_id)
                ->where('business_id', $business_id)
                ->findOrFail($id);

            $project_task->status = request()->input('status');
            $project_task->save();

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * update task description
     *
     * @return Response
     */
    public function postTaskDescription($id)
    {
        request()->validate([
            'project_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:20000'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = request()->integer('project_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        abort_unless($this->canCrudTask($project), 403, 'Unauthorized action.');

        try {
            $project_task = ProjectTask::where('project_id', $project_id)
                ->where('business_id', $business_id)
                ->findOrFail($id);

            $project_task->description = request()->input('description');
            $project_task->save();

            $project_task->refresh();

            // dynamically change description in task view
            $task_description_html = View::make('project::task.partials.edit_description')
                ->with(compact('project_task'))
                ->render();

            $output = [
                'success' => true,
                'task_description_html' => $task_description_html,
                'msg' => __('lang_v1.success'),
            ];
        } catch (Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    private function canCrudTask(Project $project): bool
    {
        if ($this->projectUtil->canManageProject((int) $project->business_id, auth()->user(), $project)) {
            return true;
        }

        return (bool) ($project->settings['members_crud_task'] ?? false)
            && $project->members()->where('users.id', auth()->id())->exists();
    }

    private function validatedProjectMemberIds(Project $project, array $memberIds): array
    {
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        if (empty($memberIds)) {
            return [];
        }

        $validIds = $project->members()->whereIn('users.id', $memberIds)->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        abort_unless(count($validIds) === count($memberIds), 422, 'One or more task members are invalid.');

        return $validIds;
    }
}
