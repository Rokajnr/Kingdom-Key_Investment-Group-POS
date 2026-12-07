@extends('layouts.app')
@section('title', __('report.z_report'))

@section('content')

    <!-- Content Header (Page header) -->
<x-kk.report-header :title="__('report.z_report')" :subtitle="__('report.z_report_msg')">
    <x-slot:controls>
        <x-kk.report-location id="z_report_location_filter" :locations="$business_locations" />
        <x-kk.range-button id="z_report_date_filter" />
    </x-slot:controls>
</x-kk.report-header>

    <!-- Main content -->
    <section class="content">
        <div class="print_section">
            <h2>{{ session()->get('business.name') }} - @lang('report.z_report')</h2>
        </div>


        <div class="row tw-mt-4">
            <div id="z_report_data"></div>
        </div>
    </section>
    <!-- /.content -->
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            var z_report_data_div = $('#z_report_data');

            function updateZReport() {
                if (typeof $('#z_report_date_filter').data('daterangepicker') == 'undefined') {
                    return;
                }
                var start = $('#z_report_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                var end = $('#z_report_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                var location_id = $('#z_report_location_filter').val();

                z_report_data_div.html('<div class="text-center"><i class="fas fa-sync fa-spin fa-fw fa-2x"></i></div>');

                $.ajax({
                    method: 'GET',
                    url: '/reports/z-report',
                    dataType: 'html',
                    data: {
                        start_date: start,
                        end_date: end,
                        location_id: location_id
                    },
                    success: function(html) {
                        z_report_data_div.html(html);
                        __currency_convert_recursively(z_report_data_div);
                    },
                });
            }

            if ($('#z_report_date_filter').length == 1) {
                $('#z_report_date_filter').daterangepicker(dateRangeSettings, function(start, end) {
                    $('#z_report_date_filter span').html(
                        start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
                    );
                    updateZReport();
                });
                $('#z_report_date_filter').on('cancel.daterangepicker', function(ev, picker) {
                    $('#z_report_date_filter [data-kk-range]').text(LANG.filter_by_date);
                });
                updateZReport();
            }

            $('#z_report_location_filter').change(function() {
                updateZReport();
            });
        });
    </script>
@endsection
