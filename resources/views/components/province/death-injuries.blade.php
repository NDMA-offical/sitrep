<style>
    .donut_div {
        height: 420px;
    }
    .apexcharts-tooltip-title,
    .apexcharts-tooltip-text,
    .apexcharts-tooltip-y-label,
    .apexcharts-tooltip-y-value {
        color: #000 !important;
    }
</style>
<!-- Deceased & Injuries Section  -->
<div class="page-content ">
    <section class="row">
        <div class="col-md-10 offset-md-1">
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Single Data -->
                    <div class="col-md-6 d-none">
                        
                        <div class="card p-3 bg-white ">
                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/1a.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Human Losses</h3>
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon\Carbon::parse($sitrep->min('date'))->format('j F Y')}} to {{Carbon\Carbon::parse($sitrep->max('date'))->format('j F Y')}}
                                        @else
                                            {{Carbon\Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details">
                                        <span>Deceased: <strong id="last-death"></strong></span>
                                        <span>Injured: <strong id="last-injuri"></strong></span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div id="districtLatestChart" class="mb-2"></div>
                                            </div>
                                            <!-- <div class="col-md-4 donut_div">
                                                <div id="causeOfDeathDonutChart" class="mb-2"></div>
                                            </div> -->
                                        </div>
                                        <hr>
                                    </div>
                                    <h4> <img class="icon_mf" src="{{ asset('/mazer/static/images/icons/mf.png') }}" alt=""> Gender-wise Details</h4>
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">District</th>
                                                            <th colspan="4">Deceased</th>
                                                        </tr>
                                                        <tr>
                                                            <th>Male</th>
                                                            <th>Female</th>
                                                            <th>Children</th>
                                                            <th>Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandMale = 0;
                                                            $grandFemale = 0;
                                                            $grandChildren = 0;
                                                            $grandLastDeathsTotal = 0;
                                                        @endphp
                                                        @forelse($deathsData['latest'] as $deaths)
                                                            @php 
                                                                $grandMale += $deaths['male'];
                                                                $grandFemale += $deaths['female'];
                                                                $grandChildren += $deaths['children'];
                                                                $grandLastDeathsTotal = $grandMale + $grandFemale + $grandChildren;
                                                            @endphp
                                                            <tr class="total province">
                                                                <td class="count">
                                                                    <strong>
                                                                        {{$deaths['district_name']}}
                                                                    </strong>
                                                                </td>

                                                                <td>{{ number_format($deaths['male']) }}</td>
                                                                <td>{{ number_format($deaths['female']) }}</td>
                                                                <td>{{ number_format($deaths['children']) }}</td>
                                                                <td class="count"><strong>{{ number_format($deaths['male'] + $deaths['female'] + $deaths['children']) }}</strong></td>
                                                            </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">N/A</td>
                                                        </tr>
                                                        @endforelse
                                                        {{-- Grand Total Row --}}
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandMale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandFemale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandChildren) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandLastDeathsTotal) }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-content death-map-card">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Map of Deceased</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border open-modal-image" src="{{ asset('mazer') }}/static/images/map-pak.png"  alt="Card image cap" 
                                                            data-type="death" 
                                                            map-type="death"
                                                            data-province="{{ request()->route('id') }}"
                                                            date-from="{{ Carbon\Carbon::parse($sitrep->min('date'))->format('j F Y') }}"
                                                            date-to="{{ Carbon\Carbon::parse($sitrep->max('date'))->format('j F Y') }}"
                                                            style="cursor: pointer;"
                                                            >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-8">
                                            
                                                 <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">District</th>
                                                            <th colspan="4">Injured</th>
                                                        </tr>
                                                        <tr>
                                                            <th>Male</th>
                                                            <th>Female</th>
                                                            <th>Children</th>
                                                            <th>Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandInjuriMale = 0;
                                                            $grandInjuriFemale = 0;
                                                            $grandInjuriChildren = 0;
                                                            $grandLastInjuriTotal = 0;
                                                        @endphp
                                                        @forelse($injuriesData['latest'] as $injuri)
                                                            @php 
                                                                $grandInjuriMale += $injuri['male'];
                                                                $grandInjuriFemale += $injuri['female'];
                                                                $grandInjuriChildren += $injuri['children'];
                                                                $grandLastInjuriTotal = $grandInjuriMale + $grandInjuriFemale + $grandInjuriChildren;
                                                            @endphp
                                                            <tr class="total province">
                                                                <td class="count">
                                                                    <strong>
                                                                        {{$injuri['district_name']}}
                                                                    </strong>
                                                                </td>

                                                                <td>{{ number_format($injuri['male']) }}</td>
                                                                <td>{{ number_format($injuri['female']) }}</td>
                                                                <td>{{ number_format($injuri['children']) }}</td>
                                                                <td class="count"><strong>{{ number_format($injuri['male'] + $injuri['female'] + $injuri['children']) }}</strong></td>
                                                            </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">N/A</td>
                                                        </tr>
                                                        @endforelse
                                                        {{-- Grand Total Row --}}
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriMale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriFemale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriChildren) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandLastInjuriTotal) }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-content injuried-card-content">
                                                        <div class="card-body map-card-injuried">
                                                            <h4 class="card-title">Map of Injured</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border open-modal-image" src="{{ asset('mazer') }}/static/images/map-pak.png" alt="Card image cap" 
                                                            data-type="injuri"
                                                            data-province="{{ request()->route('id') }}" 
                                                            map-type="Injuri"
                                                            date-from="{{ Carbon\Carbon::parse($sitrep->min('date'))->format('j F Y') }}"
                                                            date-to="{{ Carbon\Carbon::parse($sitrep->max('date'))->format('j F Y') }}"
                                                            style="cursor: pointer;"
                                                            >
                                                    </div>
                                                </div>
                                            </div>
                                           
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <!-- </div> -->
                     
                    <!-- Cumulative Data -->
                    <div class="col-md-12 m-3">   
                        <div class="card card-custom p-3 bg-white">

                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/2b.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Human Losses - Cumulative</h3>
                                    <div class="loss-date">{{Carbon\Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon\Carbon::parse($allSitrep->max('date'))->format('j F Y')}} </div>
                                    <div class="loss-details2">
                                        <span>Deceased: <strong id="cum-death"></strong></span>
                                        <span>Injured: <strong id="cum-injuri"></strong></span>
                                    </div>
                                </div>      
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <!-- <div class="row">
                                            <div class="col-md-12"> -->
                                                <div id="districtCumulativeChart" class="mb-2"></div>
                                            <!-- </div> -->
                                            <!-- <div class="col-md-4 donut_div">
                                                <div id="causeOfDeathCumDonutChart" class="mb-2"></div>
                                            </div> -->
                                        <!-- </div> -->
                                        <hr>
                                    </div>
                                    <h4> <img class="icon_mf" src="{{ asset('/mazer/static/images/icons/mf.png') }}" alt=""> Gender-wise Details </h4>
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">District</th>
                                                            <th colspan="4">Deaths</th>
                                                        </tr>
                                                        <tr>
                                                            <th>Male</th>
                                                            <th>Female</th>
                                                            <th>Children</th>
                                                            <th>Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandCDeathMale = 0;
                                                            $grandCDeathFemale = 0;
                                                            $grandCDeathChildren = 0;
                                                            $grandLastCDeathsTotal = 0;
                                                        @endphp
                                                        @forelse($deathsData['cumulative'] as $cDeath)
                                                            @php 
                                                                $grandCDeathMale += $cDeath['male'];
                                                                $grandCDeathFemale += $cDeath['female'];
                                                                $grandCDeathChildren += $cDeath['children'];
                                                                $grandLastCDeathsTotal = $grandCDeathMale + $grandCDeathFemale + $grandCDeathChildren;
                                                            @endphp
                                                            <tr class="total province">
                                                                <td class="count">
                                                                    <strong>
                                                                        {{$cDeath['district_name']}}
                                                                    </strong>
                                                                </td>

                                                                <td>{{ number_format($cDeath['male']) }}</td>
                                                                <td>{{ number_format($cDeath['female']) }}</td>
                                                                <td>{{ number_format($cDeath['children']) }}</td>
                                                                <td class="count"><strong>{{ number_format($cDeath['male'] + $cDeath['female'] + $cDeath['children']) }}</strong></td>
                                                            </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">N/A</td>
                                                        </tr>
                                                        @endforelse
                                                        {{-- Grand Total Row --}}
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandCDeathMale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandCDeathFemale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandCDeathChildren) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandLastCDeathsTotal) }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-content death-map-card">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Map of Deceased</h4>
                                                        </div>
                                                        <img 
                                                            class="img-fluid w-100 border open-modal-image" 
                                                            src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                            alt="Deceased Map"
                                                            data-type="death" 
                                                            data-province="{{ request()->route('id') }}"
                                                            map-type="Cdeath"
                                                            date-from="{{ Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                            date-to="{{ Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                            style="cursor: pointer;"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-8">
                                               <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">District</th>
                                                            <th colspan="4">Injured</th>
                                                        </tr>
                                                        <tr>
                                                            <th>Male</th>
                                                            <th>Female</th>
                                                            <th>Children</th>
                                                            <th>Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandInjuriMale = 0;
                                                            $grandInjuriFemale = 0;
                                                            $grandInjuriChildren = 0;
                                                            $grandLastCInjuriTotal = 0;
                                                        @endphp
                                                        @forelse($injuriesData['cumulative'] as $injuri)
                                                            @php 
                                                                $grandInjuriMale += $injuri['male'];
                                                                $grandInjuriFemale += $injuri['female'];
                                                                $grandInjuriChildren += $injuri['children'];
                                                                $grandLastCInjuriTotal = $grandInjuriMale + $grandInjuriFemale + $grandInjuriChildren;
                                                            @endphp
                                                            <tr class="total province">
                                                                <td class="count">
                                                                    <strong>
                                                                        {{$injuri['district_name']}}
                                                                    </strong>
                                                                </td>

                                                                <td>{{ number_format($injuri['male']) }}</td>
                                                                <td>{{ number_format($injuri['female']) }}</td>
                                                                <td>{{ number_format($injuri['children']) }}</td>
                                                                <td class="count"><strong>{{ number_format($injuri['male'] + $injuri['female'] + $injuri['children']) }}</strong></td>
                                                            </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">N/A</td>
                                                        </tr>
                                                        @endforelse
                                                        {{-- Grand Total Row --}}
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriMale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriFemale) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandInjuriChildren) }}</strong></td>
                                                            <td class="count"><strong>{{ number_format($grandLastCInjuriTotal) }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-content injuried-card-content">
                                                        <div class="card-body map-card-injuried">
                                                            <h4 class="card-title">Map of Injured</h4>
                                                        </div>
                                                        <img 
                                                            class="img-fluid w-100 border open-modal-image" 
                                                            src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                            alt="Injuries Map"
                                                            data-type="injuri"
                                                            data-province="{{ request()->route('id') }}"
                                                            map-type="CInjuri" 
                                                            date-from="{{ Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                            date-to="{{ Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                            style="cursor: pointer;"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="http://127.0.0.1:8000/mazer/extensions/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="http://127.0.0.1:8000/mazer/compiled/js/app.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        $('#last-death').text(Number(@json($grandLastDeathsTotal)).toLocaleString());
        $('#last-injuri').text(Number(@json($grandLastInjuriTotal)).toLocaleString());
        $('#cum-death').text(Number(@json($grandLastCDeathsTotal)).toLocaleString());
        $('#cum-injuri').text(Number(@json($grandLastCInjuriTotal)).toLocaleString());

        const deathChartData = @json($deathChartData);

        // Extract district names, deaths, injuries for latest
        const latestDistricts = deathChartData.latest.map(d => d.district_name);
        const latestDeaths = deathChartData.latest.map(d => d.deaths);
        const latestInjuries = deathChartData.latest.map(d => d.injuries);

        // Extract district names, deaths, injuries for cumulative
        const cumulativeDistricts = deathChartData.cumulative.map(d => d.district_name);
        const cumulativeDeaths = deathChartData.cumulative.map(d => d.deaths);
        const cumulativeInjuries = deathChartData.cumulative.map(d => d.injuries);
        
        // 🔹 Latest District-wise Chart
        const latestOptions = {
            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: [
                { name: 'Deceased', data: latestDeaths },
                { name: 'Injured', data: latestInjuries }
            ],
            colors: ['#62359e', '#ff531fd1'],
            xaxis: {
                categories: latestDistricts,
                labels: {
                    rotate: -45,
                    style: {
                        fontSize: '12px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '70%',
                    dataLabels: { position: 'top' }
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -15,
                style: { fontSize: '12px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px',
                labels: { colors: '#000' }
            },
            title: {
                text: 'Latest District-wise Deaths & Injuries',
                align: 'center',
                style: { fontSize: '18px', fontWeight: 'bold', color: '#000' }
            }
        };
        
        new ApexCharts(document.querySelector("#districtLatestChart"), latestOptions).render();

        // 🔹 Cumulative District-wise Chart
        const cumulativeOptions = {
            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: [
                { name: 'Deceased', data: cumulativeDeaths },
                { name: 'Injured', data: cumulativeInjuries }
            ],
            colors: ['#62359e', '#ff531fd1'],
            xaxis: {
                categories: cumulativeDistricts,
                labels: {
                    rotate: -45,
                    style: {
                        fontSize: '12px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '70%',
                    dataLabels: { position: 'top' }
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -15,
                style: { fontSize: '12px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px',
                labels: { colors: '#000' }
            },
            title: {
                text: 'Cumulative District-wise Deaths & Injuries',
                align: 'center',
                style: { fontSize: '18px', fontWeight: 'bold', color: '#000' }
            }
        };
        new ApexCharts(document.querySelector("#districtCumulativeChart"), cumulativeOptions).render();

    })
</script>