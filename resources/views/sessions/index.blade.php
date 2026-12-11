@extends('layouts.app')
@section('title','WhatsApp Sessions')
@section('page-title','WhatsApp Sessions')
@section('content')
<div class="welcome-row"><div><h2>Kelola nomor WhatsApp</h2><p>Setiap sesi menyimpan kredensial secara terpisah pada volume Baileys.</p></div></div>
<section class="panel create-panel"><div class="panel-heading"><div><h3>Tambah sesi baru</h3><p>Buat koneksi WhatsApp dengan proses QR pairing.</p></div></div>
<form method="POST" action="{{ route('sessions.store') }}" class="inline-form">@csrf<label class="grow">Nama sesi<input name="name" maxlength="80" placeholder="Contoh: WhatsApp Customer Service" required></label><button class="button primary" type="submit">+ Buat sesi</button></form>
</section>
@if(session('session_qr.data'))
<section class="panel qr-panel"><div><span class="eyebrow">PAIRING WHATSAPP</span><h3>Pindai QR dari WhatsApp</h3><p>Buka WhatsApp di ponsel → Perangkat tertaut → Tautkan perangkat.</p><small>QR hanya ditampilkan sementara dan tidak disimpan ke database.</small></div><img src="{{ session('session_qr.data') }}" alt="QR pairing WhatsApp"></section>
@endif
<div class="session-grid">
@forelse($sessions as $item)
<article class="panel session-card"><div class="session-card-top"><span class="session-avatar large">WA</span><span class="status {{ $item->status }}">{{ str_replace('_',' ',$item->status) }}</span></div>
<h3>{{ $item->name }}</h3><p class="muted">{{ $item->phone ?: 'Nomor belum ditautkan' }}</p>
<div class="session-meta"><span>ID sesi</span><code>#{{ $item->id }}</code></div>
@if($item->last_connected_at)<div class="session-meta"><span>Terhubung terakhir</span><b>{{ $item->last_connected_at->format('d/m/Y H:i') }}</b></div>@endif
@if($item->last_error)<p class="inline-error">{{ $item->last_error }}</p>@endif
<div class="card-actions"><form method="POST" action="{{ route('sessions.connect',$item) }}">@csrf<button class="button secondary" type="submit">↻ Hubungkan / QR</button></form>
<form method="POST" action="{{ route('sessions.logout',$item) }}" onsubmit="return confirm('Putuskan sesi WhatsApp ini?')">@csrf<button class="button danger-ghost" type="submit">Putuskan</button></form></div>
</article>
@empty<div class="panel empty-state wide"><span>◉</span><b>Belum ada koneksi</b><p>Tambahkan sesi di atas untuk memulai.</p></div>@endforelse
</div>
@endsection