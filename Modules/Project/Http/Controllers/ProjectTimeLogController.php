<?php

namespace Modules\Project\Http\Controllers;

use App\Utils\Util;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\View;
use Modules\Project\Entities\Project;
use Modules\Project\Entities\ProjectMember;
use Modules\Project\Entities\ProjectTask;
use Modules\Project\Entities\ProjectTimeLog;
use Modules\Project\Utils\ProjectUtil;
use Yajra\DataTables\Facades\DataTables;

class ProjectTimeLogController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    protected $projectUtil;

    /**
     * Constructor
     *
     * @param CommonUtil
     * @return void
     */
    public function __construct(Util $commonUtil, ProjectUtil $projectUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->projectUtil = $projectUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $project_id = request()->integer('project_id');
            $project = $this->projectUtil->accessibleProject((int) $business_id, auth()->user(), $project_id);

            $project_task_time_logs = ProjectTimeLog::where('project_id', $project_id)
                ->with('task', 'user', 'project')
                ->select('*');

            // check permission for crud time log
            $can_crud = $this->canCrudTimeLog($project);

            return Datatables::of($project_task_time_logs)
                ->addColumn('action', function ($row) use ($can_crud) {
                    $html = '<div class="btn-group">
                                    <button class="btn btn-outline-info dropdown-toggle btn-sm" type="button"  data-bs-toggle="dropdown" aria-expanded="false">
                                        '.__('messages.action').'
                                        <span class="caret"></span>
                                        <span class="visually-hidden">
                                        '.__('messages.action').'
                                        </span>
                                    </button>
                                    ';

                    if ($can_crud) {
                        $html .= '<ul class="dropdown-menu dropdown-menu-start" role="menu">
                                <li>
                                    <a data-href="'.action('\Modules\Project\Http\Controllers\ProjectTimeLogController@edit', ['id' => $row->id, 'project_id' => $row->project_id]).'" class="cursor-pointer time_log_btn">
                                        <i class="fa fa-edit"></i>
                                        '.__('messages.edit').'
                                    </a>
                                </li>
                                <li>
                                    <a data-href="'.action('\Modules\Project\Http\Controllers\ProjectTimeLogController@destroy', ['id' => $row->id]).'"  id="delete_a_time_log" class="cursor-pointer">
                                        <i class="fas fa-trash"></i>
                                        '.__('messages.delete').'
                                    </a>
                                </li>
                                </ul>';
                    }

                    $html .= '
                                </div>';

                    return $html;
                })
                ->editColumn('task', function ($row) {
                    $task = '';
                    if (! empty($row->task)) {
                        $html = ' <code>('.$row->task->task_id.')</code>';
                        $task = $row->task->subject.$html;
                    }

                    return $task;
                })
                ->editColumn('start_datetime', '
                    {{@format_datetime($start_datetime)}}
                ')
                ->editColumn('end_datetime', '
                    {{@format_datetime($end_datetime)}}
                ')
                ->editColumn('work_hour', function ($row) {
                    $start_datetime = Carbon::parse($row->start_datetime);
                    $end_datetime = Carbon::parse($row->end_datetime);

                    return $start_datetime->diffForHumans($end_datetime, true);
                })
                ->editColumn('user', function ($row) {
                    return optional($row->user)->user_full_name;
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'task', 'start_datetime', 'end_datetime', 'work_hour', 'user'])
                ->make(true);
        }

        return view('project::time_logs.index');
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
        abort_unless($this->canCrudTimeLog($project), 403, 'Unauthorized action.');
        $task_id = request()->integer('task_id') ?: null;
        if ($task_id) {
            ProjectTask::where('business_id', $business_id)->where('project_id', $project_id)->findOrFail($task_id);
        }

        $project_tasks = ProjectTask::taskDropdown($project_id);
        $project_members = ProjectMember::projectMembersDropdown($project_id);

        // check if user is admin/lead & can add time log for other user
        $is_admin = $this->commonUtil->is_admin(auth()->user(), $business_id);
        $is_lead = $this->projectUtil->isProjectLead(auth()->user()->id, $project_id);

        $is_lead_or_admin = false;
        if ($is_admin || $is_lead) {
            $is_lead_or_admin = true;
        }

        $added_from = request()->input('added_from');

        return view('project::time_logs.create')
            ->with(compact('project_tasks', 'project_id', 'project_members', 'is_lead_or_admin', 'added_from', 'task_id'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer'],
            'project_task_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'start_datetime' => ['required', 'string', 'max:50'],
            'end_datetime' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:5000'],
            'added_from' => ['nullable', 'in:task,project'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $validated['project_id']);
        abort_unless($this->canCrudTimeLog($project), 403, 'Unauthorized action.');
        if (! empty($validated['project_task_id'])) {
            ProjectTask::where('business_id', $business_id)
                ->where('project_id', $project->id)
                ->findOrFail($validated['project_task_id']);
        }
        $is_manager = $this->projectUtil->canManageProject($business_id, auth()->user(), $project);
        $user_id = $is_manager ? (int) ($validated['user_id'] ?? auth()->id()) : (int) auth()->id();
        abort_unless($project->members()->where('users.id', $user_id)->exists(), 422, 'Invalid project member.');

        try {
            $input = $request->only('project_id', 'project_task_id', 'note');

            $input['start_datetime'] = $this->commonUtil->uf_date($request->input('start_datetime'), true);
            $input['end_datetime'] = $this->commonUtil->uf_date($request->input('end_datetime'), true);
            $input['created_by'] = $request->session()->get('user.id');

            // check if time log is creating by admin/lead
            $input['user_id'] = $user_id;

            ProjectTimeLog::create($input);

            $task_timelog_html = '';
            $added_from = $request->get('added_from');
            if (! empty($added_from) && $added_from == 'task') {
                $project_task = ProjectTask::with(['timeLogs', 'timeLogs.user'])
                    ->where('business_id', $business_id)
                    ->where('project_id', $input['project_id'])
                    ->findOrFail($input['project_task_id']);

                $task_timelog_html = View::make('project::task.partials.time_log_table_body')
                    ->with(compact('project_task'))
                    ->render();
            }

            $output = [
                'success' => true,
                'task_timelog_html' => $task_timelog_html,
                'added_from' => $added_from,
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
     * Show the specified resource.
     *
     * @return Response
     */
    public function show()
    {
        return view('project::show');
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
        abort_unless($this->canCrudTimeLog($project), 403, 'Unauthorized action.');

        $project_tasks = ProjectTask::taskDropdown($project_id);
        $project_task_time_log = ProjectTimeLog::where('project_id', $project_id)
            ->findOrFail($id);
        $project_members = ProjectMember::projectMembersDropdown($project_id);
        // check if user is admin/lead & can add time log for other user
        $is_admin = $this->commonUtil->is_admin(auth()->user(), $business_id);
        $is_lead = $this->projectUtil->isProjectLead(auth()->user()->id, $project_id);

        $is_lead_or_admin = false;
        if ($is_admin || $is_lead) {
            $is_lead_or_admin = true;
        }

        return view('project::time_logs.edit')
            ->with(compact('project_tasks', 'project_task_time_log', 'is_lead_or_admin', 'project_members'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer'],
            'project_task_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'start_datetime' => ['nullable', 'string', 'max:50'],
            'end_datetime' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project_id = (int) $validated['project_id'];
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), $project_id);
        abort_unless($this->canCrudTimeLog($project), 403, 'Unauthorized action.');
        if (! empty($validated['project_task_id'])) {
            ProjectTask::where('business_id', $business_id)->where('project_id', $project_id)->findOrFail($validated['project_task_id']);
        }
        $is_manager = $this->projectUtil->canManageProject($business_id, auth()->user(), $project);
        $user_id = $is_manager ? (int) ($validated['user_id'] ?? auth()->id()) : (int) auth()->id();
        abort_unless($project->members()->where('users.id', $user_id)->exists(), 422, 'Invalid project member.');

        try {
            $input = $request->only('note', 'project_task_id');

            if (! empty($request->input('start_datetime'))) {
                $input['start_datetime'] = $this->commonUtil->uf_date($request->input('start_datetime'), true);
            }

            if (! empty($request->input('end_datetime'))) {
                $input['end_datetime'] = $this->commonUtil->uf_date($request->input('end_datetime'), true);
            }

            // check if time log is creating by admin/lead
            $input['user_id'] = $user_id;

            $project_task_time_log = ProjectTimeLog::where('project_id', $project_id)
                ->findOrFail($id);

            $project_task_time_log->update($input);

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
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $project_task_time_log = ProjectTimeLog::whereHas(
            'project',
            fn ($query) => $query->where('business_id', $business_id)
        )->findOrFail($id);
        $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $project_task_time_log->project_id);
        abort_unless($this->canCrudTimeLog($project), 403, 'Unauthorized action.');

        try {
            $project_task_time_log->delete();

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

    private function canCrudTimeLog(Project $project): bool
    {
        if ($this->projectUtil->canManageProject((int) $project->business_id, auth()->user(), $project)) {
            return true;
        }

        return (bool) ($project->settings['members_crud_timelog'] ?? false)
            && $project->members()->where('users.id', auth()->id())->exists();
    }
}
