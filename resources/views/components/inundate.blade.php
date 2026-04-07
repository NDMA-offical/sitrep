@php
    // 🔹 Get all provinces
    $allProvinces = \App\Models\Province::all();
@endphp
<div class="page-content ">
    @if($latestInun)
    <section class="row">
        <div class="col-md-10 offset-md-1">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Deaths -->
                    <div class="col-md-12 mt-0">
                        
                        <div class="card p-3 bg-white ">


                            <div class="loss-summary col-md-12">
                                <div class="loss-content">
                                    <h3 class="loss-title">Inundation - Flood 2025</h3>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <!-- <div id="villageChart" class="mb-2"></div> -->
                                    <div class="col-md-8">
                                       @php
                                            // function to normalize names into a comparable slug
                                            function normalizeProvinceName($name) {
                                                $map = [
                                                    'KP'    => 'khyber_pakhtunkhwa',
                                                    'AJ&K'  => 'azad_kashmir',
                                                    'GB'    => 'gilgit_baltistan',
                                                    'ICT'   => 'ict',
                                                ];

                                                return $map[$name] ?? strtolower(str_replace([' ', '&'], ['_', ''], $name));
                                            }
                                        @endphp

                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>District</th>
                                                    <th>Tehsil</th>
                                                    <th>UC</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($allProvinces as $province)
                                                    @php
                                                        $normalizedDbName = normalizeProvinceName($province->name);

                                                        $data = collect($inun)->first(function($item) use ($normalizedDbName) {
                                                            return strtolower($item['province']) === $normalizedDbName;
                                                        });

                                                        $districts = $data['total_district'] ?? 0;
                                                        $tehsils   = $data['total_tehsil'] ?? 0;
                                                        $ucs       = $data['total_uc'] ?? 0;

                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province->name));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td style="height:43px; vertical-align:middle;"><strong>{{ $province->name }}</strong></td>
                                                        <td class="text-center">{{ $districts }}</td>
                                                        <td class="text-center">{{ $tehsils }}</td>
                                                        <td class="text-center">{{ $ucs }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>

                                       
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Inundation - Flood 2025 Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-inundate-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="village" 
                                                    map-type="village"
                                                    date-from=""
                                                    date-to=""
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Image One --}}
                                    @if(isset($latestInun) && $latestInun->image_one)
                                        <div class="col-md-8 offset-md-2 mt-0">
                                        <div class="card p-3 bg-white ">
                                            @if(isset($latestInun) && $latestInun->image_one)
                                                <img src="{{ asset('storage/' . $latestInun->image_one) }}" 
                                                    alt="Image One" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                            @endif

                                            <div class="card-body agriculture-card" style="border-bottom: 1px solid #0d6efd">
                                                <p class="card-text">
                                                    {!! isset($latestInun) ? $latestInun->description_one : '' !!}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    {{-- Image Two --}}
                                    @if(isset($latestInun) && $latestInun->image_two)
                                        <div class="col-md-8 offset-md-2 mt-0">
                                        <div class="card p-3 bg-white ">
                                            @if(isset($latestInun) && $latestInun->image_two)
                                                <img src="{{ asset('storage/' . $latestInun->image_two) }}" 
                                                    alt="Image Two" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                            @endif

                                            <div class="card-body agriculture-card">
                                                <p class="card-text">
                                                    {!! isset($latestInun) ? $latestInun->description_two : '' !!}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    {{-- Image Three --}}
                                    @if(isset($latestInun) && $latestInun->image_three)
                                        <div class="col-md-8 offset-md-2 mt-0">
                                            <div class="card p-3 bg-white ">
                                                @if(isset($latestInun) && $latestInun->image_three)
                                                    <img src="{{ asset('storage/' . $latestInun->image_three) }}" 
                                                        alt="Image Three" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                                @endif
    
                                                <div class="card-body agriculture-card" style="border-bottom: 1px solid #0d6efd">
                                                    <p class="card-text">
                                                        {!! isset($latestInun) ? $latestInun->description_three : '' !!}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                    {{-- Image Four --}}
                                    @if(isset($latestInun) && $latestInun->image_four)
                                        <div class="col-md-8 offset-md-2 mt-0">
                                            <div class="card p-3 bg-white ">
                                                @if(isset($latestInun) && $latestInun->image_four)
                                                    <img src="{{ asset('storage/' . $latestInun->image_four) }}" 
                                                        alt="Image Four" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                                @endif
    
                                                <div class="card-body agriculture-card">
                                                    <p class="card-text">
                                                        {!! isset($latestInun) ? $latestInun->description_four : '' !!}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal For Show Image -->
        <div class="modal fade" id="imageInunModal" tabindex="-1" aria-labelledby="imageInunModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content map-modal">
                    <div class="modal-header map-modal-header">
                    <span>
                        <h5 class="modal-title">Inundation - Flood 2025</h5>
                        <!--<h5 class="model-date">{{$latestInun->date->format('d M Y')}}</h5>-->
                    </span>
                    </div>
                    <div class="modal-body text-center map-body">
                        @include('components.inundate-map')
                        <!-- <img id="modalImage" src="" class="img-fluid" alt="Large image"> -->
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif
</div>
<script>
 
</script>

