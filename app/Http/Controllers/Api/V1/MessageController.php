<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\MessageLog;
use App\Models\WhatsAppSession;
use App\Services\RustRelayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;
class MessageController extends Controller{
 public function index():JsonResponse{return response()->json(['data'=>MessageLog::with('session')->latest()->paginate(30)]);}
 public function store(Request $request,RustRelayClient $relay):JsonResponse{
  $data=$request->validate(['session_id'=>['required','integer','exists:whatsapp_sessions,id'],'to'=>['required','string','max:24'],'message'=>['required','string','max:4096']]);
  $session=WhatsAppSession::findOrFail($data['session_id']);
  $log=MessageLog::create(['session_id'=>$session->id,'recipient'=>$data['to'],'message'=>$data['message'],'status'=>'queued','created_by'=>$request->user()->id]);
  try{$result=$relay->send($session->session_key,$data['to'],$data['message']);$log->update(['status'=>'sent','provider_message_id'=>data_get($result,'data.message_id',data_get($result,'message_id')),'sent_at'=>now()]);return response()->json(['data'=>$log->fresh(),'provider'=>$result],201);}
  catch(Throwable $e){$log->update(['status'=>'failed','error_message'=>Str::limit($e->getMessage(),500)]);return response()->json(['message'=>'Message could not be sent.','data'=>$log->fresh()],502);}
 }
}