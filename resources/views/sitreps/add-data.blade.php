@extends('layouts.app')

@section('title', __('Create Sitreps'))
<style>
    .card-header{
        background-color: rgb(158 220 238) !important;
        color: #027899 !important;
        height: 40px;
        padding: 15px !important;
    }
    .card-body-form{
        padding: 0px !important;
    }
    .select2-container{
        padding: 0.2rem;
        border: 1px solid #dce7f1;
        border-radius: .25rem;
    }
    .select2-container--default .select2-selection--single{
        border: none !important;
    }
    .select2-container--default .select2-selection--multiple{
        border: none !important;
    }
    .nav-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        white-space: nowrap;
        scrollbar-width: none;
        scrollbar-color:#9edceec4 #e9ecef03;
    }
    .nav-tabs .nav-link {
        white-space: nowrap;
    }
    .ck-editor__editable_inline {
        min-height: 150px;
        max-height: 150px;
    }
    .table-responsive td,
.table-responsive th {
    white-space: nowrap;
}
</style>
@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <!-- <h3>{{ __('Add New Sitreps Data') }}</h3> -->
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('sitreps.index') }}">{{ __('Sitreps') }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ __('Create') }}
                    </li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            <x-alert></x-alert>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h3>{{ __('Add Sitreps Data for: ') }} {{$sitrepId->sitrepId}}</h3>
                            <ul class="nav nav-tabs d-flex flex-nowrap overflow-auto" id="myTab" role="tablist">
                                <!-- Deaths -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link active" id="death-tab" data-bs-toggle="tab" href="#death" role="tab" aria-controls="death" aria-selected="true" tabindex="-1">Deaths</a>
                                </li>
                                <!-- Injuries -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="injuries-tab" data-bs-toggle="tab" href="#injuries" role="tab" aria-controls="injuries" aria-selected="false">Injuries</a>
                                </li>
                                <!-- Houses Damage and Livestock Perished -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="house-tab" data-bs-toggle="tab" href="#house" role="tab" aria-controls="contact" aria-selected="false" tabindex="-1">Houses Damage and Livestock Perished</a>
                                </li>
                                <!-- Roads Damaged -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="road-tab" data-bs-toggle="tab" href="#road" role="tab" aria-controls="road" aria-selected="false" tabindex="-1">Roads Damaged</a>
                                </li>
                                <!-- Bridges Damaged -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="bridge-tab" data-bs-toggle="tab" href="#bridge" role="tab" aria-controls="bridge" aria-selected="false" tabindex="-1">Bridges Damaged</a>
                                </li>
                                <!-- Flood Relief Activities -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="flood-tab" data-bs-toggle="tab" href="#flood" role="tab" aria-controls="flood" aria-selected="false" tabindex="-1">Flood Relief Activities</a>
                                </li>
                                <!-- Relief Camps -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="relief-tab" data-bs-toggle="tab" href="#relief" role="tab" aria-controls="relief" aria-selected="false" tabindex="-1">Relief Camps</a>
                                </li>
                                <!-- Medical Camps -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="medical-tab" data-bs-toggle="tab" href="#medical" role="tab" aria-controls="medical" aria-selected="false" tabindex="-1">Medical Camps </a>
                                </li>
                                <!-- Rescue Operations -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="rescue-tab" data-bs-toggle="tab" href="#rescue" role="tab" aria-controls="rescue" aria-selected="false" tabindex="-1">Rescue Operations</a>
                                </li>
                                <!-- Attached at Annex -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="annex-tab" data-bs-toggle="tab" href="#annex" role="tab" aria-controls="annex" aria-selected="false" tabindex="-1">Attach Annex</a>
                                </li>
                                <!-- Federal Relief Efforts -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="federal-tab" data-bs-toggle="tab" href="#federal" role="tab" aria-controls="federal" aria-selected="false" tabindex="-1">Federal Relief Efforts</a>
                                </li>
                                <!-- Village -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="village-tab" data-bs-toggle="tab" href="#village" role="tab" aria-controls="village" aria-selected="false" tabindex="-1">Villages Inundated</a>
                                </li>
                                <!-- Area In Acre -->
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="area-tab" data-bs-toggle="tab" href="#area" role="tab" aria-controls="area" aria-selected="false" tabindex="-1">Crop Damage</a>
                                </li>
                            </ul>
                            <div class="tab-content mt-4" id="myTabContent">
                                <!-- Deaths -->
                                <div class="tab-pane fade active show" id="death" role="tabpanel" aria-labelledby="death-tab">
                                    @include('sitreps.include.deaths')
                                </div>
                                <!-- Injuries -->
                                <div class="tab-pane fade" id="injuries" role="tabpanel" aria-labelledby="injuries-tab">
                                    @include('sitreps.include.injuries')
                                </div>
                                <!-- Houses Damage and Livestock Perished -->
                                <div class="tab-pane fade" id="house" role="tabpanel" aria-labelledby="house-tab">
                                    @include('sitreps.include.houses-damage')
                                </div>
                                <!-- Roads Damaged -->
                                <div class="tab-pane fade" id="road" role="tabpanel" aria-labelledby="road-tab">
                                    @include('sitreps.include.road-damage')
                                </div>
                                <!-- Bridges Damaged -->
                                <div class="tab-pane fade" id="bridge" role="tabpanel" aria-labelledby="bridge-tab">
                                    @include('sitreps.include.bridge-damage')
                                </div>
                                <!-- Flood Relief Activities -->
                                 <div class="tab-pane fade" id="flood" role="tabpanel" aria-labelledby="flood-tab">
                                    @include('sitreps.include.flood-relief')
                                </div>
                                <!-- Relief Camps -->
                                <div class="tab-pane fade" id="relief" role="tabpanel" aria-labelledby="relief-tab">
                                    @include('sitreps.include.relief-camp')
                                </div>
                                <!-- Medical Camps -->
                                <div class="tab-pane fade" id="medical" role="tabpanel" aria-labelledby="medical-tab">
                                    @include('sitreps.include.medical-camp')
                                </div>
                                <!-- Rescue Operations -->
                                <div class="tab-pane fade" id="rescue" role="tabpanel" aria-labelledby="rescue-tab">
                                    @include('sitreps.include.rescue')
                                </div>
                                <!-- Attached at Annex -->
                                <div class="tab-pane fade" id="annex" role="tabpanel" aria-labelledby="annex-tab">
                                    @include('sitreps.include.annex')
                                </div>
                                <!-- Federal Relief Efforts -->
                                 <div class="tab-pane fade" id="federal" role="tabpanel" aria-labelledby="federal-tab">
                                    @include('sitreps.include.federal-relief')
                                </div>
                                <!-- Village -->
                                <div class="tab-pane fade" id="village" role="tabpanel" aria-labelledby="village-tab">
                                    @include('sitreps.include.village')
                                </div>
                                <!-- Area In Acre -->
                                <div class="tab-pane fade" id="area" role="tabpanel" aria-labelledby="area-tab">
                                    @include('sitreps.include.area')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function () {
        // Initialize Select2 on existing selects
        $('.select2').select2({
            placeholder: "Select District",
            width: '100%'
        });

        // Function to recalculate total for each row deaths
        function updateRowTotal($row) {
            const male = parseInt($row.find('.male').val()) || 0;
            const female = parseInt($row.find('.female').val()) || 0;
            const children = parseInt($row.find('.children').val()) || 0;
            const total = male + female + children;
            $row.find('.total-deaths').val(total);
        }
        // Trigger calculation on input change deaths
        $('.death-input').on('input', function () {
            const $row = $(this).closest('tr');
            updateRowTotal($row);
        });

        // Function to recalculate total for each row injure
        function updateRowTotal($row) {
            const male = parseInt($row.find('.male').val()) || 0;
            const female = parseInt($row.find('.female').val()) || 0;
            const children = parseInt($row.find('.children').val()) || 0;
            const total = male + female + children;
            $row.find('.total-injure').val(total);
        }
        // Trigger calculation on input change injure
        $('.injure-input').on('input', function () {
            const $row = $(this).closest('tr');
            updateRowTotal($row);
        });

        // Function to recalculate total for each row house Damage
        function updateRowTotal($row) {
            const partial = parseInt($row.find('.partial').val()) || 0;
            const full = parseInt($row.find('.full').val()) || 0;
            const total = partial + full;
            $row.find('.total-houses-damage').val(total);
        }
        // Trigger calculation on input change house Damage
        $('.houses-damage-input').on('input', function () {
            const $row = $(this).closest('tr');
            updateRowTotal($row);
        });
    });
</script>

