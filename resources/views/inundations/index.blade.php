@extends('layouts.app')

@section('title', __('Inundations'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Inundations') }}</h3>
                </div>
                <x-breadcrumb>
                    <li class="breadcrumb-item"><a href="/">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('Inundations') }}</li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            <x-alert></x-alert>

                @can('inundation create')
                    <div class="d-flex justify-content-end">
                        <a href="{{ route('inundations.create') }}" class="btn btn-primary mb-3">
                            <i class="fas fa-plus"></i>
                            {{ __('Create a new inundation') }}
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
                                            <th>{{ __('Json File') }}</th>
											<th>{{ __('Image One') }}</th>
											<th>{{ __('Description One') }}</th>
											<th>{{ __('Image Two') }}</th>
											<th>{{ __('Description Two') }}</th>
                                            <th>{{ __('Image Three') }}</th>
											<th>{{ __('Description Three') }}</th>
											<th>{{ __('Image Four') }}</th>
											<th>{{ __('Description Four') }}</th>
											<th>{{ __('Date') }}</th>
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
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
        $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('inundations.index') }}",
            columns: [
                {
                    data: 'json_file',
                    name: 'json_file',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        return `
                            <a href="${data}" 
                            target="_blank" 
                            class="btn btn-sm btn-outline-primary">
                                View JSON File
                            </a>
                        `;
                    }
                },
                {
                    data: 'image_one',
                    name: 'image_one',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        if(data == 'no File'){
                            return `-`;
                        }else{
                             return `<div class="avatar">
                                <img src="${data}" alt="Image One" >
                            </div>`;
                        }
                    }
                },
				{
                    data: 'description_one',
                    name: 'description_one',
                },
				{
                    data: 'image_two',
                    name: 'image_two',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        if(data == 'no File'){
                            return `-`;
                        }else{
                             return `<div class="avatar">
                                <img src="${data}" alt="Image Two" >
                            </div>`;
                        }
                    }
                },
				{
                    data: 'description_two',
                    name: 'description_two',
                },
                {
                    data: 'image_three',
                    name: 'image_three',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        if(data == 'no File'){
                            return `-`;
                        }else{
                             return `<div class="avatar">
                                <img src="${data}" alt="Image Three" >
                            </div>`;
                        }
                    }
                },
				{
                    data: 'description_three',
                    name: 'description_three',
                },
				{
                    data: 'image_four',
                    name: 'image_four',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        if(data == 'no File'){
                            return `-`;
                        }else{
                             return `<div class="avatar">
                                <img src="${data}" alt="Image Four" >
                            </div>`;
                        }
                    }
                },
				{
                    data: 'description_four',
                    name: 'description_four',
                },
				{
                    data: 'date',
                    name: 'date',
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                }
            ],
        });
    </script>
@endpush
