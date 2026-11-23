@props([
    'target',
    'handler',
    'small' => false,
    'variant' => 'outline-secondary',
    'iconClass' => '',
])

<button type="button"
    {{ $attributes->class(['btn', 'btn-sm' => $small, 'btn-'.$variant, 'camera-scan-trigger']) }}
    data-camera-scan-handler="{{ $handler }}"
    data-camera-scan-target="{{ $target }}"
    title="Escanear código con la cámara"
    aria-label="Escanear código con la cámara">
    <i class="fas fa-camera {{ $iconClass }}" aria-hidden="true"></i>
</button>
