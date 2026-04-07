<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SITREP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body {
        background: linear-gradient(135deg, #f4f6f9 0%, #e3ebf6 100%);
 
    }
    html, body {
  margin: 0;
  padding: 0;
  overflow-x: hidden;
  height: 100%;
}

    .section-header {
        font-size: 1.5rem;
        font-weight: bold;
        color: #333;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid #0d6efd;
        padding-bottom: 0.5rem;
    }

    .province-block {
        margin-bottom: 3rem;
    }

    .card-custom {
        /* border: 4px solid !important; */
        /* border-image: linear-gradient(45deg, #00c6ff, #0072ff) 1 !important; */
        border-radius: 0px !important;
        box-shadow: 0 6px 22px rgba(0, 0, 0, 0.08);
        transition: all 0.5s ease-in-out;
        background: linear-gradient(135deg, #f5ffeb 0%, #ffdff7 100%);
        border-left: 4px solid green !important;
        margin-bottom: 15px;
    }

    /* .card-custom:hover {
        transform: translateY(-8px);
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.15);
    } */

    .image-box {
        width: 120px;
        height: 120px;
        border-radius: 0.75rem;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(45deg, #e0f7ff, #e6f0f9);
        padding: 6px;
        margin-right: 15px;
        box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
    }

    .image-box img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .title.mb-2 {
        font-size: 20px;
    }

    .title {
        font-weight: 600;
        font-size: 1.5rem;
        padding: 6px 12px;
        /* border-radius: 12px; */
            background: linear-gradient(to right, #ff95ab36, #cfc6ff9e);
        color: black;
        display: inline-block;
        margin-bottom: 0.5rem;
        border: 2px solid #8d8c8c;
    }

    .title-orange {
        background: linear-gradient(to right, #ff7e5f, #feb47b);
        color: white;
    }

    .subtitle {
        font-size: 1.3rem;
        font-weight: 700;
        /* background: -webkit-linear-gradient(45deg, #b5bec0, #0072ff); */
        -webkit-background-clip: text;
        /* -webkit-text-fill-color: transparent; */
        color: #d49218;
    }

    .value {
        font-size: 1.3rem;
        font-weight: 700;
        background: -webkit-linear-gradient(45deg, #00c6ff, #0072ff);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .table-sm td,
    .table-sm th {
        font-size: 0.875rem;
        vertical-align: middle;
    }

    .table thead {
        background: linear-gradient(90deg, #eaf9ff, #f5fafe);
        font-weight: 600;
        color: #333;
    }

    .table-bordered {
        border: 1px solid #3d3e3f !important;
        /* border-radius: 0.75rem; */
        overflow: hidden;
        box-shadow: 0 4px 8px rgb(0 0 0 / 26%);
    }

    .table-bordered th,
    .table-bordered td {
        border-color: #dee2e6;
    }


    .db_head_title {

        padding: 20px;
        border-radius: 12px;
        background: linear-gradient(135deg, #ffbfbf, #50f7ff, #6a11cb85);
        color: #5e3d00;
        border: 3px solid;
        border-image: linear-gradient(45deg, #00c6ff, #0072ff, #6a11cb) 1;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
        font-weight: 600;
        /* font-size: 1.2rem; */
    }

    td {
        padding: 2px !important;
        font-size: 17px !important;
        color: black !important;
        border: 1px solid black !important;
    }

    th {
        padding: 6px !important;
        border: 1px solid black !important;
        background-color: #00adff0f !important;
    }
    .mb-f{
        margin-bottom: 30px;
    }
</style>
  
</head>
<body>

  <div class="page-content ">
    <section class="row">
        <div class="col-md-12">
            <div class="container">
                <h2 class="text-center mb-3 db_head_title">Sitrep at a Glance : Pakistan</h2>

                <!-- First Row -->
                <div class="row g-4">

                    <!-- Deaths -->
                    <div class="col-md-4">
                        <div class="card card-custom p-3 bg-white">
                            <div class="d-flex align-items-center">
                                <div class="image-box">
                                    <img src="{{ asset('/mazer/static/images/icons/1.png') }}" alt="Deaths" />
                                </div>
                                <div>
                                    <div class="title">Deaths</div>
                                    <div class="value">Total: {{ number_format($overallTotals['deaths']['total']) }}</div>
                                    <div class="subtitle">Today: {{ number_format($todayTotals['deaths']['total']) }}</div>
                                </div>
                            </div>
                            <hr>
                            <div class="title mb-2">Death Category Wise</div>
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Today</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><i class="bi bi-gender-male me-1 text-primary"></i> Male</td>
                                        <td>{{ number_format($todayTotals['deaths']['male']) }}</td>
                                        <td>{{ number_format($overallTotals['deaths']['male']) }}</td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-gender-female me-1 text-danger"></i> Female</td>
                                        <td>{{ number_format($todayTotals['deaths']['female']) }}</td>
                                        <td>{{ number_format($overallTotals['deaths']['female']) }}</td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-person-fill me-1 text-warning"></i> Children</td>
                                        <td>{{ number_format($todayTotals['deaths']['children']) }}</td>
                                        <td>{{ number_format($overallTotals['deaths']['children']) }}</td>
                                    </tr>
                                </tbody>
                            </table>


                        </div>
                    </div>

                    <!-- Injuries -->
                    <div class="col-md-4">
                        <div class="card card-custom p-3 bg-white">
                            <div class="d-flex align-items-center">
                                <div class="image-box">
                                    <img src="{{ asset('/mazer/static/images/icons/2.png')}}" alt="Injuries" />
                                </div>
                                <div>
                                    <div class="title">Injuries</div>
                                    <div class="value">Total: {{number_format($overallTotals['injuries']['total'])}}</div>
                                    <div class="subtitle">Today: {{number_format($todayTotals['injuries']['total'])}}</div>
                                </div>
                            </div>
                            <hr>
                            <div class="title mb-2">Injuries Category Wise</div>
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Today</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><i class="bi bi-gender-male me-1 text-primary"></i> Male</td>
                                        <td>{{ number_format($todayTotals['injuries']['male'])}}</td>
                                        <td>{{ number_format($overallTotals['injuries']['male'])}}</td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-gender-female me-1 text-danger"></i> Female</td>
                                        <td>{{ number_format($todayTotals['injuries']['female'])}}</td>
                                        <td>{{ number_format($overallTotals['injuries']['female'])}}</td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-person-fill me-1 text-warning"></i> Children</td>
                                        <td>{{ number_format($todayTotals['injuries']['children'])}}</td>
                                        <td>{{ number_format($overallTotals['injuries']['children'])}}</td>
                                    </tr>
                                </tbody>
                            </table>

                        </div>
                    </div>



                    <!-- House Damage -->
                    <div class="col-md-4">
                        <div class="card card-custom p-3 bg-white">
                            <div class="d-flex align-items-center">
                                <div class="image-box">
                                    <img src="{{ asset('/mazer/static/images/icons/3.png') }}" alt="House Damage" />
                                </div>
                                <div>
                                    <div class="title">House Damage</div>
                                    <div class="value">Total: {{ number_format($overallTotals['houses']['total'])}}</div>
                                    <div class="subtitle">Today: {{ number_format($todayTotals['houses']['total'])}}</div>
                                </div>
                            </div>
                            <hr>
                            <div class="title mb-2">House Damage Category Wise</div>
                            <table class="table table-bordered table-sm  mb-f">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Today</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Partial</td>
                                        <td>{{ number_format($todayTotals['houses']['partial'])}}</td>
                                        <td>{{ number_format($overallTotals['houses']['partial'])}}</td>
                                    </tr>
                                    <tr>
                                        <td> Full</td>
                                        <td>{{ number_format($todayTotals['houses']['partial'])}}</td>
                                        <td>{{ number_format($overallTotals['houses']['full'])}}</td>
                                    </tr>
                                </tbody>
                            </table>

                        </div>
                    </div>

                    <!-- Livestock -->


                </div>

                <!-- Second Row: Flood Relief Activities -->
                <div class="row g-4 ">

                    <!-- Flood Relief Summary -->

                    <div class="col-md-4">
                        <div class="card card-custom p-3 bg-white">
                            <div class="d-flex align-items-center">
                                <div class="image-box">
                                    <img src="{{ asset('/mazer/static/images/icons/6.png') }}" alt="Flood Relief" />
                                </div>
                                <div>
                                    <div class="title ">Flood Relief Activities</div>
                                    <div class="value">Total: {{ number_format($overallTotals['flood_reliefs']['total'])}}</div>
                                    <div class="subtitle">Today: {{ number_format($todayTotals['flood_reliefs']['total'])}}</div>
                                </div>
                            </div>
                            <hr>
                            <div class="title mb-2">Flood Relief Activities - Category Wise</div>
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Today</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($overallTotals['flood_reliefs']['activities'] as $name => $total)
                                    <tr>
                                        <td>{{ $name }}</td>
                                        <td>{{ number_format($todayTotals['flood_reliefs']['activities'][$name] ?? 0 )}}</td>
                                        <td>{{ number_format($total) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>

                        </div>
                    </div>

                    <div class="col-md-8">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card card-custom p-3 bg-white">
                                    <div class="d-flex align-items-center">
                                        <div class="image-box">
                                            <img src="{{ asset('/mazer/static/images/icons/5.png') }}" alt="Livestock" />
                                        </div>
                                        <div>
                                            <div class="title">Livestock</div>
                                            <div class="value">Total: {{ number_format($overallTotals['livestock'])}}</div>
                                            <div class="subtitle">Today: {{ number_format($todayTotals['livestock'])}}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card card-custom p-3 bg-white">
                                    <div class="d-flex align-items-center">
                                        <div class="image-box">
                                            <img src="{{ asset('/mazer/static/images/icons/7.png') }}" alt="Relief Camps" />
                                        </div>
                                        <div>
                                            <div class="title">Relief Camps</div>
                                            <div class="value">Total: {{ number_format($overallTotals['relief_camps']['no_of_camps'])}}</div>
                                            <div class="subtitle">Today: {{ number_format($todayTotals['relief_camps']['no_of_camps'])}}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Medical Camps -->
                            <div class="col-md-6">
                                <div class="card card-custom p-3 bg-white">
                                    <div class="d-flex align-items-center">
                                        <div class="image-box">
                                            <img src="{{ asset('/mazer/static/images/icons/8.png') }}" alt="Medical Camps" />
                                        </div>
                                        <div>
                                            <div class="title">Medical Camps</div>
                                            <div class="value">Total: {{ number_format($overallTotals['medical_camps']['no_of_camps'])}}</div>
                                            <div class="subtitle">Today: {{ number_format($todayTotals['medical_camps']['no_of_camps'])}}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Rescue Operations -->
                            <div class="col-md-6">
                                <div class="card card-custom p-3 bg-white">
                                    <div class="d-flex align-items-center">
                                        <div class="image-box">
                                            <img src="{{ asset('/mazer/static/images/icons/9.png') }}"
                                                alt="Rescue Operations" />
                                        </div>
                                        <div>
                                            <div class="title">Rescue Operations</div>
                                            <div class="value">Total: {{ number_format($overallTotals['rescue_operations']['no_of_operation'])}}</div>
                                            <div class="subtitle">Today: {{ number_format($todayTotals['rescue_operations']['no_of_operation'])}}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>


                    </div>











                </div>


                <!-- Third Row: Relief Camps, Medical Camps, Rescue Operations -->
                <div class="row g-4 ">



                </div>

            </div>
            
        </div>
    </section>
</div>












<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script src="http://127.0.0.1:8000/mazer/static/js/components/dark.js"></script>
    <script src="http://127.0.0.1:8000/mazer/extensions/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="http://127.0.0.1:8000/mazer/compiled/js/app.js"></script>
</body>
</html>
