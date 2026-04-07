<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SITREP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

 <link rel="stylesheet" href="http://127.0.0.1:8000/mazer/compiled/css/app.css" />
    <link rel="stylesheet" href="http://127.0.0.1:8000/mazer/compiled/css/custom.css" />

<style>
    .total {
        background-color: #077b9c21;
        color: #000;
    }

    .grand-total {
        background-color: #ffb3098c;
        color: #000;
    }

    .table tbody td.count {
        text-align: center;
    }

    body {
        font-family: Arial, sans-serif;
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


    .print-flex {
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
    }

    #causeOfDeathDonutChart,
    #provinceBarChart {
        width: 100% !important;
        height: auto !important;
    }





    @media print {
        .card-header h3 {
            text-align: center !important;
            print-color-adjust: exact;
        }

        .download-btn {
            display: none !important;
        }

        /* .floodChrt {
            display: none !important;
        } */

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




        .pdf-block h5,
        .pdf-block h6 {
            margin-top: 50px !important;
        }


    }
</style>
</head>
<body>
<div class="page-content">
    <section class="row">
        <div class="col-md-12">
            <div class="card mt-4" id="pdfContent">
                <button class="download-btn" onclick="printPDFContent()"><i class="bi bi-printer"></i></button>
                <h3 class="mb-3 mt-3 text-center col-md-12">
                    MONSOON SITREP - {{ $sitrep[0]->date->format('d F Y') }}
                </h3>
                <div class="card-body">
                    <div class="pdf-block">
                        <h5>1. <span class="text-decoration-underline">Casualties and Injuries (Last 24 Hours)</span></h5>
                        @include('sitreps.partials.death-injuries-report')
                        @include('sitreps.partials.cumulative-death-report')
                    </div>
                    <div class="pdf-block">
                        <h5>2. <span class="text-decoration-underline">Damage to Infrastructure & Private Property (Last 24 Hours)</span></h5>
                        @include('sitreps.partials.damage-report')
                        @include('sitreps.partials.cumulative-damage-report')
                    </div>
                    <div class="pdf-block">
                        <h5>3. <span class="text-decoration-underline">Flood Relief Activities (Last 24 hours)</span></h5>
                        @include('sitreps.partials.flood-report')
                        @include('sitreps.partials.cumulative-flood-report')
                        <h5>4. <span class="text-decoration-underline">Relief Camps & Medical Camp (Last 24 hours)</span></h5>
                        @include('sitreps.partials.camp-report')
                        @include('sitreps.partials.cumulative-camp-report')
                        <h5>5. <span class="text-decoration-underline">Rescue Operations (Last 24 hours)</span></h5>
                        @include('sitreps.partials.rescue-report')
                        @include('sitreps.partials.cumulative-rescue-report')
                    </div>
                    
                    <div class="pdf-block" id="annex">
                        <h5>7. <span class="text-decoration-underline">Annex </span></h5>
                        @include('sitreps.partials.annex-report')
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <script src="http://127.0.0.1:8000/mazer/extensions/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="http://127.0.0.1:8000/mazer/compiled/js/app.js"></script>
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
</body>
</html>