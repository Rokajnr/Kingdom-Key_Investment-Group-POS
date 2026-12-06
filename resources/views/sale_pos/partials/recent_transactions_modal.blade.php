<div class="modal fade no-print" id="recent_transactions_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
				<h4 class="modal-title">@lang('lang_v1.recent_transactions')</h4>
			</div>
			<div class="modal-body">
				<div class="nav-tabs-custom">
					<ul class="nav nav-tabs">
						<li class="active"><a href="#tab_final" data-toggle="tab" aria-expanded="true">@lang('sale.final')</a></li>

						<li class=""><a href="#tab_quotation" data-toggle="tab" aria-expanded="false">@lang('lang_v1.quotation')</a></li>
						
						<li class=""><a href="#tab_draft" data-toggle="tab" aria-expanded="false">@lang('sale.draft')</a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tab_final">
						</div>
						<div class="tab-pane" id="tab_quotation">
						</div>
						<div class="tab-pane" id="tab_draft">
						</div>
					</div>
				</div>
			</div>
			<div class="modal-footer">
			    <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white" data-dismiss="modal">@lang('messages.close')</button>
			</div>
		</div><!-- /.modal-content -->
	</div><!-- /.modal-dialog -->
</div>

{{-- A sale's breakdown, opened from a row above (kk_sale_detail, loaded on demand).
     It sits over the Recent transactions modal; closing it returns there. --}}
<div class="modal fade no-print kk-sale-detail-modal" id="kk_sale_detail_modal" tabindex="-1" role="dialog" aria-labelledby="kk_sale_detail_title"></div>
<script>
// Runs once jQuery (loaded at the end of the page) is ready
document.addEventListener('DOMContentLoaded', function () {
    var modal = $('#kk_sale_detail_modal');
    var loading = false;

    $(document).on('click', '#recent_transactions_modal [data-kk-sale-url]', function () {
        if (loading) return;
        var btn = $(this);
        loading = true;
        btn.attr('aria-busy', 'true');
        $.ajax({ url: btn.attr('data-kk-sale-url'), dataType: 'html' })
            .done(function (html) {
                modal.html(html);
                if (typeof __currency_convert_recursively === 'function') __currency_convert_recursively(modal);
                modal.modal('show');
            })
            .fail(function () {
                if (typeof toastr !== 'undefined' && typeof LANG !== 'undefined') toastr.error(LANG.something_went_wrong);
            })
            .always(function () {
                loading = false;
                btn.removeAttr('aria-busy');
            });
    });

    // Stacked over Recent transactions: sit above it, and keep the page locked
    // for the modal underneath when this one closes
    modal.on('show.bs.modal', function () {
        setTimeout(function () {
            $('.modal-backdrop').last().addClass('kk-sale-detail-backdrop');
        }, 0);
    });
    modal.on('hidden.bs.modal', function () {
        modal.empty();
        if ($('.modal.in').length) $('body').addClass('modal-open');
    });
    // Print from the breakdown: pos.js prints on .print-invoice-link; close this first
    modal.on('click', '.print-invoice-link', function () { modal.modal('hide'); });
});
</script>
