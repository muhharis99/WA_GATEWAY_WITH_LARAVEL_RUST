<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration{
 public function up():void{Schema::create('message_logs',function(Blueprint $table):void{$table->id();$table->foreignId('session_id')->constrained('whatsapp_sessions')->cascadeOnDelete();$table->string('recipient',24);$table->text('message');$table->string('status',20)->default('queued')->index();$table->string('provider_message_id')->nullable();$table->string('error_message',500)->nullable();$table->timestamp('sent_at')->nullable();$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();$table->index(['session_id','created_at']);});}
 public function down():void{Schema::dropIfExists('message_logs');}
};