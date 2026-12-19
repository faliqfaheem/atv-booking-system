<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Staff Login · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:grid;place-items:center;min-height:100vh;background:var(--brand)">
<div class="card" style="width:100%;max-width:400px;margin:20px"><div class="card-body">
    <a href="{{ route('home') }}" class="logo" style="color:var(--brand);margin-bottom:16px"><span class="logo-mark" style="color:#fff">ATV</span> {{ config('app.name') }}</a>
    <h1 style="font-size:1.4rem">Staff login</h1>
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
