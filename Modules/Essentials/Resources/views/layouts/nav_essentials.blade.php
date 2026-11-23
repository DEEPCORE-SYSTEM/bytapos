<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="Essentials">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ action('\Modules\Essentials\Http\Controllers\ToDoController@index') }}"><i class="fas fa-check-circle me-1" aria-hidden="true"></i>@lang('essentials::lang.essentials')</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#essentials-navbar" aria-controls="essentials-navbar" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="essentials-navbar">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'todo') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\ToDoController@index') }}">@lang('essentials::lang.todo')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'document' && request()->get('type') != 'memos') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\DocumentController@index') }}">@lang('essentials::lang.document')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'document' && request()->get('type') == 'memos') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\DocumentController@index') . '?type=memos' }}">@lang('essentials::lang.memos')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'reminder') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\ReminderController@index') }}">@lang('essentials::lang.reminders')</a></li>
                    @if (auth()->user()->can('essentials.view_message') || auth()->user()->can('essentials.create_message'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'messages') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsMessageController@index') }}">@lang('essentials::lang.messages')</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'knowledge-base') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\KnowledgeBaseController@index') }}">@lang('essentials::lang.knowledge_base')</a></li>
                    @can('edit_essentials_settings')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'settings') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsSettingsController@edit') }}">@lang('business.settings')</a></li>
                    @endcan
                </ul>
            </div>
        </div>
    </nav>
</section>
