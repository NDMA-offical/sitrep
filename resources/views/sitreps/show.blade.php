@php use Carbon\Carbon; @endphp

@extends('layouts.app')

@section('title', __('Detail of Sitreps'))
<style>
    .card-header{
        background-color: rgb(158 220 238) !important;
        color: #027899 !important;
        height: 40px;
        padding: 15px !important;
    }
    .total{
        background-color: #077b9c21;
        color: #000;
    }
    .grand-total{
        background-color:#ffb3098c;
        color: #000;
    }
    .bg-death{
        background-color: #dc3545 !important;
        color: #fff;
    }
    .bg-death-opacity-15{
        background-color: #fbcfd3 !important;
        color: #000 !important;
    }
    .bg-injury{
        background-color: #ffc107 !important;
        color: #fff;
    }
    .bg-injury-opacity-15{
        background-color: #ffeaab !important;
        color: #000 !important;
    }
    .bg-hdamaged{
        background-color: #6c757d !important;
        color: #fff;
    }
    .bg-hdamaged-opacity-15{
        background-color: #bfcbd6 !important;
        color: #000 !important;
    }
    .accordion-item{
        margin-bottom: 10px;
    }

    .accordion-body {
        max-height: 400px; /* Adjust as needed */
        overflow-y: auto;
        padding: 5px 5px !important;
    }

    .table thead th {
        position: sticky;
        top: 0;
        z-index: 1010;
        text-align: center;
    }
    .table tbody td.count{
        text-align: center;
    }

