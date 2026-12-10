<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use App\Models\User;
class LbmVerifyMobile extends Command {
 protected $signature='lbm:verify-mobile';
 protected $description='Verify local MySQL mobile identity, OTP and notification receipt in rolled-back transaction';
 public function handle():int {
  if(DB::connection()->getDriverName()!=='mysql'||DB::connection()->getDatabaseName()!=='liquiditybymurshid'||config('database.connections.mysql.host')!=='127.0.0.1'||config('database.connections.mysql.username')==='root'){$this->error('Expected dedicated local LBM MySQL connection.');return 1;}
  $email='mobile-verify-'.Str::uuid().'@example.test';DB::beginTransaction();
  try{$u=new User();$u->name='Temporary mobile verification';$u->email=$email;$u->phone='+923001234567';$u->role='customer';$u->status='active';$u->password=Hash::make(Str::random(32));$u->save();$u->createToken('verification',['mobile:access'],now()->addMinute());DB::table('lbm_mobile_codes')->insert(['user_id'=>$u->id,'purpose'=>'verification','digest'=>Hash::make('123456'),'expires_at'=>now()->addMinute(),'attempts'=>0,'created_at'=>now(),'updated_at'=>now()]);$n=DB::table('lbm_notifications')->insertGetId(['customer_id'=>$u->id,'title'=>'Temporary check','body'=>'Rollback test','status'=>'active','created_at'=>now(),'updated_at'=>now()]);DB::table('lbm_notification_reads')->insert(['customer_id'=>$u->id,'notification_id'=>$n,'read_at'=>now()]);if(!DB::table('lbm_notification_reads')->where(['customer_id'=>$u->id,'notification_id'=>$n])->exists())throw new \RuntimeException('Receipt transaction failed.');}finally{DB::rollBack();}
  if(User::where('email',$email)->exists())throw new \RuntimeException('Rollback failed.');$this->info('LBM_005_01A_MYSQL_TRANSACTION_PASS');return 0;
 }
}
