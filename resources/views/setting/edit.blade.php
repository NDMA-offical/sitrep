@extends('layouts.app')

@section('title', __('Setting - Look Monsoon'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Look Monsoon Date') }}</h3>
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <!-- <li class="breadcrumb-item">
                        <a href="{{ route('inundations.index') }}">{{ __('Inundations') }}</a>
                    </li> -->
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ __('Look Monsoon') }}
                    </li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{ route('lockMonsoon.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('POST')

                               

                                <a href="{{ route('lockMonsoon') }}" class="btn btn-secondary">{{ __('Back') }}</a>

                                 <button type="submit" class="btn btn-primary">
                                    {{ __('Save') }}
                                </button>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
