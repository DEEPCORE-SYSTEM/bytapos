<?php

namespace Modules\Essentials\Http\Controllers;

use App\Models\User;
use App\Utils\ModuleUtil;
use Illuminate\Http\File;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Essentials\Entities\Document;
use Modules\Essentials\Entities\DocumentShare;
use Yajra\DataTables\Facades\DataTables;

class DocumentController extends Controller
{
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
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $type = $request->get('type');

        if (request()->ajax()) {
            $user_id = $request->session()->get('user.id');
            $roleIds = User::where('business_id', $business_id)->findOrFail($user_id)
                ->roles()->pluck('roles.id')->map(fn ($id) => (string) $id)->all();
            $type = request()->get('type');

            $documents = Document::leftJoin('essentials_document_shares', 'essentials_documents.id', '=', 'essentials_document_shares.document_id')
                ->join('users', 'essentials_documents.user_id', '=', 'users.id')
                ->where('essentials_documents.business_id', $business_id)
                ->where('essentials_documents.type', $type ?: 'document')
                ->where(function ($query) use ($user_id, $roleIds) {
                    $query->where('essentials_documents.user_id', $user_id)
                        ->orWhere(function ($shareQuery) use ($user_id) {
                            $shareQuery->where('essentials_document_shares.value_type', 'user')
                                ->where('essentials_document_shares.value', $user_id);
                        });
                    if (! empty($roleIds)) {
                        $query->orWhere(function ($shareQuery) use ($roleIds) {
                            $shareQuery->where('essentials_document_shares.value_type', 'role')
                                ->whereIn('essentials_document_shares.value', $roleIds);
                        });
                    }
                })
                ->select('users.first_name', 'users.last_name', 'essentials_documents.type', 'essentials_documents.user_id', 'essentials_documents.name', 'essentials_documents.description', 'essentials_documents.created_at', 'essentials_documents.id')
                ->groupBy('essentials_documents.id');

            return DataTables::of($documents)
                ->addColumn(
                    'action',
                    '@php
                    $session_userid = request()->session()->get("user.id");
                    @endphp

                    @if($session_userid == $user_id)
                    <button type="button" data-href ="{{action(\'\Modules\Essentials\Http\Controllers\DocumentController@destroy\',[$id])}}" class="btn btn-outline-danger btn-sm delete_doc">
                     <i class="fa fa-trash"></i>
                     @lang( "essentials::lang.delete")
                    </button>

                    <button type="button" data-href ="{{action(\'\Modules\Essentials\Http\Controllers\DocumentShareController@edit\',[$id])}}" class="btn btn-outline-success btn-sm share_doc">
                         <i class="fa fa-share"></i>
                         @lang( "essentials::lang.share")
                    </button>
                    @endif
                    @if($type == "document")
                        <a href ="{{action(\'\Modules\Essentials\Http\Controllers\DocumentController@download\',[$id])}}" class="btn btn-outline-info btn-sm download">
                             <i class="fa fa-download"></i>
                             @lang( "essentials::lang.download")
                        </a>
                    @elseif($type == "memos")
                            <button type="button" data-href ="{{action(\'\Modules\Essentials\Http\Controllers\DocumentController@show\',[$id])}}" class="btn btn-outline-primary btn-sm view_memos">
                                <i class="fa fa-eye"></i>
                                @lang("essentials::lang.view")
                            </button>
                    @endif'
                )
                ->editColumn(
                    'name',
                    '@php
                        $session_userid = request()->session()->get("user.id");
                        $file = explode("_", $name, 2);
                    @endphp
                    @if($type == "document")
                        {{$file[1] ?? $name}}
                        @if($session_userid != $user_id)
                         <p class="help-block mb-0">
                           <small>
                            <i class="fa fa-user"></i>
                            @lang( "essentials::lang.shared_by")
                            {{$first_name}} {{$last_name}}
                           </small>
                         </p>
                        @endif
                    @elseif($type == "memos")
                        @if($session_userid != $user_id)
                            {{$name}}
                            <p class="help-block">
                               <small>
                                <i class="fa fa-user"></i>
                                @lang( "essentials::lang.shared_by")
                                {{$first_name}} {{$last_name}}
                               </small>
                            </p>
                        @else
                            {{$name}}
                        @endif
                    @endif'
                )
                ->editColumn(
                    'created_at',
                    '@if(!empty($created_at))
                        {{@format_date($created_at)}}
                    @endif'
                )
                ->removeColumn('id')
                ->rawColumns(['name', 'created_at', 'action'])
                ->make(true);
        }

