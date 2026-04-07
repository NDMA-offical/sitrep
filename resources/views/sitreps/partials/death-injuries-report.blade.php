{{-- Date Filter Form --}}
    @php
        $groupedDeaths = [];
        $groupedInjuries = [];
        
        foreach ($sitrep as $sitrepData) {
            $provinceName = $sitrepData->province->name;
            $deaths = json_decode($sitrepData->deaths, true);
            $injuries = json_decode($sitrepData->injuries, true);
            
            if (is_array($deaths)) {
                foreach ($deaths as $entry) {
                    $districtId = $entry['district_id'] ?? null;

                    if (!$districtId) continue;

                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    $groupedDeaths[$provinceName][] = [
                        'district' => $districtName,
                        'male' => (int) ($entry['male'] ?? 0),
                        'female' => (int) ($entry['female'] ?? 0),
                        'children' => (int) ($entry['children'] ?? 0),
                        'cause' => !empty($entry['cause_of_death']) ? $entry['cause_of_death'] : '-',
                        'remarks' => !empty($entry['remarks']) ? $entry['remarks'] : '-',
                    ];
                }
            }
            if (is_array($injuries)) {
                foreach ($injuries as $entry) {
                    $districtId = $entry['district_id'] ?? null;

                    if (!$districtId) continue;

                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    $groupedInjuries[$provinceName][] = [
                        'district' => $districtName,
                        'male' => (int) ($entry['male'] ?? 0),
                        'female' => (int) ($entry['female'] ?? 0),
                        'children' => (int) ($entry['children'] ?? 0),
                        'cause' => !empty($entry['cause_of_injury']) ? $entry['cause_of_injury'] : '-',
                        'remarks' => !empty($entry['remarks']) ? $entry['remarks'] : '-',
                    ];
                }
            }
        }

        //Data for Death Donut Chart
        // Convert cause list to associative map [id => title]
        $causeMap = collect($causesList)->pluck('title', 'id')->toArray();
        $causeCounts = [];

        foreach ($groupedDeaths as $province => $entries) {
            foreach ($entries as $entry) {
                $causeId = $entry['cause'] ?? '-';

                // Match with causeMap, otherwise fallback
                $label = isset($causeMap[$causeId]) ? $causeMap[$causeId] : 'Unknown';

                if (!isset($causeCounts[$label])) {
                    $causeCounts[$label] = 0;
                }

                $causeCounts[$label] += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
            }
        }

        $causeLabels = array_keys($causeCounts);
        $causeValues = array_values($causeCounts);
        

        //Data for Injury Donut Chart
        // Convert cause list to associative map [id => title]
        $causeMap = collect($causesList)->pluck('title', 'id')->toArray();

        $causeInjuryCounts = [];

        foreach ($groupedInjuries as $province => $entries) {
            foreach ($entries as $entry) {
                $causeId = $entry['cause'] ?? '-';

                // Match with causeMap, otherwise fallback
                $label = isset($causeMap[$causeId]) ? $causeMap[$causeId] : 'Unknown';

                if (!isset($causeInjuryCounts[$label])) {
                    $causeInjuryCounts[$label] = 0;
                }

                $causeInjuryCounts[$label]++;
            }
        }

        $causeInjuryValues = array_values($causeInjuryCounts);


        //Data for Bar Chart of death
        // Get all provinces from DB (or however you have them)
$allProvinces = \App\Models\Province::all()->pluck('name');

// Initialize
$provinceStats = [];

foreach ($allProvinces as $provinceName) {
    $totalDeaths = 0;
    $totalInjuries = 0;

    // Deaths
    if (isset($groupedDeaths[$provinceName])) {
        foreach ($groupedDeaths[$provinceName] as $entry) {
            $totalDeaths += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
        }
    }

    // Injuries
    if (isset($groupedInjuries[$provinceName])) {
        foreach ($groupedInjuries[$provinceName] as $entry) {
            $totalInjuries += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
        }
    }

    $provinceStats[$provinceName] = [
        'deaths' => $totalDeaths,
        'injuries' => $totalInjuries,
    ];
}

