{{-- Shared date-range filter assets (moment + daterangepicker) --}}
@once
    @push('styles')
        <link href="{{ env('ASSET_URL') }}/dashboard/assets/plugins/daterangepicker/daterangepicker.css" rel="stylesheet" type="text/css" />
        <style>
            .admin-filters-inline {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-end;
                margin: 0 -0.35rem -0.5rem;
            }
            .admin-filters-inline .admin-filter-item {
                padding: 0 0.35rem 0.5rem;
                flex: 0 1 auto;
                min-width: 118px;
            }
            .admin-filters-inline .admin-filter-item .form-label {
                white-space: nowrap;
            }
            .admin-filters-inline .admin-filter-item .form-control,
            .admin-filters-inline .admin-filter-item .form-control-sm {
                min-width: 118px;
            }
            .admin-filters-inline .admin-filter-actions {
                padding: 0 0.35rem 0.5rem;
                flex: 0 0 auto;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/moment/moment.js"></script>
        <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/daterangepicker/daterangepicker.js"></script>
        <script>
            window.AdminListFilters = (function () {
                function debounce(fn, wait) {
                    var t;
                    return function () {
                        var ctx = this, args = arguments;
                        clearTimeout(t);
                        t = setTimeout(function () { fn.apply(ctx, args); }, wait);
                    };
                }

                function initDateControls(opts) {
                    var $range = $(opts.rangeSelector);
                    var onChange = opts.onChange || function () {};
                    var format = 'YYYY-MM-DD';
                    var displayFormat = 'MMM D, YYYY';
                    var state = { date_from: '', date_to: '' };

                    $range.daterangepicker({
                        autoUpdateInput: false,
                        opens: 'left',
                        locale: {
                            cancelLabel: 'Clear',
                            applyLabel: 'Apply',
                            format: displayFormat,
                            separator: ' — '
                        },
                        ranges: {
                            'Today': [moment().startOf('day'), moment().endOf('day')],
                            'Yesterday': [moment().subtract(1, 'days').startOf('day'), moment().subtract(1, 'days').endOf('day')],
                            'Last 7 Days': [moment().subtract(6, 'days').startOf('day'), moment().endOf('day')],
                            'This Week': [moment().startOf('week'), moment().endOf('week')],
                            'Last Week': [moment().subtract(1, 'week').startOf('week'), moment().subtract(1, 'week').endOf('week')],
                            'This Month': [moment().startOf('month'), moment().endOf('month')],
                            'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                            'This Year': [moment().startOf('year'), moment().endOf('year')]
                        }
                    });

                    function setRange(start, end) {
                        if (!start || !end) {
                            state.date_from = '';
                            state.date_to = '';
                            $range.val('');
                            return;
                        }

                        state.date_from = start.format(format);
                        state.date_to = end.format(format);
                        $range.val(start.format(displayFormat) + ' — ' + end.format(displayFormat));

                        var picker = $range.data('daterangepicker');
                        if (picker) {
                            picker.setStartDate(start);
                            picker.setEndDate(end);
                        }
                    }

                    $range.on('apply.daterangepicker', function (ev, picker) {
                        setRange(picker.startDate, picker.endDate);
                        onChange();
                    });

                    $range.on('cancel.daterangepicker', function () {
                        setRange(null, null);
                        onChange();
                    });

                    return {
                        getDates: function () {
                            return {
                                date_from: state.date_from,
                                date_to: state.date_to
                            };
                        },
                        reset: function () {
                            setRange(null, null);
                        }
                    };
                }

                return {
                    debounce: debounce,
                    initDateControls: initDateControls
                };
            })();
        </script>
    @endpush
@endonce
