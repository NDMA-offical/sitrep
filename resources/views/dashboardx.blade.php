@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    <div class="page-heading">
        <h3>Dashboard</h3>
    </div>

    <div class="page-content">
        <section class="row">
            <div class="col-md-12">

                {{-- Optional session message --}}
                @if (session('status'))
                    <div class="alert alert-success alert-dismissible show fade">
                        {{ session('status') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                {{-- Date Filter Form --}}
                <div class="card mb-4">
                    <div class="card-body">
                        <form id="dateFilterForm" action="javascript:void(0);">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label for="date_from" class="form-label">Date From</label>
                                    <input type="date" id="date_from" name="date_from"
                                        class="form-control"
                                        value="{{ request('date_from') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-3">
                                    <label for="date_to" class="form-label">Date To</label>
                                    <input type="date" id="date_to" name="date_to"
                                        class="form-control"
                                        value="{{ request('date_to') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Submit</button>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" id="resetFilterBtn" class="btn btn-secondary w-100">Clear</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Death Chart --}}
                <div class="row">
                    <!-- Death Pie Chart -->
                    <div class="col-md-4 mb-2">
                        <div class="card mb-1">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-3">Total Deaths: <span id="total-death">0</span></h6>
                                    <small class="text-success">
                                        <span id="date-from">
                                            {{ \Carbon\Carbon::parse(request('date_from') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                        to <span id="date-to">
                                            {{ \Carbon\Carbon::parse(request('date_to') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                    </small>
                                </div>
                                <div id="death-chart" style="height: 200px;"></div>
                                <div id="death-total" class="graph_count"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-body graph-card">
                                <div class="row">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="mb-3">Cause of Deaths – Province Wise</h6>
                                        <small class="text-success">
                                            <span id="date-from">
                                                {{ \Carbon\Carbon::parse(request('date_from') ?? date('Y-m-d'))->format('d F Y') }}
                                            </span>
                                            to <span id="date-to">
                                                {{ \Carbon\Carbon::parse(request('date_to') ?? date('Y-m-d'))->format('d F Y') }}
                                            </span>
                                        </small>
                                    </div>
                                </div>
                                {{-- Individual Province Charts --}}
                                <div class="row" id="province-charts-container"></div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Injured Chart --}}
                <div class="row">
                    <!-- Injured Pie Chart -->
                    <div class="col-md-4 mb-2">
                        <div class="card mb-1">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-3">Total Injuries: <span id="total-injury">0</span></h6>
                                    <small class="text-success">
                                        <span id="date-from">
                                            {{ \Carbon\Carbon::parse(request('date_from') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                        to <span id="date-to">
                                            {{ \Carbon\Carbon::parse(request('date_to') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                    </small>
                                </div>
                                <div id="chart2" style="min-height: 350px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Damaged Chart --}}
                <div class="row">
                    <!-- Damaged Pie Chart -->
                    <div class="col-md-4 mb-2">
                        <div class="card mb-1">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-3">Total Damages: <span id="total-damage">0</span></h6>
                                    <small class="text-success">
                                        <span id="date-from">
                                            {{ \Carbon\Carbon::parse(request('date_from') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                        to <span id="date-to">
                                            {{ \Carbon\Carbon::parse(request('date_to') ?? date('Y-m-d'))->format('d F Y') }}
                                        </span>
                                    </small>
                                </div>
                                <div id="chart3" style="min-height: 350px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>
@endsection

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const drawPieChart = (id, title, labels, data) => {
        const options = {
            chart: { type: 'pie', height: 380 },
            labels: labels,
            series: data,
            title: {
                text: title,
                align: 'center',
                style: {
                    color: '#000',       // Black title
                    fontSize: '18px'
                }
            },
            dataLabels: {
                enabled: true,
                style: {
                    colors: ['#000']     // Black label text
                },
                formatter: (val, opts) => {
                const value = Math.round(opts.w.config.series[opts.seriesIndex]);
                return `${opts.w.config.labels[opts.seriesIndex]}: ${value.toLocaleString()}`;
            }
            },
            legend: { position: 'bottom' }
        };
        new ApexCharts(document.querySelector("#" + id), options).render();
    };

    function drawMiniPie(id, labels, series) {
        const options = {
            chart: {
                type: 'pie',
                height: 200
            },
            labels: labels,
            series: series,
            dataLabels: {
                enabled: true,
                formatter: (val, opts) =>
                    `${opts.w.config.labels[opts.seriesIndex]}: ${Math.round(val)}%`
            },
            legend: {
                show: false
            }
        };
        new ApexCharts(document.querySelector(`#${id}`), options).render();
    }

    const drawBarChart = (id, title, labels, data, color) => {
        const options = {
            chart: { type: 'bar', height: 300 },
            series: [{ name: title, data: data }],
            xaxis: { categories: labels },
            colors: [color],
            dataLabels: { enabled: true },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true
                }
            }
        };
        new ApexCharts(document.querySelector("#" + id), options).render();
    };

    const fetchTotalDeaths = (from, to) => {
        const params = new URLSearchParams({ date_from: from, date_to: to });
        fetch(`/dashboard/deaths-chart?${params.toString()}`)
            .then(res => res.json())
            .then(res => {
                const total = res.data.reduce((sum, val) => sum + val, 0);
                document.getElementById("total-death").textContent = total;
                document.querySelector("#death-chart").innerHTML = '';
                drawPieChart('death-chart', '', res.labels, res.data);
            });
    };
    const fetchDeathCauseSummaryCharts = (from, to) => {
        const params = new URLSearchParams({ date_from: from, date_to: to });
        fetch(`/dashboard/deaths-cause?${params.toString()}`)
            .then(res => res.json())
            .then(res => {
                const container = document.getElementById('province-charts-container');
                container.innerHTML = ''; // Clear existing content

                let cumulative = {};
                let cumulativeTotal = 0;

                Object.entries(res).forEach(([province, causeData]) => {
                    const domId = province.toLowerCase().replace(/[^a-z]/g, ''); // e.g., "AJ&K" => "ajk"

                    const labels = Object.keys(causeData);
                    const series = Object.values(causeData);
                    const total = series.reduce((a, b) => a + b, 0);

                    // Update cumulative summary
                    labels.forEach((label, i) => {
                        cumulative[label] = (cumulative[label] || 0) + series[i];
                        cumulativeTotal += series[i];
                    });

                    // Build dynamic chart div
                    const col = document.createElement('div');
                    col.className = 'col-md-3 pt-45';

                    col.innerHTML = `
                        <div id="chart-${domId}"></div>
                        <div id="total-${domId}" class="graph_count"></div>
                        <div class="graph_heading"></div>
                        <h6 class="mb-3 text-center">${province}: <span id="total-death">${total}</span></h6>
                    `;

                    container.appendChild(col);

                    // Draw chart if data exists
                    if (labels.length > 0) {
                        drawMiniPie(`chart-${domId}`, labels, series);
                    } else {
                        document.getElementById(`chart-${domId}`).innerHTML = '<small class="text-muted">No Data</small>';
                    }
                });
            })
            .catch(err => console.error("Death cause chart error:", err));
    };


    const fetchInjuries = (from, to) => {
        const params = new URLSearchParams({ date_from: from, date_to: to });
        fetch(`/dashboard/injuries-chart?${params.toString()}`)
            .then(res => res.json())
            .then(res => {
                const total = res.data.reduce((sum, val) => sum + val, 0);
                document.getElementById("total-injury").textContent = total;
                document.querySelector("#chart2").innerHTML = '';
                drawPieChart('chart2', 'Injuries by Province', res.labels, res.data, '#f1c40f');
            });
    };

    const fetchDamages = (from, to) => {
        const params = new URLSearchParams({ date_from: from, date_to: to });
        fetch(`/dashboard/damages-chart?${params.toString()}`)
            .then(res => res.json())
            .then(res => {
                const total = res.data.reduce((sum, val) => sum + val, 0);
                document.getElementById("total-damage").textContent = total;
                document.querySelector("#chart3").innerHTML = '';
                drawBarChart('chart3', 'House & Livestock Damages', res.labels, res.data, '#2ecc71');
            });
    };

    const form = document.querySelector('#dateFilterForm');
    const dateFromInput = document.querySelector('#date_from');
    const dateToInput = document.querySelector('#date_to');

    const loadCharts = (from, to) => {
        fetchTotalDeaths(from, to);
        fetchDeathCauseSummaryCharts(from, to);
        fetchInjuries(from, to);
        fetchDamages(from, to);
    };

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const from = dateFromInput.value;
        const to = dateToInput.value;

        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('date-from').textContent = new Date(from).toLocaleDateString('en-US', options);
        document.getElementById('date-to').textContent = new Date(to).toLocaleDateString('en-US', options);

        loadCharts(from, to);
    });

    document.getElementById('resetFilterBtn').addEventListener('click', function () {
        const today = new Date().toISOString().split('T')[0];
        dateFromInput.value = today;
        dateToInput.value = today;

        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        const formattedDate = new Date(today).toLocaleDateString('en-US', options);
        document.getElementById('date-from').textContent = formattedDate;
        document.getElementById('date-to').textContent = formattedDate;

        loadCharts(today, today);
    });

    // Initial load
    loadCharts(dateFromInput.value, dateToInput.value);
});
</script>