        if (! empty($type)) {
            return view('essentials::memos.index');
        } elseif (empty($type)) {
            return view('essentials::document.index');
        }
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

        $rules = ['description' => ['nullable', 'string', 'max:2000']];
        $rules['name'] = $request->hasFile('name')
            ? ['required', 'file', 'max:'.(int) ceil(config('constants.document_size_limit') / 1024)]
            : ['required', 'string', 'max:255'];
        $request->validate($rules);

        try {
            $user_id = $request->session()->get('user.id');
            $document = $request->only(['name', 'description']);

            if (is_string($document['name'])) {
                $type = 'memos';
            } else {
                $type = 'document';
            }

            if ($type == 'document') {
                $name = $this->moduleUtil->uploadFile($request, 'name', 'documents');
                $type = 'document';
            } elseif ($type == 'memos') {
                $type = 'memos';
                $name = $document['name'];
            }

            $doc = [
                'business_id' => $business_id,
                'user_id' => $user_id,
                'type' => $type,
                'name' => $name,
                'description' => $document['description'],
            ];

            Document::create($doc);

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];

            if ($type == 'document') {
                return redirect()
                    ->action('\Modules\Essentials\Http\Controllers\DocumentController@index')
                    ->with('status', $output);
            } else {
                return redirect()
                    ->action('\Modules\Essentials\Http\Controllers\DocumentController@index', ['type' => 'memos'])
                    ->with('status', $output);
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];

            return back()->with('status', $output);
        }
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

        if (request()->ajax()) {
            $memo = Document::where('business_id', $business_id)
                ->where('type', 'memos')
                ->findOrFail($id);
            $this->authorizeDocumentAccess($memo, (int) request()->session()->get('user.id'));

            return view('essentials::document.show')
                ->with(compact('memo'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit()
    {
        return view('essentials::edit');
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request) {}

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $user_id = $request->session()->get('user.id');

                $document = Document::where('business_id', $business_id)
                    ->findOrFail($id);

                $document_user_id = $document->user_id;

                abort_unless((int) $user_id === (int) $document_user_id, 403, 'Unauthorized action.');
                if ($document['type'] == 'document') {
                    $file_name = $document->name;
                    $path = 'documents/'.$file_name;
                    Storage::delete($path);
                }

                $document->delete();

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];

                return $output;
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];

                return back()->with('status', $output);
            }
        }
    }

    /**
     * Download a document
     *
     * @return Response
     */
    public function download(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $user_id = (int) $request->session()->get('user.id');
        $document = Document::where('business_id', $business_id)
            ->where('type', 'document')
            ->findOrFail($id);
        $this->authorizeDocumentAccess($document, $user_id);

        $name = basename((string) $document->name);
        $file = explode('_', $name, 2);
        $file_name = $file[1] ?? $name;
        $path = 'documents/'.$name;
        abort_unless(Storage::exists($path), 404);

        return Storage::download($path, $file_name, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeDocumentAccess(Document $document, int $userId): void
    {
        if ((int) $document->user_id === $userId) {
            return;
        }

        $roleIds = User::where('business_id', $document->business_id)->findOrFail($userId)
            ->roles()->pluck('roles.id')->map(fn ($id) => (string) $id)->all();
        $hasShare = DocumentShare::where('document_id', $document->id)
            ->where(function ($query) use ($userId, $roleIds) {
                $query->where(function ($userQuery) use ($userId) {
                    $userQuery->where('value_type', 'user')->where('value', $userId);
                });
                if (! empty($roleIds)) {
                    $query->orWhere(function ($roleQuery) use ($roleIds) {
                        $roleQuery->where('value_type', 'role')->whereIn('value', $roleIds);
                    });
                }
            })
            ->exists();

        abort_unless($hasShare, 403, 'Unauthorized action.');
    }
}
