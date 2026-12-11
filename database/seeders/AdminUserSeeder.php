<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
class AdminUserSeeder extends Seeder{
 public function run():void{
  $password=env('ADMIN_PASSWORD');
  if(!is_string($password)||strlen($password)<12){$this->command?->warn('ADMIN_PASSWORD is unset or shorter than 12 characters; administrator was not created.');return;}
  User::updateOrCreate(['email'=>env('ADMIN_EMAIL','admin@example.com')],['name'=>env('ADMIN_NAME','Administrator'),'password'=>$password,'is_admin'=>true]);
  $this->command?->info('Administrator account has been created or updated.');
 }
}