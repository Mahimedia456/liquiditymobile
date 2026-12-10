<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class LbmLocalAdmin extends Command {
 protected $signature='lbm:local-admin'; protected $description='Provision the requested local development super administrator';
 public function handle():int {
 if(!app()->environment('local')||DB::connection()->getDriverName()!=='mysql'||DB::selectOne('SELECT DATABASE() AS db')->db!=='liquiditybymurshid'||!in_array(config('database.connections.mysql.host'),['127.0.0.1','localhost'],true)){$this->error('Local LBM MySQL only.');return 1;}
 $email='admin@liquiditybymurshid.com';$old=User::where('email',$email)->first();if($old&&$old->role!=='super_admin'){$this->error('Email belongs to a non-admin account. No changes.');return 1;}
 if(!$this->confirm('Create or reset this local-only super admin: '.$email.'? Weak development passwords must never be used on LAN or production.',false))return 1;
 $pw=(string)$this->secret('Local development password');$confirm=(string)$this->secret('Confirm password');if(strlen($pw)<8||strlen($pw)>72||$pw!==$confirm){$this->error('Invalid password or confirmation.');return 1;}
 DB::transaction(function()use($email,$pw){$u=User::where('email',$email)->lockForUpdate()->first();if($u&&$u->role!=='super_admin')throw new \RuntimeException('Account conflict.');$u??=new User(['name'=>'Local Administrator','email'=>$email]);$u->password=Hash::make($pw);$u->role='super_admin';$u->status='active';$u->email_verified_at=now();$u->save();$u->tokens()->delete();DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>'admin.local_provision','created_at'=>now(),'updated_at'=>now()]);});
 $u=User::where('email',$email)->firstOrFail();if(!$u->canAdmin()||!Hash::check($pw,$u->password))return 1;$this->info('LBM_LOCAL_ADMIN_MYSQL_PASS: '.$email);return 0;
 }
}