// Prepare for chart
$provinces = $allProvinces->values()->all(); // array of names
$deathsData = array_column($provinceStats, 'deaths');
$injuriesData = array_column($provinceStats, 'injuries');

        // dd($deathsData);
    @endphp
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<style>
    .map {
    height: 80vh;
    width: 100%;
    background: #026902e0;
    }

    .leaflet-tooltip.district-label {
    background-color: rgba(255, 250, 250, 0.95); /* Softer white */
    border: 1px solid #b22222; /* Dark red border */
    border-radius: 6px;
    font-weight: 900;
    font-size: 14px;
    color: #8b0000; /* Richer red */
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
    text-align: center;
    text-shadow: 0.5px 0.5px 0 #fff;
    line-height: 1.2;
    max-width: 100px;
    padding: 2px;
    }
    .custom-popup {
    font-size: 14px;
    font-family: 'Segoe UI', Candara, sans-serif;
    padding: 12px;
    background: #ffffff;
    border-radius: 10px;
    line-height: 1.5;
    box-shadow: 0 0 10px rgba(0,0,0,0.15);
    border: 1px solid #ddd;
    color: #333;
    }
    .custom-popup strong {
    display: block;
    font-size: 16px;
    color: #c1003a;
    margin-bottom: 6px;
    }
    .custom-popup b {
    color: #800000;
    }
    /* Legend styling */
    .info.legend {
    background: #fff;
    padding: 12px 14px;
    font-size: 13px;
    color: #333;
    border-radius: 8px;
    box-shadow: 0 0 12px rgba(0,0,0,0.2);
    line-height: 1.6;
    }

    .info.legend h4 {
    font-size: 15px;
    margin: 0 0 10px;
    color: #7e003a;
    }

    .info.legend i {
    display: inline-block;
    width: 20px;
    height: 12px;
    margin-right: 10px;
    border-radius: 3px;
    }
    .leaflet-popup-content{
    margin: 0px !important;
    }
