<footer class="app-footer d-print-none">
  <small>
  	{{ config('app.name', 'Bytahex') }} - V{{config('author.app_version')}} | Copyright &copy; {{ date('Y') }} All rights reserved.
  </small>
  <div class="btn-group float-end">
	    	<button type="button" class="btn btn-success btn-sm toggle-font-size" data-size="s" title="Texto pequeño" aria-label="Texto pequeño"><i class="fa fa-font"></i> <i class="fa fa-minus"></i></button>
	    	<button type="button" class="btn btn-success btn-sm toggle-font-size" data-size="m" title="Texto normal" aria-label="Texto normal"> <i class="fa fa-font"></i> </button>
	    	<button type="button" class="btn btn-success btn-sm toggle-font-size" data-size="l" title="Texto grande" aria-label="Texto grande"><i class="fa fa-font"></i> <i class="fa fa-plus"></i></button>
	    	<button type="button" class="btn btn-success btn-sm toggle-font-size" data-size="xl" title="Texto muy grande" aria-label="Texto muy grande"><i class="fa fa-font"></i> <i class="fa fa-plus"></i><i class="fa fa-plus"></i></button>
    </div>
</footer>
