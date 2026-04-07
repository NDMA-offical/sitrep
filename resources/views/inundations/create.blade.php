@extends('layouts.app')

@section('title', __('Create Inundations'))

@section('content')
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-8 order-md-1 order-last">
                    <h3>{{ __('Inundations') }}</h3>
                </div>

                <x-breadcrumb>
                    <li class="breadcrumb-item">
                        <a href="/">{{ __('Dashboard') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('inundations.index') }}">{{ __('Inundations') }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ __('Create') }}
                    </li>
                </x-breadcrumb>
            </div>
        </div>

        <section class="section">
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{ route('inundations.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('POST')

                                @include('inundations.include.form')

                                <a href="{{ route('inundations.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>

                                 <button type="submit" class="btn btn-primary" id="saveBtn" onclick="showLoader(this)">
                                    <span class="spinner-border spinner-border-sm d-none" id="saveSpinner" role="status" aria-hidden="true"></span>
                                    <span id="saveText">{{ __('Save') }}</span>
                                </button>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

<script>
function showLoader(button) {
    const spinner = document.getElementById('saveSpinner');
    const text = document.getElementById('saveText');
    const form = button.closest('form'); // find the parent form

    button.disabled = true; 
    spinner.classList.remove('d-none');
    text.textContent = 'Saving...';

    // 🚀 continue submitting the form
    form.submit();
}
</script>