</style>
<div class="mx-5"> 
    <!-- Graph  -->
    <div class="row print-flex">
        <div class="col-md-8 col-sm-12 print-70">
            @if(array_sum($deathsData) > 0 || array_sum($injuriesData) > 0)
                <div id="provinceBarChart"></div>
            @endif
        </div>
        <div class="col-md-8 col-sm-12  print-30">
            @if(array_sum($causeValues) > 0)
                <div id="causeOfDeathDonutChart"></div>
            @endif
        </div>
    </div>
    <!-- Death Table  -->
    <h5 class="sub-heading-custom">Deceased </h5>
    @if(count($groupedDeaths) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th rowspan="2">Province</th>
                    <th rowspan="2">District</th>
                    <th colspan="4">Deceased</th>
                    <th rowspan="2">Cause of Death</th>
                    <th rowspan="2">Remarks</th>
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
                    $grandMale = $grandFemale = $grandChildren = 0; 
                    $causeOptions = [];
                    foreach ($causesList as $cause) {
                        $causeOptions[$cause['id']] = $cause['title'];
                    }
                @endphp
                @forelse($groupedDeaths as $province => $districts)
                    @php
                        $rowspan = count($districts); $first = true; 
                        $showProvince = true;
                        $totalMale = $totalFemale = $totalChildren = 0;
                    @endphp
                    @foreach($districts as $data)
                        <tr>
                            @if($first)
                                <td rowspan="{{ $rowspan }}"><strong>{{ $province }}</strong></td>
                                @php $first = false; @endphp
                            @endif
                            <td>{{ $data['district'] }}</td>
                            <td class="text-center">{{ $data['male'] }}</td>
                            <td class="text-center">{{ $data['female'] }}</td>
                            <td class="text-center">{{ $data['children'] }}</td>
                            <td class="text-center">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
                            <td>{{ $causeOptions[$data['cause']] ?? '-' }}</td>
                            <td>{{ $data['remarks'] }}</td>
                        </tr>
                        @php
                            $showProvince = false;
                            $totalMale += $data['male'];
                            $totalFemale += $data['female'];
                            $totalChildren += $data['children'];

                            $grandMale += $data['male'];
                            $grandFemale += $data['female'];
                            $grandChildren += $data['children'];
                        @endphp
                    @endforeach
                    {{-- Province Total Row --}}
                    <tr class="total">
                        <td></td>
                        <td><strong>Total</strong></td>
                        <td class="count"><strong>{{ $totalMale }}</strong></td>
                        <td class="count"><strong>{{ $totalFemale }}</strong></td>
                        <td class="count"><strong>{{ $totalChildren }}</strong></td>
                        <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                        <td></td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">N/A</td>
                    </tr>
                @endforelse
                {{-- Grand Total Row --}}
                <tr class="grand-total">
                    <td colspan='2'><strong>Grand Total</strong></td>
                    <td class="count"><strong>{{ $grandMale }}</strong></td>
                    <td class="count"><strong>{{ $grandFemale }}</strong></td>
                    <td class="count"><strong>{{ $grandChildren }}</strong></td>
                    <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <!-- <div id="map-death" class="map"></div> -->
    @endif
    @if((isset($sitrep[0]->death_remarks) && $sitrep[0]->death_remarks) || count($groupedDeaths) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->death_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
    <!-- injury Table  -->
    <h5 class="mt-4 sub-heading-custom">Injured</h5>
    @if(count($groupedInjuries) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th rowspan="2">Province</th>
                    <th rowspan="2">District</th>
                    <th colspan="4">Injured</th>
                    <th rowspan="2">Remarks</th>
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
                    $grandMale = $grandFemale = $grandChildren = 0;
                @endphp
                @forelse($groupedInjuries as $province => $districts)
                    @php 
                        $rowspan = count($districts); $first = true; 
                        $totalMale = $totalFemale = $totalChildren = 0;
                    @endphp
                    @foreach($districts as $data)
                    <tr>
                        @if($first)
                            <td rowspan="{{ $rowspan }}"><strong>{{ $province }}</strong></td>
                            @php $first = false; @endphp
                        @endif
                        <td>{{ $data['district'] }}</td>
                        <td class="text-center">{{ $data['male'] }}</td>
                        <td class="text-center">{{ $data['female'] }}</td>
                        <td class="text-center">{{ $data['children'] }}</td>
                        <td class="text-center">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
                        <td>{{ $data['remarks'] }}</td>
                    </tr>
                    @php
                        $showProvince = false;
                        $totalMale += $data['male'];
                        $totalFemale += $data['female'];
                        $totalChildren += $data['children'];

                        $grandMale += $data['male'];
                        $grandFemale += $data['female'];
                        $grandChildren += $data['children'];
                    @endphp
                    @endforeach
                    {{-- Province Total Row --}}
                    <tr class="total">
                        <td></td>
                        <td><strong>Total</strong></td>
                        <td class="count"><strong>{{ $totalMale }}</strong></td>
                        <td class="count"><strong>{{ $totalFemale }}</strong></td>
                        <td class="count"><strong>{{ $totalChildren }}</strong></td>
                        <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">N/A</td>
                    </tr>
                @endforelse
                {{-- Grand Total Row --}}
                <tr class="grand-total">
                    <td colspan='2'><strong>Grand Total</strong></td>
                    <td class="count"><strong>{{ $grandMale }}</strong></td>
                    <td class="count"><strong>{{ $grandFemale }}</strong></td>
                    <td class="count"><strong>{{ $grandChildren }}</strong></td>
                    <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <!-- <div id="map-injuri" class="map"></div> -->
    @endif
    @if((isset($sitrep[0]->injuri_remarks) && $sitrep[0]->injuri_remarks) || count($groupedInjuries) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->injuri_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<!-- Leaflet JS -->
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

  <!-- Your Data -->
  <script src="{{ asset('mazer') }}/static/js/map/district_polygon.js"></script>
<!-- Script for Map -->
<script>
    let dynamicMap;
    let deathsData = {}; // Store API data globally

    function getDeathInfo(districtName, type) {
        for (const province in deathsData) {
            const match = deathsData[province].find(entry =>
                entry.district.toLowerCase().trim() === districtName.toLowerCase().trim()
            );
            if (match) {
                switch (type) {
                    case 'death':
                    case 'injuri':
                        return {
                            district: match.district,
                            male: match.male || 0,
                            female: match.female || 0,
                            children: match.children || 0,
                            total: match.total || 0,
                            remarks: match.remarks || ''
                        };
                    case 'house':
                        return {
                            district: match.district,
                            full: match.full || 0,
                            partial: match.partial || 0,
                            total: match.total || 0,
                            remarks: match.remarks || ''
                        };
                    case 'operation':
                        return {
                            district: match.district,
                            no_of_operation: match.no_of_operation || 0,
                            no_of_people_rescue: match.no_of_people_rescue || 0,
                            total: match.total || 0,
                            remarks: match.remarks || ''
                        };
                    case 'relief':
                        return {
                            district: match.district,
                            total: match.total || 0,
                            activities: match.activities || {},
                            remarks: match.remarks || ''
                        };
                    case 'rcamp':
                        return {
                            district: match.district,
                            no_of_relief_camp: match.no_of_relief_camp || 0,
                            total: match.total || 0,
                            remarks: match.remarks || ''
                        };
                    case 'mcamp':
                        return {
                            district: match.district,
                            no_of_medical_camp: match.no_of_medical_camp || 0,
                            total: match.total || 0,
                            remarks: match.remarks || ''
                        };
                    default:
                        return match;
                }
            }
        }
        return null;
    }

    function getColor(deathCount) {
        return deathCount > 50 ? '#641e16' :
               deathCount > 30 ? '#7e003a' :
               deathCount > 15 ? '#c1003a' :
               deathCount > 5  ? '#e03c31' :
               deathCount > 0  ? '#ffb3ab' :
                                 '#e5e8e8';
    }

    function initOrUpdateMap(data) {
        deathsData = data.data;

        if (dynamicMap) {
            dynamicMap.remove();
        }
        dynamicMap = L.map(`map-${data.type}`).setView([30.3753, 69.3451], 5);
        console.log(data.type, dynamicMap)

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(dynamicMap);

        L.geoJSON(district, {
            style: function (feature) {
                const districtName = feature.properties.DISTRICT;
                const info = getDeathInfo(districtName, data.type);
                const count = info ? info.total : 0;

                return {
                    color: 'black',
                    weight: 1,
                    fillColor: getColor(count),
                    fillOpacity: 0.8
                };
            },
            onEachFeature: function (feature, layer) {
                const name = feature.properties.DISTRICT;
                const info = getDeathInfo(name, data.type);
                const total = info ? info.total : 0;
                let popupContent = ``;

                if (info && total > 0) {
                    switch (data.type) {
                        case 'death':
                        case 'injuri':
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>Total:</b> ${info.total}<br>
                                    <b>Male:</b> ${info.male}<br>
                                    <b>Female:</b> ${info.female}<br>
                                    <b>Children:</b> ${info.children}<br>
                                </div>
                            `;
                            break;
                        case 'house':
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>Total:</b> ${info.total}<br>
                                    <b>Full:</b> ${info.full}<br>
                                    <b>Partial:</b> ${info.partial}<br>
                                </div>
                            `;
                            break;
                        case 'operation':
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>No. of Operations:</b> ${info.no_of_operation}<br>
                                    <b>No. of People Rescued:</b> ${info.no_of_people_rescue}<br>
                                </div>
                            `;
                            break;
                        case 'relief':
                            let activitiesHtml = '';
                            for (const [activityName, count] of Object.entries(info.activities)) {
                                activitiesHtml += `<b>${activityName}:</b> ${count}<br>`;
                            }
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>Total Items:</b> ${info.total}<br>
                                    ${activitiesHtml}
                                </div>
                            `;
                            break;
                        case 'rcamp':
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>Total:</b> ${info.total}<br>
                                    <b>Relief Camps:</b> ${info.no_of_relief_camp}<br>
                                </div>
                            `;
                            break;
                        case 'mcamp':
                            popupContent = `
                                <div class="custom-popup">
                                    <strong>${name}</strong><br>
                                    <b>Total:</b> ${info.total}<br>
                                    <b>Medical Camps:</b> ${info.no_of_medical_camp}<br>
                                </div>
                            `;
                            break;
                    }

                    layer.bindPopup(popupContent);

                    const tooltip = L.tooltip({
                        permanent: true,
                        direction: 'center',
                        className: 'district-label',
                        offset: [0, 0]
                    }).setContent(`${total}`);
                    layer.bindTooltip(tooltip);
                }

                layer.on('mouseover', function () {
                    this.setStyle({ weight: 2, color: '#000', fillOpacity: 0.9 });
                    this.bringToFront();
                });

                layer.on('mouseout', function () {
                    this.setStyle({ weight: 1, color: 'black', fillOpacity: 0.8 });
                });
            }
        }).addTo(dynamicMap);

        // Legend
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'info legend');
            const grades = [0, 1, 6, 16, 31, 51];
            const labels = [];

            div.innerHTML += '<h4>Count Details</h4>';
            for (let i = 0; i < grades.length; i++) {
                const from = grades[i];
                const to = grades[i + 1] ? grades[i + 1] - 1 : '+';
                const color = getColor(from);
                labels.push(
                    `<i style="background:${color}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}`
                );
            }

            div.innerHTML += labels.join('<br>');
            return div;
        };
        legend.addTo(dynamicMap);

        setTimeout(() => {
            dynamicMap.invalidateSize();
        }, 500);
    }

    function formatDate(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-GB', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }
</script>



<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deathsData = {!! json_encode($deathsData) !!}
        const injuriesData = {!! json_encode($injuriesData) !!}
        const causeValues = {!! json_encode($causeValues) !!}
        const hasDeathData = Array.isArray(deathsData) && deathsData.some(value => value !== 0);
        const hasInjuriData = Array.isArray(injuriesData) && injuriesData.some(value => value !== 0);
        const hasCauseData = Array.isArray(causeValues) && causeValues.some(value => value !== 0);
        const date = @json($sitrep[0]->date->format('Y-m-d'));
        console.log(date);
        
        if(hasDeathData || hasInjuriData){
            // Deaths & Injuries
            const barOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Deceased',
                        data: {!! json_encode($deathsData) !!}
                    },
                    {
                        name: 'Injured',
                        data: {!! json_encode($injuriesData) !!}
                    }
                ],
                colors: ['#ff7976','#5dd9b4'], // Blue and Orange
                xaxis: {
                    categories: {!! json_encode($provinces) !!},
                    labels: { style: { fontSize: '14px' } }
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '55%',
                        endingShape: 'flat'
                    }
                },
                dataLabels: {
                    enabled: true,
                    style: { fontSize: '12px', colors: ['#000'] }
                },
                legend: {
                    position: 'bottom',
                    fontSize: '14px'
                },
                title: {
                    text: 'Deceased & Injured',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const provinceChart = new ApexCharts(document.querySelector("#provinceBarChart"), barOptions);
            provinceChart.render();

        }
        if(hasCauseData){
            // cause of Death 
            const donutOptions = {
                chart: {
                    type: 'donut',
                    height: 380,
                    toolbar: { show: false }
                },
                series: {!! json_encode($causeValues) !!},
                labels: {!! json_encode($causeLabels) !!},
                colors: [
                    '#4BC0C0', // teal
                    '#FF6384', // pink-red
                    '#FFCE56', // yellow
                    '#9966FF', // violet
                    '#36A2EB', // blue
                    '#dc3545'  // red
                ],
                legend: {
                    position: 'bottom',
                    fontSize: '14px'
                },
                dataLabels: {
                    enabled: true,
                    style: { colors: ['#000']},
                    formatter: function (val, opts) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val ;
                        }
                    }
                },
                title: {
                    text: 'Cause of Death',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const causeChart = new ApexCharts(document.querySelector("#causeOfDeathDonutChart"), donutOptions);
            causeChart.render();
        }

        fetch(`/sitrep/report-json?date_from=${date}&date_to=${date}&type=death`)
            .then(response => response.json())
            .then(data => {
                initOrUpdateMap(data);
            });

        // fetch(`/sitrep/report-json?date_from=${date}&date_to=${date}&type=injuri`)
        //     .then(response => response.json())
        //     .then(data => {
        //         initOrUpdateMap(data);
        //     });
    })
</script>