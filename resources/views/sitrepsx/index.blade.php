@extends('layouts.app')

@section('title', __('Sitreps'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Sitreps') }}</h3>
                </div>
                <x-breadcrumb>
                    <li class="breadcrumb-item"><a href="/">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('Sitreps') }}</li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            <x-alert></x-alert>

                @can('sitrep create')
                    <div class="d-flex justify-content-end">
                        <a href="{{ route('sitreps.create') }}" class="btn btn-primary mb-3">
                            <i class="fas fa-plus"></i>
                            {{ __('Add Sitrep') }}
                        </a>
                    </div>
                @endcan

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive p-1">
                                <table class="table table-striped" id="data-table" width="100%">
                                    <thead>
                                        <tr>
                                            <th>{{ __('#') }}</th>
                                            <th>{{ __('Sitrep ID') }}</th>
                                            <th>{{ __('Sitrep Date') }}</th>
                                            <th>{{ __('Sitrep Time') }}</th>
                                            <!-- <th>{{ __('Province') }}</th> -->
											<!-- <th>{{ __('District') }}</th>
											<th>{{ __('Death Male') }}</th>
											<th>{{ __('Death Fmale') }}</th>
											<th>{{ __('Death Child') }}</th>
											<th>{{ __('Injure Male') }}</th>
											<th>{{ __('Injure Fmale') }}</th>
											<th>{{ __('Injure Child') }}</th>
											<th>{{ __('Houses Damage Partial') }}</th>
											<th>{{ __('Houses Damage Full') }}</th>
											<th>{{ __('Livestock Perished Damage') }}</th>
											<th>{{ __('Road Damage') }}</th>
											<th>{{ __('Bridge Damage') }}</th>
											<th>{{ __('Flood Relief Activity') }}</th> -->
                                            <!-- <th>{{ __('Created At') }}</th> -->
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sitreps as $index => $strip)
                                            <tr>
                                                <td>{{ $index+1 }}</td>
                                                <td>{{ $strip->sitrepId }}</td>
                                                <td>{{ $strip->date->format("d-m-Y") }}</td>
                                                <td>{{ $strip->date->format("g:i A") }}</td>
                                                <td>
                                                    @can('sitrep view')
                                                        <a href="{{ route('sitreps.show', $strip->id) }}" class="btn btn-outline-success btn-sm">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                    @endcan

                                                    @can('sitrep edit')
                                                        <a href="{{ route('sitreps.getDataForm', $strip->id) }}" class="btn btn-outline-primary btn-sm">
                                                            <i class="fa fa-pencil-alt"></i>
                                                        </a>
                                                    @endcan

                                                    @can('sitrep delete')
                                                        <form action="{{ route('sitreps.destroy', $strip->id) }}" method="post" class="d-inline"
                                                            onsubmit="return confirm('Are you sure to delete this record?')">
                                                            @csrf
                                                            @method('delete')

                                                            <button class="btn btn-outline-danger btn-sm">
                                                                <i class="ace-icon fa fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs5/dt-1.12.0/datatables.min.css" />
@endpush

@push('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js" integrity="sha512-894YE6QWD5I59HgZOGReFYm4dnWc1Qt5NtvYSaNcOP+u1T9qYdvdihz0PPSiiqn/+/3e7Jo4EaG7TubfWGUrMQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/v/bs5/dt-1.12.0/datatables.min.js"></script>
    <script>
        $('#data-table').DataTable();
        // $('#data-table').DataTable({
        //     processing: true,
        //     serverSide: true,
        //     ajax: "{{ route('sitreps.index') }}",
        //     columns: [
        //         {
        //             data: '#',
        //             name: '#',
        //         },
        //         {
        //             data: 'sitrepId',
        //             name: 'sitrepId'
        //         },
        //         {
        //             data: 'date',
        //             name: 'date'
        //         },
        //         {
        //             data: 'time',
        //             name: 'time'
        //         },
        //         // {
        //         //     data: 'province',
        //         //     name: 'province.name'
        //         // },
		// 		// {
        //         //     data: 'district',
        //         //     name: 'district.province_id'
        //         // },
		// 		// {
        //         //     data: 'death_male',
        //         //     name: 'death_male',
        //         // },
		// 		// {
        //         //     data: 'death_fmale',
        //         //     name: 'death_fmale',
        //         // },
		// 		// {
        //         //     data: 'death_child',
        //         //     name: 'death_child',
        //         // },
		// 		// {
        //         //     data: 'injure_male',
        //         //     name: 'injure_male',
        //         // },
		// 		// {
        //         //     data: 'injure_fmale',
        //         //     name: 'injure_fmale',
        //         // },
		// 		// {
        //         //     data: 'injure_child',
        //         //     name: 'injure_child',
        //         // },
		// 		// {
        //         //     data: 'houses_damage_partial',
        //         //     name: 'houses_damage_partial',
        //         // },
		// 		// {
        //         //     data: 'houses_damage_full',
        //         //     name: 'houses_damage_full',
        //         // },
		// 		// {
        //         //     data: 'livestock_perished_damage',
        //         //     name: 'livestock_perished_damage',
        //         // },
		// 		// {
        //         //     data: 'road_damage',
        //         //     name: 'road_damage',
        //         // },
		// 		// {
        //         //     data: 'bridge_damage',
        //         //     name: 'bridge_damage',
        //         // },
		// 		// {
        //         //     data: 'flood_relief_activity',
        //         //     name: 'flood_relief_activity',
        //         // },
        //         // {
        //         //     data: 'created_at',
        //         //     name: 'created_at'
        //         // },
        //         {
        //             data: 'action',
        //             name: 'action',
        //             orderable: false,
        //             searchable: false
        //         }
        //     ],
        // });
    </script>
@endpush
