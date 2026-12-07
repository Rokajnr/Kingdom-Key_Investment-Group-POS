@extends('layouts.app')
@section('title', __('lang_v1.kk_appr_page_title'))

@section('content')
    {{-- Filters button and chips as on the other list pages (common.js "Report pages"); kept in the address --}}
    <x-kk.report-header class="kk-appr-pagehead" :title="__('lang_v1.kk_appr_page_title')" :subtitle="__('lang_v1.kk_appr_page_sub')" filters :print="false" />

    <section class="content kk-appr-page">
        @component('components.filters', ['title' => __('report.filters')])
            <form class="row" data-kk-appr-filters>
                @if (count($locations) > 1)
                    <div class="col-md-3 col-xs-6">
                        <div class="form-group">
                            <label for="kk_appr_f_shop">@lang('lang_v1.kk_appr_f_shop')</label>
                            <select class="form-control" id="kk_appr_f_shop" name="location_id">
                                <option value="">@lang('lang_v1.kk_appr_f_all_shops')</option>
                                @foreach ($locations as $id => $name)
                                    <option value="{{ $id }}" @if ((string) $filters['location_id'] === (string) $id) selected @endif>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif
                <div class="col-md-3 col-xs-6">
                    <div class="form-group">
                        <label for="kk_appr_f_cashier">@lang('lang_v1.kk_appr_f_cashier')</label>
                        <select class="form-control" id="kk_appr_f_cashier" name="cashier">
                            <option value="">@lang('lang_v1.kk_appr_f_all_cashiers')</option>
                            @foreach ($cashiers as $id => $name)
                                <option value="{{ $id }}" @if ((string) $filters['cashier'] === (string) $id) selected @endif>{{ trim($name) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                {{-- data-kk-default: no chip for the default; data-kk-reset: what removing the chip goes back to --}}
                <div class="col-md-3 col-xs-6">
                    <div class="form-group">
                        <label for="kk_appr_f_sort">@lang('lang_v1.kk_appr_f_sort')</label>
                        <select class="form-control" id="kk_appr_f_sort" name="sort" data-kk-default="{{ __('lang_v1.kk_appr_f_oldest') }}" data-kk-reset="oldest">
                            <option value="oldest" @if ($filters['sort'] == 'oldest') selected @endif>@lang('lang_v1.kk_appr_f_oldest')</option>
                            <option value="biggest" @if ($filters['sort'] == 'biggest') selected @endif>@lang('lang_v1.kk_appr_f_biggest')</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 col-xs-6">
                    <div class="form-group">
                        <label for="kk_appr_f_history">@lang('lang_v1.kk_appr_f_history')</label>
                        <select class="form-control" id="kk_appr_f_history" name="history" data-kk-default="{{ __('lang_v1.kk_appr_f_today') }}" data-kk-reset="1">
                            <option value="1" @if ($filters['history'] == 1) selected @endif>@lang('lang_v1.kk_appr_f_today')</option>
                            <option value="7" @if ($filters['history'] == 7) selected @endif>@lang('lang_v1.kk_appr_f_week')</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 col-xs-6">
                    <div class="form-group">
                        <label for="kk_appr_f_outcome">@lang('lang_v1.kk_appr_f_outcome')</label>
                        <select class="form-control" id="kk_appr_f_outcome" name="outcome">
                            <option value="">@lang('lang_v1.kk_appr_f_any')</option>
                            @foreach (['approved', 'declined', 'expired'] as $o)
                                <option value="{{ $o }}" @if ($filters['outcome'] == $o) selected @endif>@lang('lang_v1.kk_appr_state_' . $o)</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
        @endcomponent

        <div id="kk_appr_list" aria-live="polite"
            data-url="{{ action([\App\Http\Controllers\DiscountApprovalController::class, 'index']) }}"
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

            /* ---------- Filters ---------------------------------------------------- */
            var $filters = $('[data-kk-appr-filters]');
            var DEFAULTS = { sort: 'oldest', history: '1' };
            // Only what differs from the defaults goes into the address
            function query() {
                return $filters.serializeArray().filter(function(f) {
                    return f.value !== '' && DEFAULTS[f.name] !== f.value;
                }).map(function(f) {
                    return encodeURIComponent(f.name) + '=' + encodeURIComponent(f.value);
                }).join('&');
            }
            // Several fields change at once when "Clear all" is used: one refresh for all of them
            var filterTimer;
            $filters.on('change', 'select', function() {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(function() {
                    var q = query();
                    if (window.history && history.replaceState) history.replaceState(null, '', window.location.pathname + (q ? '?' + q : ''));
                    refresh(true);
                }, 0);
            });
            $filters.on('submit', function(e) { e.preventDefault(); });

            // Leave the list alone while an approver is filling in an amount or a note
            function editing() {
                return busy || $list.find('[data-kk-appr-form]:not([hidden])').length > 0;
            }

            function refresh(force) {
                if (!force && (editing() || document.hidden)) return;
                $.ajax({ url: $list.data('url') + '?partial=1' + (query() ? '&' + query() : ''), cache: false, dataType: 'html' }).done(function(html) {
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
