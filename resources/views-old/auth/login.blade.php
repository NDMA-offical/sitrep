@extends('layouts.auth')

@section('title', __('Log in'))

@section('content')
<div class="auth-container">
    <div class="auth-left">
        <div class="row">

            <div class="col-2"></div>
            <div class="col-10">
    
                <img src="{{ asset('/mazer/static/images/logo/logo.webp') }}" alt="Logo" class="logo">
                <h1>NDMA Sitrep Portal</h1>
                <!-- <p>Stay informed. Stay prepared.</p>
                <p>Your trusted platform for accurate monsoon updates and reports.</p> -->
            </div>
        </div>
    </div>

    <div class="auth-right">
        <div class="login-card">
            <h2>Login to Your Account</h2>

            @if ($errors->any())
                <div class="alert alert-danger text-start">
                    @foreach ($errors->all() as $error)
                        <p class="mb-1">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="form-group position-relative has-icon-left mb-3">
                    <input type="text" name="email" placeholder="User Name" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    <div class="form-control-icon">
                        <i class="bi bi-envelope"></i>
                    </div>
                </div>

                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="password" name="password" placeholder="Password" class="form-control @error('password') is-invalid @enderror" required>
                    <div class="form-control-icon">
                        <i class="bi bi-lock"></i>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">SIGN IN</button>
            </form>
        </div>
    </div>
</div>
@endsection
