<?php

namespace Modules\Project\Http\Controllers;

use App\Models\Media;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\View;
use Modules\Project\Entities\ProjectTask;
use Modules\Project\Entities\ProjectTaskComment;
use Modules\Project\Notifications\NewCommentOnTaskNotification;
use Modules\Project\Utils\ProjectUtil;
use Notification;

class TaskCommentController extends Controller
{
    public function __construct(private ProjectUtil $projectUtil)
    {
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('project::index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return view('project::create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_task_id' => ['required', 'integer'],
            'comment' => ['required', 'string', 'max:5000'],
            'file_name' => ['nullable', 'array', 'max:10'],
            'file_name.*' => ['nullable', 'string', 'max:1000'],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $project_task = ProjectTask::where('business_id', $business_id)->findOrFail($validated['project_task_id']);
        $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $project_task->project_id);
        $file_names = [];
        if (! empty($request->get('file_name')[0])) {
            $file_names = array_values(array_filter(explode(',', $request->get('file_name')[0])));
            $pending_files = $request->session()->get('project_comment_uploads', []);
            abort_unless(empty(array_diff($file_names, $pending_files)), 422, 'Invalid comment attachment.');
        }

        try {
            $input = $request->only('comment');
            $input['commented_by'] = auth()->id();
            $project_comment = $project_task->comments()->create($input);

            if (! empty($file_names)) {
                $pending_files = $request->session()->get('project_comment_uploads', []);
                Media::attachMediaToModel($project_comment, $business_id, $file_names);
                $request->session()->put('project_comment_uploads', array_values(array_diff($pending_files, $file_names)));
            }

            // send notification to task member
            if (! empty($project_comment)) {
                $members = $project_task->members->pluck('id')->toArray();

                // check if user is a commentor then don't notify him
                foreach ($members as $key => $value) {
                    if ($value == $input['commented_by']) {
                        unset($members[$key]);
                    }
                }

                // Used for broadcast notification
                $project_comment['title'] = __('project::lang.new_comment');
                $project_comment['body'] = strip_tags(__(
                    'project::lang.new_comment_on_task_notification',
                    [
                        'commented_by' => $request->user()->user_full_name,
                        'subject' => $project_task->subject,
                        'task_id' => $project_task->task_id,
                    ]
                ));
                $project_comment['link'] = action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project_task->project_id]);

                if (! empty($members)) {
                    $notifiable_users = User::where('business_id', $business_id)->whereIn('id', $members)->get();
                    Notification::send($notifiable_users, new NewCommentOnTaskNotification($project_task, $project_comment));
                }
            }

            $comments[] = ProjectTaskComment::with('media', 'commentedBy')
                ->findOrFail($project_comment->id);

            // dynamically view task comment
            $comment_html = View::make('project::task.partials.comment')
                ->with(compact('comments'))
                ->render();

            $output = [
                'success' => true,
                'comment_html' => $comment_html,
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
    public function edit()
    {
        return view('project::edit');
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        if (request()->ajax()) {
            request()->validate(['task_id' => ['required', 'integer']]);
            $business_id = (int) request()->session()->get('user.business_id');
            $task_id = request()->integer('task_id');
            $task = ProjectTask::where('business_id', $business_id)->findOrFail($task_id);
            $project = $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $task->project_id);
            $comment = ProjectTaskComment::where('project_task_id', $task_id)->findOrFail($id);
            abort_unless(
                (int) $comment->commented_by === (int) auth()->id()
                || $this->projectUtil->canManageProject($business_id, auth()->user(), $project),
                403,
                'Unauthorized action.'
            );

            try {
                foreach ($comment->media as $media) {
                    Media::deleteMedia($business_id, $media->id);
                }
                $comment->delete();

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
    }

    public function postMedia(Request $request)
    {
        $validated = $request->validate([
            'project_task_id' => ['required', 'integer'],
            'file' => ['required', 'array', 'max:1'],
            'file.0' => ['required', 'file', 'max:'.(int) ceil(config('constants.document_size_limit') / 1024)],
        ]);
        $business_id = (int) request()->session()->get('user.business_id');
        $task = ProjectTask::where('business_id', $business_id)->findOrFail($validated['project_task_id']);
        $this->projectUtil->accessibleProject($business_id, auth()->user(), (int) $task->project_id);

        try {
            $file = $request->file('file')[0];

            $file_name = Media::uploadFile($file);
            abort_if(empty($file_name), 422, 'Invalid attachment.');
            $pending_files = $request->session()->get('project_comment_uploads', []);
            $pending_files[] = $file_name;
            $request->session()->put('project_comment_uploads', array_slice(array_values(array_unique($pending_files)), -10));

            $output = [
                'success' => true,
                'file_name' => $file_name,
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
}
