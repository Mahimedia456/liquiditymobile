<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Crypt,Log};
final class LbmPushOutbox {
 public const T='lbm_push_outbox';
 public static function enabled():bool{return (bool)config('services.lbm_push.enabled');}
 public static function ready():bool{$p=config('services.lbm_push.credential');return self::enabled()&&is_string($p)&&$p!==''&&is_file($p)&&!is_link($p)&&is_readable($p);}
 public static function queue(int $notification,int $customer,?int $campaign=null,string $scope='personal',?int $scopeId=null):string {
  if(!self::enabled())return 'pending_setup';
  $count=0;
  foreach(DB::table('lbm_push_devices')->where('customer_id',$customer)->pluck('id') as $id){$d=LbmPushDevices::eligible((int)$id);if(!$d)continue;
   DB::table(self::T)->insertOrIgnore(['notification_id'=>$notification,'customer_id'=>$customer,'device_id'=>$d->id,'token_hash'=>$d->token_hash,'campaign_id'=>$campaign,'scope'=>$scope,'scope_id'=>$scopeId,'status'=>'queued','attempts'=>0,'available_at'=>now(),'expires_at'=>now()->addMinutes(15),'created_at'=>now(),'updated_at'=>now()]);$count++;
  }return $count?'queued':'no_device';
 }
 private static function allowed(object $job):bool {
  $u=User::find($job->customer_id);if(!$u||$u->role!=='customer'||$u->status!=='active'||!$u->email_verified_at)return false;
  $n=DB::table('lbm_notifications')->where('id',$job->notification_id)->where('status','active')->where(fn($q)=>$q->whereNull('customer_id')->orWhere('customer_id',$u->id))->exists();if(!$n)return false;
  if($job->campaign_id){$c=DB::table(LbmNotificationCampaigns::C)->where('id',$job->campaign_id)->where('status','processed')->first();$actor=$c?User::find($c->actor_id):null;if(!$actor)return false;try{return LbmNotificationCampaigns::recipients($actor,$c->audience,json_decode($c->target_ids,true,512,JSON_THROW_ON_ERROR))->where('id',$u->id)->exists();}catch(\Symfony\Component\HttpKernel\Exception\HttpException){return false;}}
  if($job->scope==='signal'){$s=DB::table('lbm_signals')->where('id',$job->scope_id)->where('status','active')->first();return $s&&($s->access==='public'||($s->access==='vip'&&LbmGroupAccess::eligible($u,'vip')));}
  if(in_array($job->scope,['ib','vip'],true))return LbmGroupAccess::eligible($u,$job->scope)&&LbmGroupAccess::visible($u,$job->scope)->where('g.id',$job->scope_id)->exists();
  return $job->scope==='personal';
 }
 private static function aggregate(object $j):void {
  if(!$j->campaign_id)return;
  $states=DB::table(self::T)->where('campaign_id',$j->campaign_id)->where('customer_id',$j->customer_id)->pluck('status')->all();
  $status=in_array('queued',$states,true)||in_array('sending',$states,true)?'queued':(in_array('accepted',$states,true)?(count(array_unique($states))===1?'accepted':'partial_accepted'):(in_array('unknown',$states,true)?'unknown':'not_sent'));
  DB::table(LbmNotificationCampaigns::D)->where('campaign_id',$j->campaign_id)->where('customer_id',$j->customer_id)->where('channel','push')->update(['status'=>$status,'updated_at'=>now()]);
 }
 private static function finish(object $j,string $status,?int $http=null):void{DB::transaction(function()use($j,$status,$http){DB::table(self::T)->where('id',$j->id)->where('status','sending')->update(['status'=>$status,'http_status'=>$http,'updated_at'=>now()]);self::aggregate($j);});}
 public static function run(int $limit,?callable $send=null):void {
  if(!self::ready()&&!$send)throw new \RuntimeException('FCM not configured');
  $transport=$send?null:new LbmFcmTransport(config('services.lbm_push.credential'));
  // Interrupted sends are ambiguous, never blindly replay them.
  foreach(DB::table(self::T)->where('status','sending')->where('updated_at','<',now()->subMinutes(5))->limit(200)->get() as $stale)self::finish($stale,'unknown');
  foreach(DB::table(self::T)->where('status','queued')->where('available_at','<=',now())->orderBy('id')->limit($limit)->pluck('id') as $id){
   $j=DB::transaction(function()use($id){$j=DB::table(self::T)->where('id',$id)->where('status','queued')->where('available_at','<=',now())->lockForUpdate()->first();if(!$j)return null;DB::table(self::T)->where('id',$id)->update(['status'=>'sending','attempts'=>$j->attempts+1,'updated_at'=>now()]);$j->attempts++;return $j;},3);if(!$j)continue;
   try{
    if(\Carbon\Carbon::parse($j->expires_at)->lte(now())){self::finish($j,'expired');continue;}
    $d=LbmPushDevices::eligible((int)$j->device_id);
    if(!$d||(int)$d->customer_id!==(int)$j->customer_id||!hash_equals($d->token_hash,$j->token_hash)||!self::allowed($j)){self::finish($j,'not_eligible');continue;}
    $token=Crypt::decryptString($d->token_ciphertext);$r=$send?$send($token,(string)$j->notification_id):$transport->send($token,(string)$j->notification_id,false);$status=$r['status'];$http=$r['http'];
    if($status==='unregistered')DB::table('lbm_push_devices')->where('id',$d->id)->where('token_hash',$d->token_hash)->delete();
    // Only explicit throttling is retried; provider acceptance or ambiguous failures are never replayed.
    if($status==='retryable'&&$http===429&&$j->attempts<3){DB::table(self::T)->where('id',$j->id)->where('status','sending')->update(['status'=>'queued','available_at'=>now()->addMinutes(2*$j->attempts),'http_status'=>$http,'updated_at'=>now()]);continue;}
    self::finish($j,in_array($status,['accepted','unregistered','rejected'],true)?$status:($status==='retryable'&&$http===429?'rejected':'unknown'),$http);
   }catch(\Throwable){self::finish($j,'unknown');Log::warning('LBM push job requires review',['job_id'=>$j->id]);}
  }
 }
}
