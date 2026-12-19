<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Staff Login · {{ config('app.name') }}</title>
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<div class="card" style="width:100%;max-width:400px;margin:20px"><div class="card-body">
    <a href="{{ route('home') }}" class="logo" style="color:var(--ink);margin-bottom:20px">@include('partials.logo-mark') {{ config('app.name') }}</a>
    <h1 style="font-size:2rem">Staff login</h1>
    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" autocomplete="current-password" required>
        </div>
        <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label></div>
        <button class="btn btn-dark btn-block">Log in</button>
    </form>
</div></div>
</body>
</html>
