<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Staff Login · {{ config('app.name') }}</title>
    @include('partials.stylesheets', ['sheets' => ['admin/admin']])
</head>
<body class="login-page">
<main>
    <div class="card"><div class="card-body">
        <a href="{{ route('home') }}" class="logo">@include('partials.logo-mark') {{ config('app.name') }}</a>
        <h1>Staff login</h1>
        @if (config('atv.demo_admin.enabled'))
            <p class="demo-note">Just looking around? Use the read-only demo login:<br>
                email <strong class="mono">{{ config('atv.demo_admin.email') }}</strong>, password <strong class="mono">{{ config('atv.demo_admin.password') }}</strong></p>
        @endif
        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <x-form.field name="email" label="Email" type="email" autocomplete="username" required autofocus />
            <x-form.field name="password" label="Password" type="password" autocomplete="current-password" required />
            <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label></div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
    </div></div>
</main>
</body>
</html>