</style>
@section('content')
<div class="page-heading">
    <div class="page-title">
        <div class="row align-items-center mb-3">
            <div class="col-md-8">
                <!-- <h3></h3> -->
            </div>
            <x-breadcrumb>
                <li class="breadcrumb-item"><a href="/">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('sitreps.index') }}">{{ __('Sitreps') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Detail') }}</li>
            </x-breadcrumb>
        </div>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-md-12">
                @php
                    $groupedDeaths = [];
                    $groupedInjuries = [];
                    $groupedHouses = [];
                    $groupedRoads = [];
                    $groupedBridges = [];
                    $groupedFlood = [];
                    $groupedReliefCamps = [];
                    $groupedMedicalCamps = [];
                    $groupedRescueOperation = [];

                    foreach ($sitrep as $sitrepData) {
                        $provinceName = $sitrepData->province->name;
                        $deaths = json_decode($sitrepData->deaths, true);
                        $injuries = json_decode($sitrepData->injuries, true);
                        $houses = json_decode($sitrepData->houses_livestocks, true);
                        $roadsData = json_decode($sitrepData->roads, true);
                        $bridgesData = json_decode($sitrepData->bridges, true);
                        $floodData = json_decode($sitrepData->flood_reliefs, true);
                        $reliefCampData = json_decode($sitrepData->relief_camps, true);
                        $medicalCampData = json_decode($sitrepData->medical_camps, true);
                        $rescueCampData = json_decode($sitrepData->rescue_operation, true);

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
                        if (is_array($houses)) {
                            foreach ($houses as $districtId => $entry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';

                                // Handle multiple entries per district
                                $partial = $full = $livestock_perished = 0;
                                $remarks = [];

                                $entries = isset($entry[0]) ? $entry : [$entry];
                                foreach ($entries as $e) {
                                    $partial += $e['pa$partial'] ?? 0;
                                    $full += $e['full'] ?? 0;
                                    $livestock_perished += $e['livestock_perished'] ?? 0;
                                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                }

                                $groupedHouses[$provinceName][] = [
                                    'district' => $districtName,
                                    'full' => $full,
                                    'partial' => $partial,
                                    'livestock_perished' => $livestock_perished,
                                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                ];
                            }
                        }
                        if (is_array($roadsData)) {
                            foreach ($roadsData as $districtId => $roadEntry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';
                                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                $remarks = $roadEntry['remarks'] ?? '-';
                                unset($roadEntry['remarks']); // remove remarks so only road IDs remain

                                $groupedRoads[$provinceName][] = [
                                    'district' => $districtName,
                                    'data' => $roadEntry, // keys = road_id, values = road info
                                    'remarks' => $remarks
                                ];
                            }
                        }
                        if (is_array($bridgesData)) {
                            foreach ($bridgesData as $districtId => $bridgeEntry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';
                                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                $remarks = $bridgeEntry['remarks'] ?? '-';
                                unset($bridgeEntry['remarks']); // remove remarks so only bridge IDs remain

                                $groupedBridges[$provinceName][] = [
                                    'district' => $districtName,
                                    'data' => $bridgeEntry,
                                    'remarks' => $remarks
                                ];
                            }
                        }
                        if (is_array($floodData)) {
                            foreach ($floodData as $districtId => $floodEntry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';
                                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                $remarks = $floodEntry['remarks'] ?? '-';
                                unset($floodEntry['remarks']); // remove remarks so only bridge IDs remain

                                $groupedFlood[$provinceName][] = [
                                    'district' => $districtName,
                                    'data' => $floodEntry,
                                    'remarks' => $remarks
                                ];
                            }
                        }
                        if (is_array($reliefCampData)) {
                            foreach ($reliefCampData as $districtId => $entry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';

                                // Handle multiple entries per district
                                $no_of_camps = $population = 0;
                                $causes = [];
                                $remarks = [];

                                $entries = isset($entry[0]) ? $entry : [$entry];
                                foreach ($entries as $e) {
                                    $no_of_camps += $e['no_of_camps'] ?? 0;
                                    $population += $e['population'] ?? 0;
                                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                }

                                $groupedReliefCamps[$provinceName][] = [
                                    'district' => $districtName,
                                    'no_of_camps' => $no_of_camps,
                                    'population' => $population,
                                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                ];
                            }
                        }
                        if (is_array($medicalCampData)) {
                            foreach ($medicalCampData as $districtId => $entry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';

                                // Handle multiple entries per district
                                $no_of_camps = $patient = 0;
                                $remarks = [];

                                $entries = isset($entry[0]) ? $entry : [$entry];
                                foreach ($entries as $e) {
                                    $no_of_camps += $e['no_of_camps'] ?? 0;
                                    $patient += $e['patient'] ?? 0;
                                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                }

                                $groupedMedicalCamps[$provinceName][] = [
                                    'district' => $districtName,
                                    'no_of_camps' => $no_of_camps,
                                    'patient' => $patient,
                                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                ];
                            }
                        }
                        if (is_array($rescueCampData)) {
                            foreach ($rescueCampData as $districtId => $entry) {
                                $district = \App\Models\District::find($districtId);
                                $districtName = $district ? $district->name : 'Unknown District';

                                // Handle multiple entries per district
                                $no_of_operation = $no_of_people_rescue = 0;
                                $remarks = [];

                                $entries = isset($entry[0]) ? $entry : [$entry];
                                foreach ($entries as $e) {
                                    $no_of_operation += $e['no_of_operation'] ?? 0;
                                    $no_of_people_rescue += $e['no_of_people_rescue'] ?? 0;
                                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                }

                                $groupedRescueOperation[$provinceName][] = [
                                    'district' => $districtName,
                                    'no_of_operation' => $no_of_operation,
                                    'no_of_people_rescue' => $no_of_people_rescue,
                                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                ];
                            }
                        }

                    }
                @endphp
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center text-white">
                        <h5 class="mb-0">
                            {{ __('Sitrep: ') }}{{ Carbon::parse($sitrep[0]->date)->format('d-m-Y') }} {{ Carbon::parse($sitrep[0]->date)->format('h:i A') }}
                        </h5>
                        <a href="{{ route('sitreps.downloadPdf', ['id' => $sitrep[0]->id]) }}" class="btn btn-sm btn-success text-white">
                            <i class="bi bi-download me-1"></i> PDF
                        </a>
                    </div>

                    <div class="card-body card-body-form mt-3">
                        
                        <div class="accordion accordion-flush" id="accordionFlushExample">
                            {{-- DEATHS --}}
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="flush-headingOne">
                                    <button class="accordion-button collapsed " type="button" data-bs-toggle="collapse"
                                        data-bs-target="#flush-collapseOne" aria-expanded="true" aria-controls="flush-collapseOne">
                                        <h5 class="mb-0">Deaths</h5>
                                    </button>
                                </h2>
                                <div id="flush-collapseOne" class="accordion-collapse collapse show"
                                    aria-labelledby="flush-headingOne" data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Province</th>
                                                    <th>District</th>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                    <th>Cause of Death</th>
                                                    <th>Remarks</th>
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

                                                @foreach($groupedDeaths as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalMale = $totalFemale = $totalChildren = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['male'] }}</td>
                                                            <td class="count">{{ $data['female'] }}</td>
                                                            <td class="count">{{ $data['children'] }}</td>
                                                            <td class="count">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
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
                                                @endforeach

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
                                    </div>
                                </div>
                            </div>
							{{-- INJURIES --}}
                            <div class="accordion-item">
								<h2 class="accordion-header" id="flush-headingTwo">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseTwo" aria-expanded="false" aria-controls="flush-collapseTwo">
										<h5 class="mb-0">Injured</h5>
									</button>
								</h2>
								<div id="flush-collapseTwo" class="accordion-collapse collapse" aria-labelledby="flush-headingTwo" data-bs-parent="#accordionFlushExample" style="">
									<div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Province</th>
                                                    <th>District</th>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                    <th>Cause of Injury</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandMale = $grandFemale = $grandChildren = 0;
                                                    
                                                @endphp

                                                @foreach($groupedInjuries as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalMale = $totalFemale = $totalChildren = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['male'] }}</td>
                                                            <td class="count">{{ $data['female'] }}</td>
                                                            <td class="count">{{ $data['children'] }}</td>
                                                            <td class="count">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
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
                                                @endforeach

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
                                    </div>
								</div>
							</div>
                            {{-- Houses Livestocks Damaged --}}
							<div class="accordion-item">
								<h2 class="accordion-header" id="flush-headingThree">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseThree" aria-expanded="false" aria-controls="flush-collapseThree">
										<h5 class="mb-0">Houses Livestocks Damaged</h5>
									</button>
								</h2>
								<div id="flush-collapseThree" class="accordion-collapse collapse" aria-labelledby="flush-headingThree" data-bs-parent="#accordionFlushExample">
									<div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th rowspan="2">District</th>
                                                    <th colspan="3" class="text-center">House Damage</th>
                                                    <th rowspan="2">Livestock</th>
                                                    <th rowspan="2">Remarks</th>
                                                </tr>
                                                <tr>
                                                    <th>Partial</th>
                                                    <th>Full</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandPartial = $grandFull = $grandLivestock = 0;
                                                @endphp

                                                @foreach($groupedHouses as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalPartial = $totalFull = $totalLivestock = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['partial'] }}</td>
                                                            <td class="count">{{ $data['full'] }}</td>
                                                            <td class="count">{{ $data['partial'] + $data['full'] }}</td>
                                                            <td class="count">{{ $data['livestock_perished'] }}</td>
                                                            <td>{{ $data['remarks'] }}</td>
                                                        </tr>
                                                        @php
                                                            $showProvince = false;
                                                            $totalPartial += $data['partial'];
                                                            $totalFull += $data['full'];
                                                            $totalLivestock += $data['livestock_perished'];

                                                            $grandPartial += $data['partial'];
                                                            $grandFull += $data['full'];
                                                            $grandLivestock += $data['livestock_perished'];
                                                        @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total</strong></td>
                                                        <td class="count"><strong>{{ $totalPartial }}</strong></td>
                                                        <td class="count"><strong>{{ $totalPartial + $totalFull }}</strong></td>
                                                        <td class="count"><strong>{{ $totalFull }}</strong></td>
                                                        <td class="count"><strong>{{ $totalLivestock }}</strong></td>
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan='2'><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandPartial }}</strong></td>
                                                    <td class="count"><strong>{{ $grandFull }}</strong></td>
                                                    <td class="count"><strong>{{ $grandPartial + $grandFull }}</strong></td>
                                                    <td class="count"><strong>{{ $grandLivestock }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
							{{-- Roads Damaged --}}
                            <div class="accordion-item">
								<h2 class="accordion-header" id="flush-roads">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseRoad" aria-expanded="false" aria-controls="flush-road">
										<h5>Roads Damaged</h5>
									</button>
								</h2>
								<div id="flush-collapseRoad" class="accordion-collapse collapse" aria-labelledby="flush-roads" data-bs-parent="#accordionFlushExample" style="">
									<div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th rowspan="2">District</th>
                                                    <th colspan="{{ $roads->count() }}" class="text-center">Roads Damaged (KM)</th>
                                                    <th rowspan="2">Remarks</th>
                                                </tr>
                                                <tr>
                                                    @foreach ($roads as $road)
                                                        <th>{{ $road->name }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    // Initialize grand totals
                                                    $grandTotals = [];
                                                    foreach ($roads as $road) {
                                                        $grandTotals[$road->id] = 0;
                                                    }
                                                @endphp

                                                @foreach($groupedRoads as $province => $districts)
                                                    @php
                                                        $showProvince = true;

                                                        // Province-wise totals
                                                        $provinceTotals = [];
                                                        foreach ($roads as $road) {
                                                            $provinceTotals[$road->id] = 0;
                                                        }
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] ?? '-' }}</td>

                                                            @foreach ($roads as $road)
                                                                @php
                                                                    $value = $data['data'][$road->id] ?? '';
                                                                    $provinceTotals[$road->id] += (float) $value;
                                                                    $grandTotals[$road->id] += (float) $value;
                                                                @endphp
                                                                <td class="count">{{ $value ?: '-' }}</td>
                                                            @endforeach

                                                            <td>{{ $data['remarks'] ?? '-' }}</td>
                                                        </tr>
                                                        @php $showProvince = false; @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total</strong></td>
                                                        @foreach ($roads as $road)
                                                            <td class="abc-{{$road->id}} count"><strong>{{ $provinceTotals[$road->id] }}</strong></td>
                                                        @endforeach
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan="2"><strong>Grand Total</strong></td>
                                                    @foreach ($roads as $road)
                                                        <td class="count"><strong>{{ $grandTotals[$road->id] }}</strong></td>
                                                    @endforeach
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
                            {{-- Bridge Damaged --}}
							<div class="accordion-item">
								<h2 class="accordion-header" id="flush-bridge">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseBridge" aria-expanded="false" aria-controls="flush-bridge">
										<h5>Bridge Damaged</h5>
									</button>
								</h2>
								<div id="flush-collapseBridge" class="accordion-collapse collapse" aria-labelledby="flush-bridge" data-bs-parent="#accordionFlushExample">
									<div class="accordion-body ">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th rowspan="2">District</th>
                                                    <th colspan="{{ $bridges->count() }}" class="text-center">Bridge Damaged</th>
                                                    <th rowspan="2">Remarks</th>
                                                </tr>
                                                <tr>
                                                    @foreach ($bridges as $bridge)
                                                        <th>{{ $bridge->name }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($groupedBridges as $province => $districts)
                                                    @php $showProvince = true; @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] ?? '-' }}</td>

                                                            @foreach ($bridges as $bridge)
                                                                <td>{{ $data['data'][$bridge->id] ?? '-' }}</td>
                                                            @endforeach

                                                            <td>{{ $data['remarks'] ?? '-' }}</td>
                                                        </tr>
                                                        @php $showProvince = false; @endphp
                                                    @endforeach
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
							{{-- Flood Relief Activity --}}
                            <div class="accordion-item">
								<h2 class="accordion-header" id="flush-flood">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseFlood" aria-expanded="false" aria-controls="flush-flood">
										<h5>Flood Relief Activity</h5>
									</button>
								</h2>
								<div id="flush-collapseFlood" class="accordion-collapse collapse" aria-labelledby="flush-flood" data-bs-parent="#accordionFlushExample" style="">
									<div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th rowspan="2">District</th>
                                                    <th colspan="{{ $floodReliefActivities->count() }}" class="text-center">Flood Relief Activities</th>
                                                    <th rowspan="2">Total</th>
                                                    <th rowspan="2">Remarks</th>
                                                </tr>
                                                <tr>
                                                    @foreach ($floodReliefActivities as $activity)
                                                        <th>{{ $activity->name }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    // Grand totals initialization
                                                    $grandTotals = [];
                                                    $grandRowTotal = 0;

                                                    foreach ($floodReliefActivities as $activity) {
                                                        $grandTotals[$activity->id] = 0;
                                                    }
                                                @endphp

                                                @foreach($groupedFlood as $province => $districts)
                                                    @php
                                                        $showProvince = true;

                                                        $provinceTotals = [];
                                                        $provinceRowTotal = 0;

                                                        foreach ($floodReliefActivities as $activity) {
                                                            $provinceTotals[$activity->id] = 0;
                                                        }
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        @php $rowTotal = 0; @endphp
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] ?? '-' }}</td>

                                                            @foreach ($floodReliefActivities as $flood)
                                                                @php
                                                                    $value = $data['data'][$flood->id] ?? 0;
                                                                    $provinceTotals[$flood->id] += (int) $value;
                                                                    $grandTotals[$flood->id] += (int) $value;
                                                                    $rowTotal += (int) $value;
                                                                @endphp
                                                                <td class="count">{{ $value ?: '-' }}</td>
                                                            @endforeach

                                                            <td class="count"><strong>{{ $rowTotal }}</strong></td>
                                                            <td>{{ $data['remarks'] ?? '-' }}</td>
                                                        </tr>
                                                        @php
                                                            $showProvince = false;
                                                            $provinceRowTotal += $rowTotal;
                                                            $grandRowTotal += $rowTotal;
                                                        @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total </strong></td>
                                                        @foreach ($floodReliefActivities as $flood)
                                                            <td class="count"><strong>{{ $provinceTotals[$flood->id] }}</strong></td>
                                                        @endforeach
                                                        <td class="count"><strong>{{ $provinceRowTotal }}</strong></td>
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan="2"><strong>Grand Total</strong></td>
                                                    @foreach ($floodReliefActivities as $flood)
                                                        <td class="count"><strong>{{ $grandTotals[$flood->id] }}</strong></td>
                                                    @endforeach
                                                    <td class="count"><strong>{{ $grandRowTotal }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
                            {{-- Relief Camps --}}
							<div class="accordion-item">
								<h2 class="accordion-header" id="flush-reliefCamp">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseReliefCamp" aria-expanded="false" aria-controls="flush-reliefCamp">
										<h5>Relief Camps</h5>
									</button>
								</h2>
								<div id="flush-collapseReliefCamp" class="accordion-collapse collapse" aria-labelledby="flush-reliefCamp" data-bs-parent="#accordionFlushExample">
									<div class="accordion-body ">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Province</th>
                                                    <th>District</th>
                                                    <th>No of Camps</th>
                                                    <th>Population</th>
                                                    <th>Total</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandTotalCamps = 0;
                                                    $grandTotalPopulation = 0;
                                                @endphp

                                                @foreach($groupedReliefCamps as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalCamps = 0;
                                                        $totalPopulation = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['no_of_camps'] }}</td>
                                                            <td class="count">{{ $data['population'] }}</td>
                                                            <td class="count">{{ $data['no_of_camps'] + $data['population'] }}</td>
                                                            <td>{{ $data['remarks'] }}</td>
                                                        </tr>
                                                        @php
                                                            $showProvince = false;
                                                            $totalCamps += $data['no_of_camps'];
                                                            $totalPopulation += $data['population'];
                                                            $grandTotalCamps += $data['no_of_camps'];
                                                            $grandTotalPopulation += $data['population'];
                                                        @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total</strong></td>
                                                        <td class="count"><strong>{{ $totalCamps }}</strong></td>
                                                        <td class="count"><strong>{{ $totalPopulation }}</strong></td>
                                                        <td class="count"><strong>{{ $totalCamps + $totalPopulation }}</strong></td>
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan="2"><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalCamps }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalPopulation }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalCamps + $grandTotalPopulation }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
							{{-- Medical Camps --}}
                            <div class="accordion-item">
								<h2 class="accordion-header" id="flush-medicalCamp">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseMedicalCamp" aria-expanded="false" aria-controls="flush-collapseMedicalCamp">
										<h5>Medical Camps</h5>
									</button>
								</h2>
								<div id="flush-collapseMedicalCamp" class="accordion-collapse collapse" aria-labelledby="flush-medicalCamp" data-bs-parent="#accordionFlushExample" style="">
									<div class="accordion-body ">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Province</th>
                                                    <th>District</th>
                                                    <th>No of Camps</th>
                                                    <th>Treated Patient</th>
                                                    <th>Total</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandTotalMedicalCamps = 0;
                                                    $grandTotalPatient = 0;
                                                @endphp

                                                @foreach($groupedMedicalCamps as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalMedicalCamps = 0;
                                                        $totalPatient = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['no_of_camps'] }}</td>
                                                            <td class="count">{{ $data['patient'] }}</td>
                                                            <td class="count">{{ $data['no_of_camps'] + $data['patient'] }}</td>
                                                            <td>{{ $data['remarks'] }}</td>
                                                        </tr>
                                                        @php
                                                            $showProvince = false;
                                                            $totalMedicalCamps += $data['no_of_camps'];
                                                            $totalPatient += $data['patient'];
                                                            $grandTotalMedicalCamps += $data['no_of_camps'];
                                                            $grandTotalPatient += $data['patient'];
                                                        @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total</strong></td>
                                                        <td class="count"><strong>{{ $totalMedicalCamps }}</strong></td>
                                                        <td class="count"><strong>{{ $totalPatient }}</strong></td>
                                                        <td class="count"><strong>{{ $totalMedicalCamps + $totalPatient }}</strong></td>
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan="2"><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalMedicalCamps }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalPatient }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalMedicalCamps + $grandTotalPatient }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
                           {{-- Rescue Operations --}}
							<div class="accordion-item">
								<h2 class="accordion-header" id="flush-headingRescue">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseRescue" aria-expanded="false" aria-controls="flush-collapseRescue">
										<h5>Rescue Operations</h5>
									</button>
								</h2>
								<div id="flush-collapseRescue" class="accordion-collapse collapse" aria-labelledby="flush-headingRescue" data-bs-parent="#accordionFlushExample">
									<div class="accordion-body">
                                        <table class="table">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Province</th>
                                                    <th>District</th>
                                                    <th>No of Operation</th>
                                                    <th>No of People Resuce</th>
                                                    <th>Total</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandTotalOperation = 0;
                                                    $grandTotalPeople = 0;
                                                @endphp

                                                @foreach($groupedRescueOperation as $province => $districts)
                                                    @php
                                                        $showProvince = true;
                                                        $totalOperation = 0;
                                                        $totalPeople = 0;
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        <tr>
                                                            <td>{{ $showProvince ? $province : '' }}</td>
                                                            <td>{{ $data['district'] }}</td>
                                                            <td class="count">{{ $data['no_of_operation'] }}</td>
                                                            <td class="count">{{ $data['no_of_people_rescue'] }}</td>
                                                            <td class="count">{{ $data['no_of_operation'] + $data['no_of_people_rescue'] }}</td>
                                                            <td>{{ $data['remarks'] }}</td>
                                                        </tr>
                                                        @php
                                                            $showProvince = false;
                                                            $totalOperation += $data['no_of_operation'];
                                                            $totalPeople += $data['no_of_people_rescue'];
                                                            $grandTotalOperation += $data['no_of_operation'];
                                                            $grandTotalPeople += $data['no_of_people_rescue'];
                                                        @endphp
                                                    @endforeach

                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td></td>
                                                        <td><strong>Total</strong></td>
                                                        <td class="count"><strong>{{ $totalOperation }}</strong></td>
                                                        <td class="count"><strong>{{ $totalPeople }}</strong></td>
                                                        <td class="count"><strong>{{ $totalOperation + $totalPeople }}</strong></td>
                                                        <td></td>
                                                    </tr>
                                                @endforeach

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td colspan="2"><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalOperation }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalPeople }}</strong></td>
                                                    <td class="count"><strong>{{ $grandTotalOperation + $grandTotalPeople }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
								</div>
							</div>
                            {{-- Attached Annex --}}
                            <div class="accordion-item">
								<h2 class="accordion-header" id="flush-Annex">
									<button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseAnnex" aria-expanded="false" aria-controls="flush-collapseAnnex">
										<h5>Attached Annex</h5>
									</button>
								</h2>
								<div id="flush-collapseAnnex" class="accordion-collapse collapse" aria-labelledby="flush-Annex" data-bs-parent="#accordionFlushExample" style="">
									<div class="accordion-body mt-3">
                                        <div class="row">
                                            @forelse ($uploadedAnnexes as $annex)
                                                <div class="col-md-3 col-lg-3 mb-3">
                                                    <a href="{{ asset('storage/' . $annex->file_path) }}" target="_blank" title="View PDF">
                                                        <div class="card shadow-sm border-primary h-100">
                                                            <div class="card-body d-flex align-items-center justify-content-between">
                                                                <div>
                                                                    <h6 class="mb-2 fw-bold text-primary" style="font-size: 0.95rem;">
                                                                        {{ $annex->label }}
                                                                    </h6>
                                                                    <small class="text-muted">
                                                                        Uploaded: {{ \Carbon\Carbon::parse($annex->created_at)->format('d M Y') }}
                                                                    </small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </a>
                                                </div>
                                            @empty
                                                <div class="col-12">
                                                    <div class="alert alert-info">
                                                        No annexes have been uploaded yet.
                                                    </div>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
								</div>
							</div>
						</div>  
                        {{-- BACK --}}
                        <a href="{{ route('sitreps.index') }}" class="btn btn-outline-primary mt-3">{{ __('← Back to List') }}</a>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>
@endsection
