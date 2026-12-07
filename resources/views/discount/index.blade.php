@extends('layouts.app')
@section('title', __('lang_v1.kk_disc_page_title'))

@section('content')

<x-kk.page-header :title="__('lang_v1.kk_disc_page_title')" :subtitle="__('lang_v1.kk_disc_page_sub')" />

    <section class="content">
        @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.kk_disc_all_offers')])
            @can('discount.access')
                @slot('tool')
                    <div class="box-tools">
                        <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white btn-modal pull-right"
                            data-href="{{ action([\App\Http\Controllers\DiscountController::class, 'create']) }}"
                            data-container=".discount_modal">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                            @lang('lang_v1.kk_disc_add')
                        </button>
                    </div>
                @endslot
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="discounts_table">
                    <thead>
                        <tr>
                            <th data-priority="9"><input type="checkbox" id="select-all-row" data-table-id="discounts_table" aria-label="@lang('lang_v1.all')"></th>
                            <th data-priority="1">@lang('lang_v1.kk_disc_name')</th>
                            <th data-priority="4">@lang('lang_v1.kk_disc_col_status')</th>
                            <th data-priority="5">@lang('lang_v1.kk_disc_col_when')</th>
                            <th data-priority="3">@lang('lang_v1.kk_disc_col_discount')</th>
                            <th data-priority="6">@lang('lang_v1.kk_disc_col_applies')</th>
                            <th data-priority="7">@lang('lang_v1.kk_disc_shop')</th>
                            <th data-priority="8">@lang('lang_v1.priority')</th>
                            <th class="not-export" data-priority="2">@lang('messages.action')</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <td colspan="9">
                                {!! Form::open([
                                    'url' => action([\App\Http\Controllers\DiscountController::class, 'massDeactivate']),
                                    'method' => 'post',
                                    'id' => 'mass_deactivate_form',
                                ]) !!}
                                {!! Form::hidden('selected_discounts', null, ['id' => 'selected_discounts']) !!}
                                {!! Form::submit(__('lang_v1.deactivate_selected'), [
                                    'class' => 'tw-dw-btn tw-dw-btn-outline tw-dw-btn-xs',
                                    'id' => 'deactivate-selected',
                                ]) !!}
                                {!! Form::close() !!}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endcomponent

        <div class="modal fade discount_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>

    </section>
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).on('click', '#deactivate-selected', function(e) {
            e.preventDefault();
            var selected_rows = [];
            var i = 0;
            $('.row-select:checked').each(function() {
                selected_rows[i++] = $(this).val();
            });

            if (selected_rows.length > 0) {
                $('input#selected_discounts').val(selected_rows);
                swal({
                    title: LANG.sure,
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                }).then((willDelete) => {
                    if (willDelete) {
                        $('form#mass_deactivate_form').submit();
                    }
                });
            } else {
                $('input#selected_discounts').val('');
                swal('@lang('lang_v1.no_row_selected')');
            }
        });

        $(document).on('click', '.activate-discount', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $.ajax({
                method: "get",
                url: href,
                dataType: "json",
                success: function(result) {
                    if (result.success == true) {
                        toastr.success(result.msg);
                        discounts_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                }
            });
        });

        // Add / edit form (discount/partials/form): product search, type switch, quick days
        function kkDiscType() {
            var $form = $('[data-kk-disc-form]');
            var type = $form.find('input[name="discount_type"]:checked').val() || 'offer_price';
            var hasProducts = ($('#variation_ids').val() || []).length > 0;
            $form.attr('data-type', type);
            $form.find('[data-kk-disc-help]').each(function() {
                this.hidden = $(this).data('kk-disc-help') !== type;
            });
            $form.find('[data-kk-disc-help-not]').each(function() {
                this.hidden = $(this).data('kk-disc-help-not') === type;
            });
            // Brand and category: not for an offer price, and not once products are picked
            $('#brand_input, #category_input').toggleClass('hide', type === 'offer_price' || hasProducts);
        }

        $(document).on('shown.bs.modal', '.discount_modal', function() {
            $('#variation_ids').select2({
                dropdownParent: $('#variation_ids').parent(),
                ajax: {
                    url: '/purchases/get_products?check_enable_stock=false&only_variations=true',
                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        var results = [];
                        for (var item in data) {
                            results.push({
                                id: data[item].variation_id,
                                text: data[item].text,
                            });
                        }
                        return {
                            results: results,
                        };
                    },
                },
                minimumInputLength: 1,
                closeOnSelect: false
            });
            kkDiscType();
            if (!$('#discount_form input[name="name"]').val()) {
                $('#discount_form input[name="name"]').trigger('focus');
            }
        });

        $(document).on('change', '#variation_ids, #discount_form input[name="discount_type"]', kkDiscType);

        // Today / Tomorrow: the whole day, start of day to 23:59
        $(document).on('click', '[data-kk-disc-day]', function() {
            var day = moment().add(parseInt($(this).data('kk-disc-day'), 10), 'days');
            var start = $('#starts_at').data('DateTimePicker');
            var end = $('#ends_at').data('DateTimePicker');
            if (start && end) {
                end.minDate(false);
                start.maxDate(false);
                start.date(day.clone().startOf('day'));
                end.date(day.clone().endOf('day').seconds(0));
            }
        });

        $(document).on('hidden.bs.modal', '.discount_modal', function() {
            if ($('#variation_ids').data('select2')) {
                $('#variation_ids').select2('destroy');
            }
        });
    </script>
@endsection
