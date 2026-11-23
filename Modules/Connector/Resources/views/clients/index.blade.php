@extends('layouts.app')
@section('title', __( 'connector::lang.clients' ))

@section('vue')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang( 'connector::lang.clients' )</h1>
</section>

@if(empty($is_demo))
<section class="app-content">
	@component('components.widget', ['class' => '', 'title' => __( 'connector::lang.clients' )])
        @slot('tool')
            <div class="card-tools d-flex gap-2">
                @can('superadmin')
                    <a href="{{action('\Modules\Connector\Http\Controllers\ClientController@regenerate')}}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-plus"></i> @lang( 'connector::lang.regenerate_doc' )</a>
                @endcan
                
                <button type="button" class="btn btn-sm btn-primary btn-modal" 
                    data-bs-toggle="modal" 
                    data-bs-target="#create_client_modal">
                    <i class="fas fa-plus"></i> @lang( 'connector::lang.create_client' )</button>
            </div>
        @endslot
        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover align-middle" id="clients_table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>@lang( 'user.name' )</th>
                        <th>@lang( 'connector::lang.client_secret' )</th>
                        <th>@lang( 'messages.action' )</th>
                    </tr>
                </thead>
                <tbody>
                  @foreach($clients as $client)
                    <tr>
                      <td>{{ $client->id }}</td>
                      <td>{{ $client->name }}</td>
                      <td>{{ $client->secret }}</td>
                      <td>
                        <form action="{{ action('\Modules\Connector\Http\Controllers\ClientController@destroy', [$client->id]) }}" method="POST" id="create_client_form">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i> @lang('messages.delete')
                          </button>
                        </form>
                      </td>
                    </tr>
                  @endforeach
                </tbody>

            </table>
        </div>
    @endcomponent
</section>
@else
<section>
    <div class="col-md-12 text-danger">
        <br/>
        @lang('lang_v1.disabled_in_demo')
    </div>
</section>
@endif




<div class="modal fade" id="create_client_modal" tabindex="-1" role="dialog">
<div class="modal-dialog" role="document">
  <div class="modal-content">
    <form action="{{ action('\Modules\Connector\Http\Controllers\ClientController@store') }}" method="POST" id="create_client_form">
      @csrf

      <div class="modal-header">
        <h4 class="modal-title fs-5">@lang('connector::lang.create_client')</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label for="name" class="form-label">@lang('user.name'):</label>
          <input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="@lang('user.name')">
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
      </div>
    </form>
  </div>
</div>

</div>
@stop
@section('javascript')
<script type="text/javascript">
	$(document).ready( function(){
		clients_table = $('#clients_table').DataTable();
	});
</script>
@endsection
