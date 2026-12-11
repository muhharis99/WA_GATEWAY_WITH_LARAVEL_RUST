<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\WhatsAppSession;
use App\Services\BaileysClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;
class SessionController extends Controller{
 public function index():JsonResponse{return response()->json(['data'=>WhatsAppSession::latest()->get()]);}
 public function store(Request $request,BaileysClient $baileys):JsonResponse{
  $data=$request->validate(['name'=>['required','string','max:80']]);
  $session=WhatsAppSession::create(['name'=>$data['name'],'session_key'=>(string)Str::uuid(),'status'=>'created']);
  try{$connection=$baileys->connect($session->session_key);$this->sync($session,$connection);return response()->json(['data'=>$session->fresh(),'connection'=>$connection],201);}
  catch(Throwable $e){$session->update(['status'=>'error','last_error'=>Str::limit($e->getMessage(),500)]);return response()->json(['message'=>'Baileys service unavailable.'],502);}
 }
 public function connect(WhatsAppSession $whatsAppSession,BaileysClient $baileys):JsonResponse{
  try{$result=$baileys->connect($whatsAppSession->session_key);$this->sync($whatsAppSession,$result);return response()->json(['data'=>$whatsAppSession->fresh(),'connection'=>$result]);}
  catch(Throwable $e){return response()->json(['message'=>'Unable to connect session.'],502);}
 }
 public function logout(WhatsAppSession $whatsAppSession,BaileysClient $baileys):JsonResponse{
  try{$result=$baileys->logout($whatsAppSession->session_key);$whatsAppSession->update(['status'=>'logged_out','phone'=>null,'last_connected_at'=>null]);return response()->json(['data'=>$whatsAppSession->fresh(),'result'=>$result]);}
  catch(Throwable $e){return response()->json(['message'=>'Unable to logout session.'],502);}
 }
 private function sync(WhatsAppSession $session,array $result):void{
  $status=data_get($result,'data.status',data_get($result,'status','connecting'));$phone=data_get($result,'data.phone',data_get($result,'phone'));
  $session->update(['status'=>$status,'phone'=>$phone?:$session->phone,'last_connected_at'=>$status==='connected'?now():$session->last_connected_at,'last_error'=>null]);
 }
}