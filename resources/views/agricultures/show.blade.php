@extends('layouts.app')

@section('title', __('Detail of Agricultures'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Agricultures') }}</h3>
                    <p class="text-subtitle text-muted">
                        {{ __('Detail of agriculture.') }}
                    </p>
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('agricultures.index') }}">{{ __('Agricultures') }}</a>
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
                    <td class="fw-bold">{{ __('Image One') }}</td>
                    <td>
                        @if (!$agriculture->image_one)
                            <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image One" class="rounded img-fluid">
                        @else
                            <img src="{{ asset('storage/uploads/image-ones/' . $agriculture->image_one) }}" alt="Image One" class="rounded img-fluid">
                        @endif
                    </td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Description One') }}</td>
                    <td>{{ $agriculture->description_one }}</td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Image Two') }}</td>
                    <td>
                        @if (!$agriculture->image_two)
                            <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image Two" class="rounded img-fluid">
                        @else
                            <img src="{{ asset('storage/uploads/image-twos/' . $agriculture->image_two) }}" alt="Image Two" class="rounded img-fluid">
                        @endif
                    </td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Description Two') }}</td>
                    <td>{{ $agriculture->description_two }}</td>
                </tr>
<tr>
                    <td class="fw-bold">{{ __('Last Updated At') }}</td>
                    <td>{{ isset($agriculture->last_updated_at) ? $agriculture->last_updated_at?->format("Y-m-d") : '' }}</td>
                </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Created at') }}</td>
                                        <td>{{ $agriculture->created_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">{{ __('Updated at') }}</td>
                                        <td>{{ $agriculture->updated_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                </table>
                            </div>

                            <a href="{{ route('agricultures.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
