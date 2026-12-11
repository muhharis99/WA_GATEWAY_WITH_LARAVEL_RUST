<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class WhatsAppSession extends Model{
 protected $fillable=['name','session_key','phone','status','last_connected_at','last_error'];
 protected function casts():array{return ['last_connected_at'=>'datetime'];}
 public function messages():HasMany{return $this->hasMany(MessageLog::class,'session_id');}
}