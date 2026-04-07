@extends('layouts.app')

@section('title', __('Monsoon Sitrep'))
<style>
    .page-content {
      font-family: Arial, sans-serif !important;
    }
    h6, .h6, h5, .h5, h4, .h4, h3, .h3, h2, .h2, h1, .h1, p, li, ul{
        color: #000 !important;
    }
    .total {
        background-color: #82c3d521;
        color: #000;
    }

    .grand-total {
        background-color: #ffb30938;
        color: #000;
    }
    td {
        text-align: center;
    }
    .table tbody td.count {
        text-align: center;
    }

    body {
        background-color: #f4f6f8;
        margin: 0;
        padding: 0;
    }

    #pdfContent {
        padding: 0px 30px;
        background: #ffffff;
        margin: 20px auto;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
    }

    .card-header {
        padding: 0px;
        display: flex
    }

    .download-btn {
        float: right;
    }

    .chart {
        margin-top: 20px;
    }

    .section {
        margin-bottom: 30px;
    }

    .top-info {
        padding: 20px;
        background-color: #e3f2fd;
        border-left: 5px solid #2196f3;
        margin-bottom: 25px;
        border-radius: 8px;
    }

    .download-btn {
        position: absolute;
        border: 3px solid #268fff;
        background: transparent;
        color: #268fff;
        padding: 8px;
        border-radius: 8px;
        cursor: pointer;
        right: 3%;
        margin-top: 15px;
    }

    .download-btn:hover {
        background-color: #1565c0;
        color: #fff;
    }

    ul.feature-list {
        margin-top: 15px;
        padding-left: 20px;
    }

    ul.feature-list li {
        margin-bottom: 8px;
        color: #333;
    }

    .pdf-block h5,
    .pdf-block h6 {
        margin-top: 50px !important;
    }

    #causeOfDeathDonutChart,
    #provinceBarChart {
        width: 100% !important;
        height: auto !important;
    }
    
        .province-punjab td {
        background-color:#f3e9ff !important; /* Light Blue */
        }

        .province-sindh td {
        background-color: #a1e7e599 !important; /* Light Green */
        }

        .province-balochistan td {
        background-color: #e1e4ff !important; /* Light Yellow */
        }


        .province-kp td {
        background-color: #fce4ec!important; /* Light Pink */
        }

        .province-ajk td {
        background-color: #cafffa !important; /* Light Purple */
        }

        .province-gb td {
        background-color: #f3e5f5!important; /* Lilac */
        }

        .province-ict td {
        background-color: #f1f8e9!important; /* Pale Green */
        }
    @media print {
        .card-header h3 {
            text-align: center !important;
            print-color-adjust: exact;
        }

        .download-btn {
            display: none !important;
        }

        .floodChrt {
            display: none !important;
        }

        #annex {
            display: none !important;
        }

        table thead {
            background-color: #0b690c3b !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        table .total {
            background-color: #dfeef2 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        table .grand-total {
            background-color: #cc150224 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            color: #000 !important;
        }
        .pdf-block h5,
        .pdf-block h6 {
            margin-top: 50px !important;
        }

    }
</style>
@section('content')
@php
use Carbon\Carbon;
// Heading Dates
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';
@endphp
<div class="page-content">
    <section class="row">
        <div class="col-md-12">
            <div class="card mt-1" id="pdfContent">
                <button class="download-btn" onclick="printPDFContent()"><i class="bi bi-printer"></i></button>
                <div class="card-body">
                    <h3 class="mb-3 mt-3 text-center col-md-12">
                        Losses Summary Monsoon 2025 - ({{ $startDate }} to {{ $endDate }})
                    </h3>
                    <div class="pdf-block">
                       <table class="table table-bordered mt-4">
                            <thead class="table-secondary text-center">
                                <tr>
                                    <th rowspan="2" class="vl">Province</th>
                                    <th colspan="4">Deceased</th>
                                    <th colspan="4">Injured</th>
                                    <th colspan="2">House Damage</th>
                                    <th rowspan="2">Livestock</th>
                                </tr>
                                <tr>
                                    <th>Male</th>
                                    <th>Female</th>
                                    <th>Children</th>
                                    <th>Total</th>
                                    <th>Male</th>
                                    <th>Female</th>
                                    <th>Children</th>
                                    <th>Total</th>
                                    <th>Partial</th>
                                    <th>Full</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($provinceCStats as $province => $data)
                                    @php
                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                    @endphp
                                    <tr class="total province-{{ $provinceClass }}">
                                        <td class="count"><strong>{{ $province }}</strong></td>
                                        <td>{{ $data['deaths_male'] }}</td>
                                        <td>{{ $data['deaths_female'] }}</td>
                                        <td>{{ $data['deaths_children'] }}</td>
                                        <td>{{ $data['deaths_male'] + $data['deaths_female'] + $data['deaths_children'] }}</td>
                                        <td>{{ $data['injuries_male'] }}</td>
                                        <td>{{ $data['injuries_female'] }}</td>
                                        <td>{{ $data['injuries_children'] }}</td>
                                        <td>{{ $data['injuries_male'] + $data['injuries_female'] + $data['injuries_children'] }}</td>
                                        <td>{{ $data['houses_full'] }}</td>
                                        <td>{{ $data['houses_partial'] }}</td>
                                        <td>{{ $data['livestock_perished'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="text-center text-muted">N/A</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <h3 class="mb-3 mt-3 text-center col-md-12">
                        Relief Operations Monsoon 2025 - ({{ $startDate }} to {{ $endDate }})
                    </h3>
                    <div class="pdf-block">
                       <table class="table table-bordered mt-4">
                            <thead class="table-secondary text-center">
                                <tr>
                                    <th rowspan="2" class="vl">Province</th>
                                    <th colspan="2">Rescue Operations</th>
                                    <th rowspan="2">Flood Relief Items</th>
                                    <th colspan="2">Relief & Medical Camps</th>
                                </tr>
                                <tr>
                                    <th>No. of Rescue Operations</th>
                                    <th>No. of Persons Rescued</th>
                                    <th>No. of Relief Camps</th>
                                    <th>No. of Medical Camps</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($provinceCStats as $province => $data)
                                    @php
                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                    @endphp
                                    <tr class="total province-{{ $provinceClass }}">
                                        <td class="count"><strong>{{ $province }}</strong></td>
                                        <td>{{ $data['no_of_operation'] }}</td>
                                        <td>{{ $data['no_of_people_rescue']}}</td>
                                        <td>{{ $data['no_of_flood_activities'] }}</td>
                                        <td>{{ $data['no_of_relief_camps'] }}</td>
                                        <td>{{ $data['no_of_medical_camps'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">N/A</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
<!-- ApexCharts -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<!-- jsPDF & html2canvas -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
    function printPDFContent() {
        const originalContent = document.body.innerHTML;
        const printSection = document.getElementById('pdfContent').innerHTML;

        document.body.innerHTML = printSection;
        window.print();
        document.body.innerHTML = originalContent;
        location.reload(); // To reload scripts like charts
    }
</script>