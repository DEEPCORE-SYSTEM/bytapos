@if(app(\App\Services\ProductEquivalenceService::class)->enabled((int) session('user.business_id')))
@php
    $equivalenceMembers = isset($product) ? app(\App\Services\ProductEquivalenceService::class)->members((int) session('user.business_id'), $product->id) : collect();
@endphp
<div class="card my-3" id="product-equivalence-editor" data-product-id="{{ $product->id ?? '' }}">
    <div class="card-body">
        <h3 class="h6">Productos equivalentes</h3>
        <p class="text-muted small">Agrega piezas que puedan reemplazarse entre sí. Cada código conserva su stock y precio. Al elegir un producto, se incorpora también todo su grupo.</p>
        @if($equivalenceMembers->count() > 1)
            <p class="mb-1">Grupo actual:</p>
            <ul>
                @foreach($equivalenceMembers as $member)
                    <li>{{ $member->name }} · {{ $member->sku }}</li>
                @endforeach
            </ul>
            <div class="form-check mb-3">
                <input type="checkbox" name="equivalence_detach" id="equivalence-detach" value="1" class="form-check-input">
                <label class="form-check-label" for="equivalence-detach">Separar este producto del grupo al guardar</label>
                <div class="form-text">Los otros productos seguirán relacionados entre sí.</div>
            </div>
        @endif
        <label for="equivalence-targets" class="form-label">Agregar producto equivalente</label>
        <select id="equivalence-targets" name="equivalence_targets[]" multiple class="form-control" data-skip-choices style="width:100%"></select>
        <div id="equivalence-preview" class="mt-2 small" aria-live="polite"></div>
        @error('equivalence_targets')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>
@endif
