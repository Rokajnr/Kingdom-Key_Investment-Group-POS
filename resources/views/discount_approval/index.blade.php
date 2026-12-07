@extends('layouts.app')
@section('title', __('lang_v1.kk_appr_page_title'))

@section('content')
    <x-kk.page-header :title="__('lang_v1.kk_appr_page_title')" :subtitle="__('lang_v1.kk_appr_page_sub')" />

    <section class="content kk-appr-page">
        <div id="kk_appr_list" aria-live="polite"
            data-url="{{ action([\App\Http\Controllers\DiscountApprovalController::class, 'index']) }}?partial=1"
            data-decide="{{ url('discount-approvals/__ID__/decide') }}">
            @include('discount_approval.partials.list')
        </div>
    </section>
@endsection

@section('javascript')
    <script type="text/javascript">
        (function() {
            var $list = $('#kk_appr_list');
            var busy = false;

            // Leave the list alone while an approver is filling in an amount or a note
            function editing() {
                return busy || $list.find('[data-kk-appr-form]:not([hidden])').length > 0;
            }

            function refresh(force) {
                if (!force && (editing() || document.hidden)) return;
                $.ajax({ url: $list.data('url'), cache: false, dataType: 'html' }).done(function(html) {
                    if (!force && editing()) return;
                    $list.html(html);
                });
            }

            function decide($card, data) {
                if (busy) return;
                busy = true;
                var $buttons = $card.find('button').prop('disabled', true);
                data._token = $('meta[name="csrf-token"]').attr('content');
                $.ajax({
                    method: 'POST',
                    url: String($list.data('decide')).replace('__ID__', $card.data('kk-appr-id')),
                    data: data,
                    dataType: 'json',
                }).done(function(result) {
                    if (result.success == 1) toastr.success(result.msg);
                    else toastr.error(result.msg);
                }).fail(function() {
                    toastr.error(LANG.something_went_wrong);
                }).always(function() {
                    busy = false;
                    $buttons.prop('disabled', false);
                    refresh(true);
                });
            }

            $list.on('click', '[data-kk-appr-approve]', function() {
                decide($(this).closest('[data-kk-appr-id]'), { decision: 'approve' });
            });
            $list.on('click', '[data-kk-appr-show]', function() {
                var $card = $(this).closest('[data-kk-appr-id]');
                $card.find('[data-kk-appr-actions]').prop('hidden', true);
                var $form = $card.find('[data-kk-appr-form="' + this.getAttribute('data-kk-appr-show') + '"]').prop('hidden', false);
                var input = $form.find('input').first()[0];
                if (input) { input.focus(); if (input.select) input.select(); }
            });
            $list.on('click', '[data-kk-appr-cancel]', function() {
                var $card = $(this).closest('[data-kk-appr-id]');
                $card.find('[data-kk-appr-form]').prop('hidden', true);
                $card.find('[data-kk-appr-actions]').prop('hidden', false);
            });
            $list.on('submit', '[data-kk-appr-form]', function(e) {
                e.preventDefault();
                var $form = $(this);
                var less = $form.data('kk-appr-form') === 'less';
                decide($form.closest('[data-kk-appr-id]'), {
                    decision: less ? 'approve' : 'decline',
                    amount: less ? $form.find('[name="amount"]').val() : '',
                    note: $form.find('[name="note"]').val(),
                });
            });

            setInterval(refresh, 15000);
            document.addEventListener('visibilitychange', function() { if (!document.hidden) refresh(); });
        })();
    </script>
@endsection
