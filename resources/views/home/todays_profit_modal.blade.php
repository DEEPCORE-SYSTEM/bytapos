<div class="modal fade" id="todays_profit_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden" style="font-family: 'Plus Jakarta Sans', sans-serif; border-radius: 20px !important;">
            <div class="modal-header border-bottom bg-white px-4 py-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle text-success"
                        style="width: 42px; height: 42px; background-color: #ecfdf5; border: 1px solid #a7f3d0; flex-shrink: 0;">
                        <i class="fas fa-money-bill-wave fs-5"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-5" id="myModalLabel">@lang('home.todays_profit')</h5>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" style="background-color: #f8fafc;">
                <div id="todays_profit" class="row g-3">
                    <div class="text-center py-4 col-12">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-white px-4 py-3 d-flex justify-content-end">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
</div>
