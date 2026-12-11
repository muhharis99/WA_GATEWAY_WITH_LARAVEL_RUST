@extends('layouts.app')
@section('title','Kirim Pesan')
@section('page-title','Kirim Pesan')
@section('content')
<div class="welcome-row"><div><h2>Kirim pesan WhatsApp</h2><p>Kirim pesan teks melalui sesi yang sudah terhubung.</p></div></div>
<section class="panel composer"><div class="panel-heading"><div><h3>Pesan baru</h3><p>Pastikan nomor tujuan benar dan penerima menyetujui pesan.</p></div></div>
@if($sessions->where('status','connected')->isEmpty())<div class="alert error">Belum ada sesi yang terhubung. Hubungkan nomor WhatsApp terlebih dahulu.</div>@else
<form method="POST" action="{{ route('messages.store') }}" class="form-stack">@csrf
<label>Gunakan sesi<select name="session_id" required>@foreach($sessions->where('status','connected') as $item)<option value="{{ $item->id }}">{{ $item->name }} — {{ $item->phone }}</option>@endforeach</select></label>
<label>Nomor tujuan<input name="to" placeholder="08xxxxxxxxxx atau 628xxxxxxxxxx" maxlength="24" required></label>
<label>Isi pesan<textarea name="message" rows="5" maxlength="4096" placeholder="Tulis pesan Anda..." required></textarea></label>
<div class="form-end"><small>Maksimal 4.096 karakter · Nomor 08 dinormalisasi menjadi kode negara Indonesia.</small><button class="button primary" type="submit">Kirim pesan <span>↗</span></button></div>
</form>@endif
</section>
<section class="panel history-panel"><div class="panel-heading"><div><h3>Riwayat pengiriman</h3><p>Catatan pesan terbaru</p></div></div>
<div class="table-wrap"><table><thead><tr><th>WAKTU</th><th>SESI</th><th>PENERIMA</th><th>PESAN</th><th>STATUS</th></tr></thead><tbody>
@forelse($messages as $item)<tr><td>{{ $item->created_at->format('d/m/Y H:i') }}</td><td>{{ $item->session?->name }}</td><td>{{ $item->recipient }}</td><td class="message-cell">{{ \Illuminate\Support\Str::limit($item->message,90) }}</td><td><span class="status {{ $item->status }}">{{ $item->status }}</span></td></tr>
@empty<tr><td colspan="5" class="empty-cell">Belum ada pesan yang dikirim.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $messages->links() }}</div>
</section>
@endsection