@extends('layouts.app')

@section('title', __('Detail of Inundations'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Inundations') }}</h3>
                    <p class="text-subtitle text-muted">
                        {{ __('Detail of inundation.') }}
                    </p>
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('inundations.index') }}">{{ __('Inundations') }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ __('Detail') }}
                    </li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <tr>
                    <td class="fw-bold">{{ __('Json File') }}</td>
                    <td>
                        @if (!$inundation->json_file)
                            <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Json File" class="rounded img-fluid">
                        @else
                            <img src="{{ asset('storage/uploads/json-files/' . $inundation->json_file) }}" alt="Json File" class="rounded img-fluid">
                        @endif
                    </td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Date') }}</td>
                    <td>{{ isset($inundation->date) ? $inundation->date?->format("Y-m-d") : '' }}</td>
                </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Created at') }}</td>
                                        <td>{{ $inundation->created_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Updated at') }}</td>
                                        <td>{{ $inundation->updated_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                </table>
                            </div>

                            <a href="{{ route('inundations.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
