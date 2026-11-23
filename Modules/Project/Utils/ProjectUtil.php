<?php

namespace Modules\Project\Utils;

use App\Models\User;
use App\Utils\Util;
use Modules\Project\Entities\Project;
use Modules\Project\Notifications\NewProjectAssignedNotification;
use Modules\Project\Notifications\NewTaskAssignedNotification;
use Notification;

class ProjectUtil extends Util
{
    public function accessibleProjects(int $businessId, User $user)
    {
        $query = Project::where('business_id', $businessId);
        if (! $user->can('superadmin') && ! $this->is_admin($user, $businessId)) {
            $query->where(function ($access) use ($user) {
                $access->where('created_by', $user->id)
                    ->orWhere('lead_id', $user->id)
                    ->orWhereHas('members', fn ($members) => $members->where('user_id', $user->id));
            });
        }

        return $query;
    }

    public function accessibleProject(int $businessId, User $user, int $projectId): Project
    {
        return $this->accessibleProjects($businessId, $user)->findOrFail($projectId);
    }

    public function canManageProject(int $businessId, User $user, Project $project): bool
    {
        return $user->can('superadmin')
            || $this->is_admin($user, $businessId)
            || (int) $project->created_by === (int) $user->id
            || (int) $project->lead_id === (int) $user->id;
    }

    /**
     * generate task id
     *
     * @param  $business_id,  $project_id
     * @return string
     */
    public function generateTaskId($business_id, $project_id)
    {
        $project = Project::withCount('tasks')
            ->where('business_id', $business_id)
            ->findOrfail($project_id);

        $task_id_prefix = ! empty($project->settings['task_id_prefix']) ? $project->settings['task_id_prefix'] : '#';

        return $task_id_prefix.($project->tasks_count + 1);
    }

    /**
     * check if the user is project lead.
     *
     * @return bool
     */
    public function isProjectLead($user_id, $project_id)
    {
        return Project::whereKey($project_id)
            ->where('lead_id', $user_id)
            ->exists();
    }

    /**
     * check if the user is project member.
     *
     * @return bool
     */
    public function isProjectMember($user_id, $project_id)
    {
        return Project::whereKey($project_id)
            ->whereHas('members', fn ($query) => $query->where('user_id', $user_id))
            ->exists();
    }

    /**
     * send notification about project.
     * to users
     *
     * @return \Illuminate\Http\Response
     */
    public function notifyUsersAboutAssignedProject($members, $project)
    {
        if (! empty($members)) {
            $notifiable_users = User::where('business_id', $project->business_id)
                ->whereIn('id', $members)
                ->get();
            Notification::send($notifiable_users, new NewProjectAssignedNotification($project));
        }
    }

    /**
     * send notification about task.
     * to users
     *
     * @return \Illuminate\Http\Response
     */
    public function notifyUsersAboutAssignedTask($members, $task)
    {
        if (! empty($members)) {
            $notifiable_users = User::where('business_id', $task->business_id)
                ->whereIn('id', $members)
                ->get();
            Notification::send($notifiable_users, new NewTaskAssignedNotification($task));
        }
    }

    /**
     * check if member can crud.
     * task
     *
     * @return bool
     */
    public function canMemberCrudTask($business_id, $user_id, $project_id)
    {
        $project = $this->getProject($business_id, $project_id);

        $is_member = $this->isProjectMember($user_id, $project_id);

        $can_crud_task = false;
        if ($is_member && (isset($project->settings['members_crud_task']) && $project->settings['members_crud_task'])) {
            $can_crud_task = true;
        }

        return $can_crud_task;
    }

    /**
     * check if member can crud.
     * docs & notes
     *
     * @return bool
     */
    public function canMemberCrudNotes($business_id, $user_id, $project_id)
    {
        $project = $this->getProject($business_id, $project_id);

        $is_member = $this->isProjectMember($user_id, $project_id);

        $can_crud_docus_note = false;
        if ($is_member && (isset($project->settings['members_crud_note']) && $project->settings['members_crud_note'])) {
            $can_crud_docus_note = true;
        }

        return $can_crud_docus_note;
    }

    /**
     * check if member can crud.
     * rime log
     *
     * @return bool
     */
    public function canMemberCrudTimelog($business_id, $user_id, $project_id)
    {
        $project = $this->getProject($business_id, $project_id);

        $is_member = $this->isProjectMember($user_id, $project_id);

        $can_crud_timelog = false;
        if ($is_member && (isset($project->settings['members_crud_timelog']) && $project->settings['members_crud_timelog'])) {
            $can_crud_timelog = true;
        }

        return $can_crud_timelog;
    }

    /**
     * return project
     *
     * @return object
     */
    public function getProject($business_id, $project_id)
    {
        $project = Project::where('business_id', $business_id)
            ->find($project_id);

        return $project;
    }
}
