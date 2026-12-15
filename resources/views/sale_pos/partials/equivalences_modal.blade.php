@if(app(\App\Services\ProductEquivalenceService::class)->enabled((int) session('user.business_id')))
<div class="modal fade" id="equivalences-modal" tabindex="-1" aria-labelledby="equivalences-title" aria-hidden="true" data-skip-choices>
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title fs-5" id="equivalences-title">Consultar productos equivalentes</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
            <label for="equivalence-pos-search" class="form-label">Selecciona el producto exacto por nombre o código</label>
            <select id="equivalence-pos-search" style="width:100%"><option></option></select>
            <p class="small text-muted mt-2">Los resultados del buscador son coincidencias de texto. Solo los productos del grupo registrado se muestran abajo como equivalentes.</p>
            <div id="equivalence-pos-results" aria-live="polite"></div>
        </div>
    </div></div>
</div>
@endif
