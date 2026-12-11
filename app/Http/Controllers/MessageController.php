<?php
namespace App\Http\Controllers;
use App\Models\MessageLog;
use App\Models\WhatsAppSession;
use App\Services\RustRelayClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;
class MessageController extends Controller{
 public function store(Request $request,RustRelayClient $relay):RedirectResponse{
  $data=$request->validate(['session_id'=>['required','integer','exists:whatsapp_sessions,id'],'to'=>['required','string','max:24'],'message'=>['required','string','max:4096']]);
  $session=WhatsAppSession::findOrFail($data['session_id']);
  $log=MessageLog::create(['session_id'=>$session->id,'recipient'=>$data['to'],'message'=>$data['message'],'status'=>'queued','created_by'=>$request->user()->id]);
  try{$result=$relay->send($session->session_key,$data['to'],$data['message']);$log->update(['status'=>'sent','provider_message_id'=>data_get($result,'data.message_id',data_get($result,'message_id')),'sent_at'=>now(),'error_message'=>null]);return redirect()->route('messages.index')->with('success','Pesan berhasil dikirim.');}
  catch(Throwable $e){$log->update(['status'=>'failed','error_message'=>Str::limit($e->getMessage(),500)]);return redirect()->route('messages.index')->with('error','Pesan gagal dikirim. Periksa koneksi sesi dan service relay.');}
 }
}