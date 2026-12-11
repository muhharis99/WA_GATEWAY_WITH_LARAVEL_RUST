<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MessageLog extends Model{
 protected $fillable=['session_id','recipient','message','status','provider_message_id','error_message','sent_at','created_by'];
 protected function casts():array{return ['sent_at'=>'datetime'];}
 public function session():BelongsTo{return $this->belongsTo(WhatsAppSession::class,'session_id');}
 public function user():BelongsTo{return $this->belongsTo(User::class,'created_by');}
}