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


    /* .print-flex {
        display: flex !important;
        flex-wrap: nowrap !important;
    }

    .print-30 {
        width: 25% !important;
        flex: 0 0 25% !important;
        max-width: 25% !important;
    }

    .print-70 {
        width: 70% !important;
        flex: 0 0 70% !important;
        max-width: 70% !important;
    } */

    #causeOfDeathDonutChart,
    #provinceBarChart {
        width: 100% !important;
        height: auto !important;
    }





    @media print {
        body {
           font-family: Arial, sans-serif !important;
        }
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
        /* .print-70 {
            width: 10% !important;
            flex: 0 0 40% !important;
            max-width: 20% !important;
        } */
        /* .apexcharts-canvas{
            width: 100% !important;
        }
        .apexcharts-canvas svg{
            width: 1000px !important;
        } */

        /* .print-flex {
            display: flex !important;
            flex-wrap: nowrap !important;
        }

        .print-30 {
            width: 20% !important;
            flex: 0 0 25% !important;
            max-width: 25% !important;
        }

        .print-70 {
            width: 40% !important;
            flex: 0 0 40% !important;
            max-width: 40% !important;
        }

        #causeOfDeathDonutChart,
        #provinceBarChart {
            width: 100% !important;
            height: auto !important;
        } */


  .col-md-8, .col-sm-8, .print-70 {
        width: 100% !important;
        max-width: 100% !important;
    }

    #provinceBarChart {
        width: 80% !important;
        margin-left: auto !important;
        margin-right: auto !important;
        display: block !important;
        overflow: visible !important;
    }

    #provinceBarChart canvas,
    #provinceBarChart svg {
        width: 100% !important;
        height: auto !important;
    }

        .pdf-block h5,
        .pdf-block h6 {
            margin-top: 50px !important;
        }


    }
</style>
@section('content')
<div class="page-content">
    <section class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-body">
                    <form id="dateFilterForm" method="GET" action="{{ route('sitrep.dailyReport') }}">
                        <div class="row g-3 align-items-end">
                            <!-- Date From -->
                            <div class="col-md-2">
                                <label for="date_from" class="form-label">Date From</label>
                                <input type="date" id="date_from" name="date_from"
                                    class="form-control"
                                    value="{{ request('date_from') ?? now()->format('Y-m-d') }}">
                            </div>

                            <!-- Time From -->
                            <div class="col-md-2">
                                <label for="time_from" class="form-label">Time From</label>
                                <input type="time" id="time_from" name="time_from"
                                    class="form-control"
                                    value="{{ request('time_from') ?? now()->format('H:i') }}"
                                    step="60"> <!-- step="60" means 1-minute intervals -->
                            </div>

                            <!-- Submit Button -->
                            <div class="col-md-1">
                                <button type="submit" class="btn btn-primary w-100">Submit</button>
                            </div>

                            <!-- Clear Button -->
                            <div class="col-md-1">
                                <button type="button" id="resetFilterBtn" class="btn btn-secondary w-100"
                                        onclick="window.location.href='{{ route('sitrep.dailyReport') }}'">
                                    Clear
                                </button>
                            </div>
                        </div>
                    </form>
                </div>


            </div>
            <div class="card mt-4" id="pdfContent">
                <button class="download-btn" onclick="printPDFContent()"><i class="bi bi-printer"></i></button>
                <h3 class="mb-3 mt-3 text-center col-md-12">
                    MONSOON 2025 SITREP # {{ explode('-', $sitrep[0]->sitrepId)[2] }} - ({{ $sitrep[0]->date->format('d F Y') }})
                </h3>
                <div class="card-body">
                    <div class="pdf-block">
                        <h5 class="heading-custom">1. <span class="span_ul">Casualties and Injuries {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d-m-Y') : '(Last 24 Hours)' }} </span></h5>
                        @include('sitreps.partials.death-injuries-report')
                        @include('sitreps.partials.cumulative-death-report')
                    </div>
                    <div class="pdf-block">
                        <h5 class="heading-custom">2. <span class="span_ul">Damage to Infrastructure & Private Property {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d-m-Y') : '(Last 24 Hours)' }}</span></h5>
                        @include('sitreps.partials.damage-report')
                        @include('sitreps.partials.cumulative-damage-report')
                    </div>
                    <div class="pdf-block">
                        <h5 class="heading-custom">3. <span class="span_ul">Flood Relief Activities {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d-m-Y') : '(Last 24 Hours)' }}</span></h5>
                        @include('sitreps.partials.flood-report')
                        @include('sitreps.partials.cumulative-flood-report')
                        <h5 class="heading-custom">4. <span class="span_ul">Relief Camps & Medical Camp {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d-m-Y') : '(Last 24 Hours)' }}</span></h5>
                        @include('sitreps.partials.camp-report')
                        @include('sitreps.partials.cumulative-camp-report')
                        <h5 class="heading-custom">5. <span class="span_ul">Rescue Operations {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d-m-Y') : '(Last 24 Hours)' }}</span></h5>
                        @include('sitreps.partials.rescue-report')
                        @include('sitreps.partials.cumulative-rescue-report')
                    </div>
                    {{-- <div class="pdf-block">
                        <h5 class="heading-custom">6. <span class="span_ul">Inundation Area Damage</span></h5>
                        @include('sitreps.partials.area-damage-report')
                    </div> --}}
                    <div class="pdf-block" id="annex">
                        <h5 class="heading-custom">7. <span class="span_ul">Annex </span></h5>
                        @include('sitreps.partials.annex-report')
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