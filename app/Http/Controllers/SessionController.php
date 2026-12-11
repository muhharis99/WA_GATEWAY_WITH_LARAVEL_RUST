<?php
namespace App\Http\Controllers;
use App\Models\WhatsAppSession;
use App\Services\BaileysClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;
class SessionController extends Controller{
 public function store(Request $request,BaileysClient $baileys):RedirectResponse{
  $data=$request->validate(['name'=>['required','string','max:80']]);
  $session=WhatsAppSession::create(['name'=>$data['name'],'session_key'=>(string)Str::uuid(),'status'=>'created']);
  try{$result=$baileys->connect($session->session_key);$this->sync($session,$result);$this->flashQr($request,$session,$result);return redirect()->route('sessions.index')->with('success','Sesi dibuat. Pindai QR untuk menautkan WhatsApp.');}
  catch(Throwable $e){$session->update(['status'=>'error','last_error'=>Str::limit($e->getMessage(),500)]);return redirect()->route('sessions.index')->with('error','Sesi tersimpan, tetapi service Baileys tidak dapat dihubungi.');}
 }
 public function connect(Request $request,WhatsAppSession $whatsAppSession,BaileysClient $baileys):RedirectResponse{
  try{$result=$baileys->connect($whatsAppSession->session_key);$this->sync($whatsAppSession,$result);$this->flashQr($request,$whatsAppSession,$result);return redirect()->route('sessions.index')->with('success','Permintaan koneksi dikirim. Pindai QR bila ditampilkan.');}
  catch(Throwable $e){$whatsAppSession->update(['status'=>'error','last_error'=>Str::limit($e->getMessage(),500)]);return redirect()->route('sessions.index')->with('error','Gagal menghubungi service Baileys. Periksa log service.');}
 }
 public function logout(WhatsAppSession $whatsAppSession,BaileysClient $baileys):RedirectResponse{
  try{$baileys->logout($whatsAppSession->session_key);$whatsAppSession->update(['status'=>'logged_out','phone'=>null,'last_connected_at'=>null]);return redirect()->route('sessions.index')->with('success','Sesi WhatsApp telah diputus.');}
  catch(Throwable $e){return redirect()->route('sessions.index')->with('error','Gagal memutus sesi. Periksa log service.');}
 }
 private function sync(WhatsAppSession $session,array $result):void{
  $status=data_get($result,'data.status',data_get($result,'status','connecting'));$phone=data_get($result,'data.phone',data_get($result,'phone'));
  $session->update(['status'=>$status,'phone'=>$phone?:$session->phone,'last_connected_at'=>$status==='connected'?now():$session->last_connected_at,'last_error'=>null]);
 }
 private function flashQr(Request $request,WhatsAppSession $session,array $result):void{
  $qr=data_get($result,'data.qr',data_get($result,'qr'));if(is_string($qr)&&$qr!=='')$request->session()->flash('session_qr',['id'=>$session->id,'data'=>$qr]);
 }
}