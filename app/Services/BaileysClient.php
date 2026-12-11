<?php
namespace App\Services;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class BaileysClient{
 private function request():PendingRequest{
  $key=(string)config('services.baileys.key');
  if($key==='')throw new RuntimeException('BAILEYS_API_KEY belum dikonfigurasi.');
  return Http::baseUrl(rtrim((string)config('services.baileys.url'),'/'))->withHeaders(['x-internal-api-key'=>$key])->acceptJson()->asJson()->timeout((int)config('services.baileys.timeout',20));
 }
 public function connect(string $id):array{return $this->request()->post('/v1/sessions/'.rawurlencode($id).'/connect')->throw()->json()??[];}
 public function status(string $id):array{return $this->request()->get('/v1/sessions/'.rawurlencode($id))->throw()->json()??[];}
 public function logout(string $id):array{return $this->request()->post('/v1/sessions/'.rawurlencode($id).'/logout')->throw()->json()??[];}
}