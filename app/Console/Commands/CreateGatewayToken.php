<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
class CreateGatewayToken extends Command{
 protected $signature='gateway:token {email : Administrator email} {--name=integration : Token name}';
 protected $description='Create a personal access token for the Gateway API';
 public function handle():int{
  $user=User::where('email',$this->argument('email'))->first();
  if(!$user||!$user->is_admin){$this->error('Administrator user not found.');return self::FAILURE;}
  $token=$user->createToken((string)$this->option('name'));
  $this->info('Copy this token now. It will not be shown again:');$this->line($token->plainTextToken);return self::SUCCESS;
 }
}