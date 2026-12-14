<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login &middot; Jaziah Customs Brokerage</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/jaziah-theme.css') }}">
</head>
<body class="login-page">
<main class="login-box">
    <div class="login-brand-art" role="img" aria-label="Jaziah Customs Brokerage"></div>
    <div class="login-content">
        <a class="small muted" href="{{ route('site.home') }}">&larr; Back to website</a>
        <h1>Shipment Management</h1>
        <div class="sub">Operations, customs releasing, finance and monitoring</div>
        @include('partials.flash')
        <form method="post" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label>Email</label>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field" style="margin-top:14px">
                <label>Password</label>
                <input name="password" type="password" required autocomplete="current-password">
            </div>
            <label style="display:flex;gap:8px;margin:15px 0">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
            <button class="btn btn-primary" style="width:100%">Sign in</button>
        </form>
    </div>
</main>
</body>
</html>
