<div class="modal fade" id="product_image_camera_modal" tabindex="-1"
    aria-labelledby="productImageCameraTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="productImageCameraTitle">
                    <i class="fas fa-camera me-2" aria-hidden="true"></i>Fotografía del producto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <div id="product_image_camera_alert" class="alert alert-warning d-none" role="alert"></div>
                <div class="product-image-camera-viewport position-relative overflow-hidden rounded bg-black mx-auto">
                    <video id="product_image_camera_video" class="w-100 h-100 object-fit-cover" playsinline muted autoplay></video>
                    <div id="product_image_camera_loading"
                        class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center bg-black bg-opacity-75 text-white">
                        <div class="spinner-border me-2" role="status"></div>Iniciando cámara...
                    </div>
                    <div class="product-image-camera-frame" aria-hidden="true"></div>
                </div>
                <canvas id="product_image_camera_canvas" class="d-none"></canvas>
                <p class="small text-muted text-center mt-2 mb-0">Centra el producto dentro del recuadro.</p>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" id="product_image_camera_retry" class="btn btn-sm btn-outline-primary d-none">
                    <i class="fas fa-redo me-1" aria-hidden="true"></i>Reintentar
                </button>
                <button type="button" id="product_image_camera_capture" class="btn btn-primary" disabled>
                    <i class="fas fa-camera me-1" aria-hidden="true"></i>Tomar foto
                </button>
            </div>
        </div>
    </div>
</div>
