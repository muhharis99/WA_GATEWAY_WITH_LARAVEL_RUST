<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Dashboard') · {{ config('app.name') }}</title><link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body><div class="app-shell">
<aside class="sidebar">
<a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">W</span><span>WA <b>GATEWAY</b><small>CONTROL CENTER</small></span></a>
<div class="nav-label">MENU UTAMA</div><nav class="nav-menu">
<a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>▦</span> Overview</a>
<a class="{{ request()->routeIs('sessions.*') ? 'active' : '' }}" href="{{ route('sessions.index') }}"><span>◉</span> WhatsApp Sessions</a>
<a class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><span>↗</span> Kirim Pesan</a>
</nav>
<div class="sidebar-bottom"><div class="system-state"><i></i><span>Admin workspace</span></div>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">↪ Keluar</button></form></div>
</aside>
<main class="main-area"><header class="topbar">
<div><span class="eyebrow">WHATSAPP AUTOMATION PLATFORM</span><h1>@yield('page-title','Overview')</h1></div>
<div class="top-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span><span><b>{{ auth()->user()->name }}</b><small>Administrator</small></span></div>
</header>
<section class="page-content">
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert error">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
@yield('content')
</section>
<footer class="footer">WA Gateway · Laravel / Rust / Baileys <span>Self-hosted messaging infrastructure</span></footer>
</main></div></body></html>