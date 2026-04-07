@extends('layouts.app')

@section('title', __('Detail of Districts'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Districts') }}</h3>
                    <p class="text-subtitle text-muted">
                        {{ __('Detail of district.') }}
                    </p>
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('districts.index') }}">{{ __('Districts') }}</a>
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
                    <td class="fw-bold">{{ __('Province') }}</td>
                    <td>{{ $district->province ? $district->province->name : '' }}</td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Name') }}</td>
                    <td>{{ $district->name }}</td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Latitude') }}</td>
                    <td>{{ $district->latitude }}</td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Longitude') }}</td>
                    <td>{{ $district->longitude }}</td>
                </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Created at') }}</td>
                                        <td>{{ $district->created_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Updated at') }}</td>
                                        <td>{{ $district->updated_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                </table>
                            </div>

                            <a href="{{ route('districts.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
