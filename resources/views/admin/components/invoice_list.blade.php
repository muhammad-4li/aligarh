@once
@push('head')
<link href="{{ asset('src/css/plugins/dataTables/datatables.min.css') }}" rel="stylesheet">
@endpush
@endonce

{{--
    Invoice List Component
    Parameters:
      $tableId          (required) – unique HTML id for the <table> element
      $studentId        (optional) – filter invoices for a specific student
      $guardianId       (optional) – filter invoices for all of a guardian's students
      $showClassFilter  (optional, bool) – show class dropdown in tfoot (default: false)
      $classes          (optional, collection) – Classe records for class filter
      $showBulkPrint    (optional, bool) – show "Print Bulk Invoices" button (default: false)
      $standalone       (optional, bool) – wrap in ibox card (default: true)
--}}
@php
    $studentId       = $studentId       ?? null;
    $guardianId      = $guardianId      ?? null;
    $showClassFilter = $showClassFilter ?? false;
    $classes         = $classes         ?? collect();
    $showBulkPrint   = $showBulkPrint   ?? false;
    $standalone      = $standalone      ?? true;
    $safe            = preg_replace('/[^a-zA-Z0-9]/', '_', $tableId);
    $jsVar           = 'invTbl_'    . $safe;
    $paidId          = 'invPaid_'   . $safe;
    $dueId           = 'invDue_'    . $safe;
    $classId         = 'invClass_'  . $safe;
    $selAllId        = 'invSelAll_' . $safe;
    $searchFn        = 'invSrch_'   . $safe;
@endphp

@if($standalone)
<div class="tw-bg-white tw-rounded-xl tw-shadow-sm tw-border tw-border-gray-100 tw-overflow-hidden tw-mb-6">
    <div class="tw-flex tw-items-center tw-gap-2 tw-px-5 tw-py-3 tw-border-b tw-border-gray-100 tw-bg-gray-50">
        <i class="fa fa-file-text-o tw-text-gray-400"></i>
        <h5 class="tw-text-sm tw-font-semibold tw-text-gray-700 tw-m-0">{{ __('modules.fees_invoices') }}</h5>
    </div>
    <div class="tw-p-4">
@endif

<div class="table-responsive">
    <table id="{{ $tableId }}" class="table table-striped table-bordered table-hover" width="100%">
        <thead>
            <tr>
                <th><input type="checkbox" id="{{ $selAllId }}"></th>
                <th>ID</th>
                <th>GR-No</th>
                <th>{{ __('labels.student_name') }}</th>
                <th>Total Amount</th>
                <th>Discount</th>
                <th>Paid Status</th>
                <th>Paid Amount</th>
                <th>Balance</th>
                <th>Due Status</th>
                <th>Due Date</th>
                <th>Issue Date</th>
                <th>{{ __("labels.options") }}</th>
            </tr>
        </thead>
        <tfoot>
            <tr>
                <th>
                    @if($showClassFilter)
                    <select id="{{ $classId }}">
                        <option value="">All</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                    @endif
                </th>
                <th></th>{{-- id --}}
                <th></th>{{-- gr_no --}}
                <th></th>{{-- student_name --}}
                <th></th>{{-- total_amount --}}
                <th></th>{{-- discount --}}
                <th></th>{{-- paid_status (hidden col) --}}
                <th>
                    <select id="{{ $paidId }}">
                        <option value="">All</option>
                        <option value="1">Paid</option>
                        <option value="0">Unpaid</option>
                    </select>
                </th>{{-- paid_amount --}}
                <th></th>{{-- balance --}}
                <th></th>{{-- due_status (hidden col) --}}
                <th>
                    <select id="{{ $dueId }}">
                        <option value="">All</option>
                        <option value="1">Due</option>
                        <option value="0">Overdue</option>
                    </select>
                </th>{{-- due_date --}}
                <th></th>{{-- created_at --}}
                <th></th>{{-- options --}}
            </tr>
        </tfoot>
    </table>
</div>

@if($standalone)
    </div>
</div>
@endif

@once
@push('scripts')
<script src="{{ asset('src/js/plugins/dataTables/datatables.min.js') }}"></script>
@endpush
@endonce

