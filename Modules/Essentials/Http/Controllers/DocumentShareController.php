<?php

namespace Modules\Essentials\Http\Controllers;

use App\Models\User;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\Document;
use Modules\Essentials\Entities\DocumentShare;
use Modules\Essentials\Notifications\DocumentShareNotification;
use Spatie\Permission\Models\Role;

class DocumentShareController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    /**
     * Constructor
     *
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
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

        if (request()->ajax()) {
            $type = request()->get('type');
            $document = Document::where('business_id', $business_id)
                ->where('user_id', auth()->id())
                ->findOrFail($id);

            $users = User::forDropdown($business_id, false);

            $users_role = Role::where('business_id', $business_id)
                ->pluck('name', 'id');

            $roles = [];
            foreach ($users_role as $key => $value) {
                $roles[$key] = str_replace('#'.$business_id, '', $value);
            }

            // document shared_user
            $shared_user = DocumentShare::where('document_id', $id)
                ->where('value_type', 'user')
                ->pluck('value');

            // document shared_role
            $shared_role = DocumentShare::where('document_id', $id)
                ->where('value_type', 'role')
                ->pluck('value');

            return view('essentials::document_share.edit')
                ->with(compact('users', 'id', 'roles', 'shared_user', 'shared_role', 'type', 'document'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $document = $request->validate([
                'document_id' => ['required', 'integer'],
                'user' => ['sometimes', 'array', 'max:500'],
                'user.*' => ['integer', 'distinct'],
                'role' => ['sometimes', 'array', 'max:100'],
                'role.*' => ['integer', 'distinct'],
            ]);

            $existing_user_id = [0];
            $existing_role_id = [0];

            $document_obj = Document::where('business_id', $business_id)
                ->where('user_id', auth()->id())
                ->findOrFail($document['document_id']);
            $userIds = array_map('intval', $document['user'] ?? []);
            $roleIds = array_map('intval', $document['role'] ?? []);

            $validUsers = User::where('business_id', $business_id)->whereIn('id', $userIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $validRoles = Role::where('business_id', $business_id)->whereIn('id', $roleIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
            abort_unless(count($validUsers) === count(array_unique($userIds)), 422, 'Uno o más usuarios no pertenecen a esta empresa.');
            abort_unless(count($validRoles) === count(array_unique($roleIds)), 422, 'Uno o más roles no pertenecen a esta empresa.');

            if (! empty($validUsers)) {
                foreach ($validUsers as $user_id) {
                    $existing_user_id[] = $user_id;
                    $share = [
                        'document_id' => $document['document_id'],
                        'value_type' => 'user',
                        'value' => $user_id,
                    ];
                    $doc_share = DocumentShare::updateOrCreate($share);

                    // Notify document share only if newly created
                    if ($doc_share->wasRecentlyCreated) {
                        $this->notify($document_obj, $user_id);
                    }
                }
            }

            // deleting not existing users
            DocumentShare::where('document_id', $document['document_id'])
                ->where('value_type', 'user')
                ->whereNotIn('value', $existing_user_id)
                ->delete();

            if (! empty($validRoles)) {
                foreach ($validRoles as $role_id) {
                    $existing_role_id[] = $role_id;
                    $share = [
                        'document_id' => $document['document_id'],
                        'value_type' => 'role',
                        'value' => $role_id,
                    ];

                    DocumentShare::updateOrCreate($share);
                }
            }

            // deleting not existing roles
            DocumentShare::where('document_id', $document['document_id'])
                ->where('value_type', 'role')
                ->whereNotIn('value', $existing_role_id)
                ->delete();

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];

            return $output;
        }
    }

    /**
     * Sends notification to the user.
     *
     * @return void
     */
    private function notify($document, $user_id)
    {
        $user = User::where('business_id', $document->business_id)->findOrFail($user_id);
        $shared_by = auth()->user();

        $user->notify(new DocumentShareNotification($document, $shared_by));
    }
}
