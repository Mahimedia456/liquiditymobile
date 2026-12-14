<?php
namespace App\Services;
use App\Models\User;
use Carbon\CarbonImmutable as C;
use Illuminate\Support\Facades\DB;
final class LbmNotificationCampaigns {
 public const C='lbm_notification_campaigns', D='lbm_notification_deliveries';
 public const AUDIENCES=['individual','selected_users','ib_group','vip_group','selected_groups','all_ib_groups','all_vip_groups','all_groups','all_users','inactive_users','expiring_members'];
 public static function allowed(User $u):bool{return $u->canAdmin()&&($u->role==='super_admin'||in_array('communications',$u->lbm_permissions??[],true));}
 private static function scope(User $u,string $kind):bool{return $u->role==='super_admin'||in_array($kind,$u->lbm_permissions??[],true);}
 public static function assertScope(User $u,string $audience,array $ids):void{
  abort_unless(self::allowed($u),403,'Communications permission required.');
  $kinds=match($audience){'ib_group','all_ib_groups'=>['ib'],'vip_group','all_vip_groups','expiring_members'=>['vip'],'all_groups','inactive_users'=>['ib','vip'],default=>[]};
  if(in_array($audience,['ib_group','vip_group','selected_groups'],true)){
   $groups=DB::table('lbm_community_groups')->whereIn('id',$ids)->where('status','active')->get(['id','kind']);
   abort_unless($groups->count()===count($ids),422,'Select existing active groups.');
   foreach($groups as $g){abort_if($audience==='ib_group'&&$g->kind!=='ib'||$audience==='vip_group'&&$g->kind!=='vip',422,'Group type mismatch.');$kinds[]=$g->kind;}
  }
  foreach(array_unique($kinds) as $kind)abort_unless(self::scope($u,$kind),403,'Group permission required.');
 }
 public static function recipients(User $actor,string $audience,array $ids){
  self::assertScope($actor,$audience,$ids);
  $q=User::query()->where('role','customer')->where('status','active')->whereNotNull('email_verified_at');
  if(in_array($audience,['individual','selected_users'],true))$q->whereIn('id',$ids);
  elseif($audience==='inactive_users')$q->whereIn('id',DB::table('lbm_community_removals as r')->join('lbm_community_members as m','m.id','=','r.member_id')->join('lbm_community_groups as g','g.id','=','m.group_id')->where('r.status','pending')->where('m.status','active')->where('g.status','active')->whereColumn('r.expected_revision','m.revision')->select('m.customer_id'));
  elseif($audience==='expiring_members')$q->whereIn('id',DB::table('lbm_subscriptions')->where('currency','USD')->where('status','active')->where('starts_on','<=',today()->toDateString())->where('ends_on','>',today()->toDateString())->where('ends_on','<=',today()->addDays(7)->toDateString())->select('customer_id'))->whereNotIn('id',DB::table('lbm_subscriptions')->where('currency','USD')->where('status','active')->where('starts_on','<=',today()->addDays(7)->toDateString())->where('ends_on','>',today()->addDays(7)->toDateString())->select('customer_id'));
  elseif($audience!=='all_users'){
   $members=DB::table('lbm_community_members as m')->join('lbm_community_groups as g','g.id','=','m.group_id')->where('g.status','active')->where('m.status','active');
   if(in_array($audience,['ib_group','vip_group','selected_groups'],true))$members->whereIn('g.id',$ids);
   if(in_array($audience,['ib_group','all_ib_groups'],true))$members->where('g.kind','ib');
   if(in_array($audience,['vip_group','all_vip_groups'],true))$members->where('g.kind','vip');
   $members->where(function($w){$w->where(function($ib){$ib->where('g.kind','ib')->whereExists(function($s){$s->selectRaw('1')->from('lbm_ib_applications as a')->whereColumn('a.customer_id','m.customer_id')->where('a.status','approved');});})->orWhere(function($vip){$vip->where('g.kind','vip')->whereExists(function($s){$s->selectRaw('1')->from('lbm_subscriptions as s')->whereColumn('s.customer_id','m.customer_id')->where('s.status','active')->where('s.currency','USD')->where('s.starts_on','<=',today()->toDateString())->where('s.ends_on','>',today()->toDateString());});});});
   $q->whereIn('id',$members->select('m.customer_id'));
  }
  return $q;
 }
 public static function dispatch(int $id):void {
  DB::transaction(function()use($id){$c=DB::table(self::C)->where('id',$id)->lockForUpdate()->first();if(!$c||$c->status!=='scheduled'||C::parse($c->scheduled_at)->isFuture())return;
   $actor=User::find($c->actor_id);if(!$actor||!self::allowed($actor)){self::finish($id,'blocked',0);return;}
   $ids=json_decode($c->target_ids,true,512,JSON_THROW_ON_ERROR);$channels=json_decode($c->channels,true,512,JSON_THROW_ON_ERROR);
   try{$q=self::recipients($actor,$c->audience,$ids);}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){self::finish($id,'blocked',0);return;}
   $users=$q->orderBy('id')->limit(5001)->get();if($users->count()>5000){self::finish($id,'blocked_limit',0);return;}
   foreach($users as $u){$notification=null;foreach($channels as $channel){$v=['campaign_id'=>$id,'customer_id'=>$u->id,'channel'=>$channel,'created_at'=>now(),'updated_at'=>now()];
    if($channel==='in_app'){$v['notification_id']=DB::table('lbm_notifications')->insertGetId(['customer_id'=>$u->id,'title'=>$c->title,'body'=>$c->body,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);$notification=$v['notification_id'];$v['status']='available';}
    elseif($channel==='email'){$key='campaign:'.$id.':'.$u->id;LbmEmail::enqueue($u,(object)['subject'=>'{{title}}','body'=>'<h2>{{title}}</h2><p>{{message}}</p>'],['title'=>$c->title,'message'=>$c->body],'community_campaign',$key);$v['outbox_id']=DB::table('lbm_email_outbox')->where('dedupe_key',$key)->value('id');if(!$v['outbox_id'])throw new \RuntimeException('Email enqueue failed');$v['status']='queued';}
    else {$v['notification_id']=$notification;$v['status']=$notification?LbmPushOutbox::queue($notification,$u->id,$id):'pending_setup';}
    DB::table(self::D)->insert($v);
   }}self::finish($id,'processed',$users->count());
  },3);
 }
 private static function finish(int $id,string $status,int $count):void{DB::table(self::C)->where('id',$id)->update(['status'=>$status,'recipient_count'=>$count,'processed_at'=>now(),'updated_at'=>now()]);}
 public static function run(int $limit=10):void{foreach(DB::table(self::C)->where('status','scheduled')->where('scheduled_at','<=',now())->orderBy('scheduled_at')->orderBy('id')->limit($limit)->pluck('id') as $id)self::dispatch((int)$id);}
}