@push('scripts')
<script>
$(document).ready(function () {
    var optHtml = '';
    @can('fee.chalan.print')
    optHtml += '<a data-toggle="tooltip" target="_new" title="View" class="btn btn-default btn-circle btn-xs edit-option"><span class="fa fa-file-pdf-o"></span></a>';
    @endcan
    @can('fee.invoice.print')
    optHtml += '<a data-toggle="tooltip" target="_new" title="Print Invoice" class="btn btn-default btn-circle btn-xs print-invoice"><span class="fa fa-print"></span></a>';
    @endcan
    @can('fee.edit.invoice.post')
    optHtml += '<a data-toggle="tooltip" title="Edit" class="btn btn-default btn-circle btn-xs edit-invoice"><span class="fa fa-edit"></span></a>';
    @endcan
    @can('fee.group.chalan.print')
    optHtml += '<a data-toggle="tooltip" target="_new" title="Print Group Invoice" class="btn btn-default btn-circle btn-xs group-invoice"><span class="fa fa-file-pdf-o"></span></a>';
    @endcan

    var {{ $jsVar }} = $('#{{ $tableId }}').DataTable({
        dom: '<"html5buttons"B>lTfgitp',
        buttons: [
            { extend: 'copy' },
            { extend: 'csv' },
            { extend: 'excel', title: 'Fee Receipts' },
            { extend: 'pdf',   title: 'Fee Receipts' },
            {
                extend: 'print',
                exportOptions: { columns: ':not(.no-print)' },
                customize: function (win) {
                    $(win.document.body).addClass('white-bg').css('font-size', '12px');
                    $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit');
                }
            },
            @if($showBulkPrint)
            @can('fee.bulk.print.invoice')
            {
                text: 'Print Bulk Invoices',
                action: function (e, dt, node, config) {
                    var selectedIds = [];
                    $('#{{ $tableId }} tbody .row-checkbox:checked').each(function () {
                        selectedIds.push($(this).data('id'));
                    });
                    if (selectedIds.length === 0 || selectedIds.length > 50) {
                        alert('Please select at least one row and at most 50 rows.');
                        return;
                    }
                    var qs = selectedIds.map(function (id) { return 'ids[]=' + encodeURIComponent(id); }).join('&');
                    window.open('{{ url("/fee/bulk-print-invoice") }}' + '?' + qs, '_blank');
                }
            },
            @endcan
            @endif
        ],
        processing: true,
        serverSide: true,
        order: [[1, 'desc']],
        ajax: {
            url: '{{ URL("fee") }}',
            data: function (d) {
                @if($studentId)
                d.student_id = {{ $studentId }};
                @elseif($guardianId)
                d.guardian_id = {{ $guardianId }};
                @elseif($showClassFilter)
                d.class_id = $('#{{ $classId }}').val();
                @endif
            }
        },
        columns: [
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function (data) {
                    return '<input type="checkbox" class="row-checkbox" data-id="' + data + '">';
                },
                className: 'no-print',
            },
            { data: 'id',           name: 'invoice_master.id' },
            { data: 'gr_no',        name: 'invoice_master.gr_no' },
            { data: 'student_name', name: 'students.name', searchable: true },
            { data: 'total_amount', name: 'invoice_master.total_amount' },
            { data: 'discount',     name: 'invoice_master.discount' },
            { data: 'paid_status',  name: 'paid_status',  visible: false, className: 'hidden-print no-print' },
            { data: 'paid_amount',  name: 'invoice_master.paid_amount' },
            { data: 'balance',      name: 'balance', searchable: false, orderable: false },
            { data: 'due_status',   name: 'due_status',   visible: false, className: 'hidden-print no-print' },
            { data: 'due_date',     name: 'invoice_master.due_date' },
            { data: 'created_at',   name: 'invoice_master.created_at' },
            { defaultContent: optHtml, className: 'hidden-print no-print' },
        ],
    });

    $('#{{ $tableId }} tbody').on('mouseenter', '.edit-option', function () {
        $(this).attr('href', '{{ URL("fee/chalan/") }}/' + {{ $jsVar }}.row($(this).parents('tr')).data().id);
        $(this).tooltip('show');
    });
    $('#{{ $tableId }} tbody').on('mouseenter', '.print-invoice', function () {
        $(this).attr('href', '{{ URL("fee/invoice/") }}/' + {{ $jsVar }}.row($(this).parents('tr')).data().id);
        $(this).tooltip('show');
    });
    $('#{{ $tableId }} tbody').on('mouseenter', '.edit-invoice', function () {
        $(this).attr('href', '{{ URL("fee/edit-invoice/?id=") }}' + {{ $jsVar }}.row($(this).parents('tr')).data().id);
        $(this).tooltip('show');
    });
    $('#{{ $tableId }} tbody').on('mouseenter', '.group-invoice', function () {
        $(this).attr('href', '{{ URL("fee/group-chalan/") }}/' + {{ $jsVar }}.row($(this).parents('tr')).data().guardian_id);
        $(this).tooltip('show');
    });

    var {{ $searchFn }} = $.fn.dataTable.util.throttle(
        function (colIdx, val, exactmatch) {
            var regExSearch = '^' + val + '$';
            {{ $jsVar }}
                .column(colIdx)
                .search(exactmatch ? regExSearch : val, true, false)
                .draw();
        },
        1000
    );

    $('#{{ $paidId }}').on('change', function () {
        {{ $searchFn }}(6, this.value, (this.value === ''));
    });
    $('#{{ $dueId }}').on('change', function () {
        {{ $searchFn }}(9, this.value, (this.value === ''));
    });

    @if($showClassFilter)
    $('#{{ $classId }}').on('change', function () {
        {{ $jsVar }}.ajax.reload();
    });
    @endif

    $('#{{ $selAllId }}').on('click', function () {
        var checked = $(this).is(':checked');
        $('#{{ $tableId }} tbody .row-checkbox').prop('checked', checked);
    });
    $('#{{ $tableId }} tbody').on('change', '.row-checkbox', function () {
        var total   = $('#{{ $tableId }} tbody .row-checkbox').length;
        var checked = $('#{{ $tableId }} tbody .row-checkbox:checked').length;
        $('#{{ $selAllId }}').prop('checked', total === checked);
    });
});
</script>
@endpush
