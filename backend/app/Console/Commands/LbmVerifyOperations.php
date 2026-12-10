<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
class LbmVerifyOperations extends Command {
 protected $signature='lbm:verify-operations'; protected $description='Verify new tables in local MySQL using a rolled-back transaction';
 public function handle():int {
 if(DB::connection()->getDriverName()!=='mysql'||DB::selectOne('SELECT DATABASE() AS db')->db!=='liquiditybymurshid')return 1;
 $email='ops-'.Str::uuid().'@example.test';DB::beginTransaction();try{$u=new User(['name'=>'Verification','email'=>$email,'password'=>Str::random(32)]);$u->role='customer';$u->status='active';$u->lbm_permissions=[];$u->save();$base=['created_at'=>now(),'updated_at'=>now()];$plan=DB::table('lbm_plans')->insertGetId($base+['name'=>'Verification','price'=>100,'currency'=>'USD','duration_days'=>30,'status'=>'active']);$sub=DB::table('lbm_subscriptions')->insertGetId($base+['customer_id'=>$u->id,'plan_id'=>$plan,'price'=>100,'currency'=>'USD','starts_on'=>'2026-12-04','ends_on'=>'2027-01-03','status'=>'active']);$ib=DB::table('lbm_ib_applications')->insertGetId($base+['customer_id'=>$u->id,'reference'=>'VERIFY-'.Str::uuid(),'broker'=>'Verification','account_reference'=>'TEST','status'=>'pending']);DB::table('lbm_subscriptions')->where('id',$sub)->update(['status'=>'suspended']);DB::table('lbm_ib_applications')->where('id',$ib)->update(['status'=>'approved']);if(DB::table('lbm_subscriptions')->where('id',$sub)->value('status')!=='suspended'||DB::table('lbm_ib_applications')->where('id',$ib)->value('status')!=='approved')throw new \RuntimeException('Readback mismatch');}finally{DB::rollBack();}if(User::where('email',$email)->exists())return 1;$this->info('LBM_004_02_04_MYSQL_TRANSACTION_PASS');return 0;
 }
}
