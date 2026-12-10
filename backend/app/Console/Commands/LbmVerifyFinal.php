<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class LbmVerifyFinal extends Command {
 protected $signature='lbm:verify-final'; protected $description='Verify native MySQL settings and report tables without retaining test records';
 public function handle():int{if(DB::connection()->getDriverName()!=='mysql'||DB::selectOne('SELECT DATABASE() AS db')->db!=='liquiditybymurshid')return 1;$key='verify_'.Str::uuid();DB::beginTransaction();try{DB::table('lbm_system_settings')->insert(['key'=>$key,'value'=>'test','created_at'=>now(),'updated_at'=>now()]);if(DB::table('lbm_system_settings')->where('key',$key)->value('value')!=='test')throw new \RuntimeException('Settings readback failed');foreach(['users','lbm_subscriptions','lbm_ib_applications','lbm_enrollments','lbm_support_tickets','lbm_invoices','lbm_payments','lbm_audit_events'] as $t)DB::table($t)->count();}finally{DB::rollBack();}if(DB::table('lbm_system_settings')->where('key',$key)->exists())return 1;$this->info('LBM_004_11_12_MYSQL_TRANSACTION_PASS');return 0;}
}
