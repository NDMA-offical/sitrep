@extends('layouts.app')

@section('title', __('Monsoon Sitrep'))
<style>
    .total{
        background-color: #82c3d521;
    }
    .total .count{
            text-align: center;
    }
</style>
@section('content')
    <div class="page-content">
        <section class="row">
            <div class="col-md-12">
                {{-- Date Filter Form --}}
                <div class="card mb-4">
                    <div class="card-body">
                        <form id="dateFilterForm" method="GET" action="{{ route('sitrep.report') }}">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-2">
                                    <label for="province" class="form-label">Province</label>
                                    <select name="province" id="province" class="form-control">
                                        <option value="" selected>Select Province</option>
                                        @foreach($provinces as $province)
                                            <option value="{{$province->id}}" {{ request('province') == $province->id ? 'selected' : '' }}>{{$province->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <!-- <div class="col-md-2">
                                    <label for="district" class="form-label">District</label>
                                    <select name="district" id="district" class="form-control">
                                        <option value="" selected > Select District</option>
                                    </select>
                                </div> -->
                                <div class="col-md-2">
                                    <label for="date_from" class="form-label">Date From</label>
                                    <input type="date" id="date_from" name="date_from"
                                           class="form-control"
                                           value="{{ request('date_from') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-2">
                                    <label for="date_to" class="form-label">Date To</label>
                                    <input type="date" id="date_to" name="date_to"
                                           class="form-control"
                                           value="{{ request('date_to') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-2"></div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn btn-primary w-100">Submit</button>
                                </div>
                                <div class="col-md-1">
                                     <button type="button" id="resetFilterBtn" class="btn btn-secondary w-100"
                                        onclick="window.location.href='{{ route('sitrep.report') }}'">
                                        Clear
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card mt-4">
                    <h3 class="mb-3 mt-3 text-center">
                        MONSOON {{ $from->format('Y') }} SITREP REPORT
                    </h3>
                    <h6 class="text-center">
                        @if($selectedProvinceId)
                            <span class="text-success">{{ $provinces->firstWhere('id', $selectedProvinceId)->name }}</span>
                        @endif
                        @if($selectedDistrictId)
                            <span class="text-success">, {{ $districts[$selectedDistrictId] ?? '' }} </span>
                        @endif
                        ({{ $from->format('d F Y') }} – {{ $to->format('d F Y') }})
                    </h6>
                    <div class="card-body">
                        <h5>1. <span class="text-decoration-underline">Casualties and Injuries</span></h5>
                        <div class="mx-5">
                            <h6>a. <span class="text-decoration-underline">Deaths </span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        @if(!$selectedProvinceId)
                                            <th rowspan="2">Province / Region</th>
                                        @endif
                                        <th rowspan="2">District</th>
                                        <th colspan="4">Deaths</th>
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
                                    @forelse($groupedDeaths as $province => $districts)
                                        @php
                                            $rowspan = count($districts); $first = true;
                                            $totalMDeath = 0;
                                            $totalFDeath = 0;
                                            $totalCDeath = 0;
                                        @endphp
                                        @foreach($districts as $data)
                                            @php
                                                $totalMDeath += $data['male'];
                                                $totalFDeath += $data['female'];
                                                $totalCDeath += $data['children'];
                                            @endphp
                                            <tr>
                                                @if($first)
                                                    @if(!$selectedProvinceId)
                                                        <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                    @endif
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
                                        @endforeach
                                        <tr class="total">
                                            <th colspan="2">Totals</th>
                                            <th class="count">{{$totalMDeath}}</th>
                                            <th class="count">{{$totalFDeath}}</th>
                                            <th class="count">{{$totalCDeath}}</th>
                                            <th class="count">{{$totalMDeath+$totalFDeath+$totalCDeath}}</th>
                                            <th class="count"></th>
                                            <th class="count"></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                
                            <h6 class="mt-4">b. <span class="text-decoration-underline">Injuries</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        @if(!$selectedProvinceId)
                                            <th rowspan="2">Province / Region</th>
                                        @endif
                                        <th rowspan="2">District</th>
                                        <th colspan="4">Injuries</th>
                                        <th rowspan="2">Cause of Injury</th>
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
                                    @forelse($groupedInjuries as $province => $districts)
                                        @php $rowspan = count($districts); $first = true; @endphp
                                        @foreach($districts as $data)
                                        <tr>
                                            @if($first)
                                                @if(!$selectedProvinceId)
                                                    <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                @endif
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
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <h5>2. <span class="text-decoration-underline">Damage to Infrastructure & Private Property</span></h5>
                        <div class="mx-5">
                            <h6>a. <span class="text-decoration-underline">Houses and Livestock</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        @if(!$selectedProvinceId)
                                            <th rowspan="2">Province / Region</th>
                                        @endif
                                        <th rowspan="2">District</th>
                                        <th colspan="3">House Damage</th>
                                        <th rowspan="2">Livestock</th>
                                    </tr>
                                    <tr>
                                        <th>Partial</th>
                                        <th>Full</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($groupedHouses as $province => $districts)
                                        @php $rowspan = count($districts); $first = true; @endphp
                                        @foreach($districts as $data)
                                        <tr>
                                            @if($first)
                                                @if(!$selectedProvinceId)
                                                    <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                @endif
                                                @php $first = false; @endphp
                                            @endif
                                            <td>{{ $data['district'] }}</td>
                                            <td class="text-center">{{ $data['partial'] }}</td>
                                            <td class="text-center">{{ $data['full'] }}</td>
                                            <td class="text-center">{{ $data['partial'] + $data['full'] }}</td>
                                            <td class="text-center">{{ $data['livestock_perished'] }}</td>
                                        </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            <h6 class="mt-4">b. <span class="text-decoration-underline">Roads, Bridges and Other Infrastructure</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        <th rowspan="2">District</th>
                                        <th colspan="{{ $roads->count() }}" class="text-center">Roads / Tracks</th>
                                        <th colspan="{{ $bridges->count() }}" class="text-center">Bride</th>
                                    </tr>
                                    <tr>
                                        @foreach ($roads as $road)
                                            <th>{{ $road->name }}</th>
                                        @endforeach
                                        @foreach ($bridges as $bridge)
                                            <th>{{ $bridge->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                               <tbody>
                                    @forelse($groupedRoads as $province => $districts)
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
                                                    @endphp
                                                    <td class="count">{{ $value ?: '-' }}</td>
                                                @endforeach

                                                @foreach ($bridges as $bridge)
                                                    @php
                                                        $value = $data['data'][$bridge->id] ?? '';
                                                    @endphp
                                                    <td class="count">{{ $value ?: '-' }}</td>
                                                @endforeach
                                            </tr>
                                            @php $showProvince = false; @endphp
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="{{ 2 + count($roads) + count($bridges) }}" class="text-center text-muted">
                                                No data available for selected date range.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>

                            </table>
                        </div>
                        <h5>6. <span class="text-decoration-underline">Flood Relief Activities</span></h5>
                        <div class="mx-5">
                            <table class="table table-bordered">
                                <thead class="table-secondary">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        @foreach ($floodReliefActivities as $activity)
                                            <th>{{ $activity->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($groupedFlood as $province => $districts)
                                        @php
                                            $provinceTotals = array_fill_keys($floodReliefActivities->pluck('id')->toArray(), 0);

                                            foreach ($districts as $data) {
                                                foreach ($floodReliefActivities as $flood) {
                                                    $value = $data['data'][$flood->id] ?? 0;
                                                    $provinceTotals[$flood->id] += (int) $value;
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td>{{ $province }}</td>
                                            @foreach ($floodReliefActivities as $flood)
                                                <td class="text-center">{{ $provinceTotals[$flood->id] }}</td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ 1 + count($floodReliefActivities) }}" class="text-center text-muted">
                                                No data available for selected date range.
                                            </td>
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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('#province').on('change', function() {
            let provinceId = $(this).val();
            let districtSelect = $('#district');
            districtSelect.empty().append('<option value="">Select District</option>');

            if (provinceId) {
                $.ajax({
                    url: '{{ route("get.districts.by.province") }}',
                    type: 'GET',
                    data: { province_id: provinceId },
                    success: function(data) {
                        if (data && data.length > 0) {
                            $.each(data, function(key, district) {
                                districtSelect.append('<option value="'+ district.id +'">'+ district.name +'</option>');
                            });
                        } else {
                            districtSelect.append('<option value="">No Districts Found</option>');
                        }
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                        districtSelect.append('<option value="">Error loading districts</option>');
                    }
                });
            }
        });
    });
</script>
