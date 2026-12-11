<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class RustRelayClient{
 public function send(string $sessionId,string $to,string $message):array{
  $key=(string)config('services.rust_relay.key');
  if($key==='')throw new RuntimeException('RUST_RELAY_KEY belum dikonfigurasi.');
  return Http::baseUrl(rtrim((string)config('services.rust_relay.url'),'/'))->withHeaders(['x-relay-key'=>$key])->acceptJson()->asJson()->timeout((int)config('services.rust_relay.timeout',30))->post('/v1/messages/send',['session_id'=>$sessionId,'to'=>$to,'message'=>$message])->throw()->json()??[];
 }
}