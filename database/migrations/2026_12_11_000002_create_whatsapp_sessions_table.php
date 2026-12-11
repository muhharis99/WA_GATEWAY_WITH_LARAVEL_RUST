<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration{
 public function up():void{Schema::create('whatsapp_sessions',function(Blueprint $table):void{$table->id();$table->string('name',80);$table->uuid('session_key')->unique();$table->string('phone',24)->nullable();$table->string('status',24)->default('created')->index();$table->timestamp('last_connected_at')->nullable();$table->string('last_error',500)->nullable();$table->timestamps();});}
 public function down():void{Schema::dropIfExists('whatsapp_sessions');}
};