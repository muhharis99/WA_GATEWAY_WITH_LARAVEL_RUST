<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · WA Gateway</title><link rel="stylesheet" href="{{ asset('assets/app.css') }}"></head>
<body class="login-page"><div class="login-card">
<a class="brand login-brand" href="#"><span class="brand-mark">W</span><span>WA <b>GATEWAY</b><small>CONTROL CENTER</small></span></a>
<p class="eyebrow">SECURE ADMIN ACCESS</p><h1>Selamat datang.</h1><p class="muted">Masuk untuk mengelola koneksi WhatsApp dan pengiriman pesan.</p>
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('login.submit') }}" class="form-stack">@csrf
<label>Email administrator<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<label class="remember"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
<button class="button primary full" type="submit">Masuk ke Dashboard <span>→</span></button>
</form><div class="login-foot">Akses terbatas untuk administrator yang terdaftar.</div>
</div></body></html>