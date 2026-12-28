@extends('admin.layouts.printable')
@section('title', 'Student Fee Voucher | ')

@section('head')

    <style type="text/css">
        .invoice-title h2,
        .invoice-title h3 {
            display: inline-block;
        }

        .table {
            width: auto;
            margin-top: 15px;
        }

        .table>tbody>tr>.no-line {
            border-top: none;
        }

        .table>thead>tr>.no-line {
            border-bottom: none;
        }

        .table>tbody>tr>.thick-line {
            border-top: 1px solid;
        }


        body {
            padding: 0px 0px;
            margin: 0px;
            font-size: 14px;
        }

        .table-bordered th,
        .table-bordered td {
            border: 1px solid black !important;
            padding: 0px;
        }

        .table>tbody>tr>td {
            padding: 1px;
        }

        a[href]:after {
            content: none;
            /*      content: " (" attr(href) ")";*/
        }
    </style>

@endsection

@section('content')
    <div style="display: flex; gap: 10px; padding: 5px; ">

        <div style="border: 1px solid black; padding: 2px; width: 450px; ">
            <div id="address" style="width: 100%;">
                <table style="width: 100%">
                    <tbody>
                        <tr>
                            <td rowspan="3" style="padding: 5px">
                                <img alt="image" width="80px" src="{{ tenancy()->tenant->system_info['general']['logo'] ? route('system-setting.logo') : URL('/img/logo-1.png')}}">
                            </td>
                            <td>
                                <h2 class="text-center text-success">{{ tenancy()->tenant->system_info['general']['name'] }}</h2>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-center">{{ tenancy()->tenant->system_info['general']['address']}}. Tel {{ tenancy()->tenant->system_info['general']['contact_no']}}</td>
                        </tr>
                    </tbody>
                </table>
                <table style="width: 100%">
                    <tbody>
                        <tr style="border-top:1px solid black">
                            <td>{{ tenancy()->tenant->system_info['general']['bank']['name'] }}</td>
                            <td rowspan="3" style="padding-top: 10px">
                                <img alt="image" src="{{ URL('/img/bank.png') }}" style="width: 43px;">
                            </td>
                        </tr>
                        <tr>
                            <td>{{ tenancy()->tenant->system_info['general']['bank']['address'] }}</td>
                        </tr>
                        <tr>
                            <td>Account No. {{ tenancy()->tenant->system_info['general']['bank']['account_no'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <h4 class="text-center text-danger" style="width: 100%; border:1px solid black"> Student's Copy </h4>
            <div id="stdcopy">
                <table style="margin-top: 15px">
                    <tbody>
                        <tr>
                            <td width="250px">Bill No. <u>@{{ Invoice.id }}</u></td>
                            <td width="250px">Issue Date. <u>@{{ formatDate(Invoice.created_at) }}</u></td>
                        </tr>
                        <tr>
                            <td><span v-if="Invoice.paid_amount" class="label label-success hidden-print"> PAID </span><span
                                    v-else class="label label-danger hidden-print"> UNPAID </span></td>
                            <td>Due Date. <u>@{{ Invoice.due_date }}</u></td>
                        </tr>
                        <tr>
                            <td>Name. <u>{{ $student->name }}</u></td>
                            <td>Father's Name. <u>{{ $student->father_name }}</u></td>
                        </tr>
                        <tr>
                            <td>Class. <u>{{ $student->std_class->prifix }}</u></td>
                            <td>G.R No. <u>{{ $student->gr_no }}</u></td>
                        </tr>
                        <tr>
                            <td colspan="2">Fee for the month. <u>
                                    <span v-for="month in Invoice.invoice_months">
                                        @{{ month.month }},
                                    </span>
                                </u></td>
                        </tr>
                    </tbody>
                </table>
                <div style="height: 225px">

                    <table class="table table-bordered">
                        <tbody>
                            <tr style="background: blue; color: white;">
                                <th width="300px">
                                    <span>Particulars</span>
                                </th>
                                <th width="200px">Amount</th>
                            </tr>

                            <tr v-for="detail in Invoice.invoice_detail">
                                <td>@{{ detail.fee_name }}</td>
                                <td>@{{ detail.amount }}</td>
                            </tr>

                            <tr v-if="Invoice.discount > 0">
                                <th>Discount</th>
                                <th>@{{ Invoice.discount }}</th>
                            </tr>

                            <tr>
                                <th class="text-right">Payable within due date</th>
                                <th>@{{ Invoice.net_amount }}/-</th>
                            </tr>
                            <tr>
                                <td class="text-right">Payable after due date</td>
                                <td>@{{ Invoice.net_amount + Invoice.late_fee }}/-</td>
                            </tr>
                        </tbody>
                    </table>
                    <p style="margin-top: 10px;">Amount In Words: <u>@{{ inwords() }}</u></p>
                </div>
                {{-- Bar Code --}}
                @if(tenancy()->tenant->system_info['general']['show_chalan_barcode'] ?? true)
                <div class="text-center">
                    <svg class="barcode"
                        jsbarcode-format="CODE128"
                        jsbarcode-value="{{ $invoice->id }}"
                        jsbarcode-width="2"
                        jsbarcode-height="20"
                        jsbarcode-displayValue="false"
                        jsbarcode-fontSize="10">
                    </svg>
                </div>
                @endif

                <p style="margin-bottom: 5px; border-bottom: 1px solid">Accountant Signature</p>

                @if(tenancy()->tenant->system_info['general']['show_chalan_terms'] ?? true)
                <ol style="margin-bottom: 5px; font-size:10px">
                    @php
                        $terms = tenancy()->tenant->system_info['general']['chalan_term_and_Condition'];
                        $formatted_terms = nl2br(e($terms));
                    @endphp
                    {!! $formatted_terms !!}
                </ol>
                @endif
            </div>
        </div>

        <div 
            style="border: 1px solid black; padding: 2px; width: 450px;"
            id="schoolcopy">
            <div v-html="address"></div>
            <h4 class="text-center text-danger" style="width: 100%; border:1px solid black"> School's Copy </h4>
            <div v-html="schoolcopy"></div>
        </div>

        @if(tenancy()->tenant->system_info['general']['show_bank_copy'] ?? true)
        <div
            style="border: 1px solid black; padding: 2px; width: 450px;"
            id=bankcopy>
            <div v-html="address"></div>
            <h4 class="text-center text-danger" style="width: 100%; border:1px solid black"> Bank's Copy </h4>
            <div v-html="schoolcopy"></div>
        </div>
        @endif


    </div>

@endsection


@section('script')

@endsection

@section('vue')

    <script type="text/javascript">
        if (document.querySelectorAll('.barcode').length > 0) {
            JsBarcode(".barcode").init();
        }

        var app = new Vue({
            el: '#app',
            data: {
                Invoice: {!! json_encode($invoice, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!},
                Student: {!! json_encode($student, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!},
                schoolcopy,
                address,
            },

            mounted: function() {
                this.schoolcopy = $("#stdcopy").html();
                this.address = $("#address").html();
                window.print();
            },

            methods: {
                inwords: function() {
                    var inWords = toWords(this.Invoice.net_amount);
                    return inWords.charAt(0).toUpperCase() + inWords.slice(1);
                },
                formatDate(dateString) {
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    };
                    return new Date(dateString).toLocaleDateString(undefined, options);
                }
            }
        });
    </script>

@endsection
