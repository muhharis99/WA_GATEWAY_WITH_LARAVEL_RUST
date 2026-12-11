@extends('layouts.app')
@section('title','Overview')
@section('page-title','Overview')
@section('content')
<div class="welcome-row"><div><h2>Ringkasan gateway</h2><p>Pantau sesi WhatsApp dan aktivitas pesan dari satu tempat.</p></div><a class="button primary" href="{{ route('sessions.index') }}">Kelola sesi <span>→</span></a></div>
<div class="stats-grid">
<article class="stat-card"><span class="stat-icon green">◉</span><small>Total sesi</small><strong>{{ number_format($sessionCount) }}</strong><em>Nomor terdaftar</em></article>
<article class="stat-card"><span class="stat-icon blue">●</span><small>Sesi terhubung</small><strong>{{ number_format($connectedCount) }}</strong><em>Status terakhir tercatat</em></article>
<article class="stat-card"><span class="stat-icon purple">↗</span><small>Total pesan</small><strong>{{ number_format($messageCount) }}</strong><em>Riwayat pengiriman</em></article>
<article class="stat-card"><span class="stat-icon amber">✓</span><small>Pesan terkirim</small><strong>{{ number_format($sentCount) }}</strong><em>Berstatus berhasil</em></article>
</div>
<div class="content-grid">
<section class="panel"><div class="panel-heading"><div><h3>WhatsApp Sessions</h3><p>Status koneksi terbaru</p></div><a href="{{ route('sessions.index') }}">Lihat semua →</a></div>
@forelse($sessions as $item)
<div class="list-row"><span class="session-avatar">WA</span><div class="row-main"><b>{{ $item->name }}</b><small>{{ $item->phone ?: 'Nomor belum ditautkan' }}</small></div><span class="status {{ $item->status }}">{{ str_replace('_',' ',$item->status) }}</span></div>
@empty<div class="empty-state"><span>◉</span><b>Belum ada sesi WhatsApp</b><p>Buat sesi pertama lalu pindai QR dari ponsel.</p><a href="{{ route('sessions.index') }}">Buat sesi sekarang</a></div>@endforelse
</section>
<section class="panel"><div class="panel-heading"><div><h3>Aktivitas pesan</h3><p>Pengiriman terakhir</p></div><a href="{{ route('messages.index') }}">Lihat riwayat →</a></div>
@forelse($messages as $item)
<div class="list-row"><span class="message-avatar">↗</span><div class="row-main"><b>{{ $item->recipient }}</b><small>{{ $item->session?->name }} · {{ $item->created_at->format('d M H:i') }}</small></div><span class="status {{ $item->status }}">{{ $item->status }}</span></div>
@empty<div class="empty-state"><span>↗</span><b>Belum ada aktivitas</b><p>Pesan yang dikirim akan tercatat di sini.</p></div>@endforelse
</section></div>
<div class="notice"><b>Catatan operasional</b><span>Pastikan setiap penerima telah memberikan persetujuan untuk menerima pesan. Hindari pengiriman massal yang tidak diminta.</span></div>
@endsection