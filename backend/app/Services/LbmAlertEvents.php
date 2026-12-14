<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class LbmAlertEvents {
 public static function enabled():bool{return (bool)config('services.lbm_push.events');}
 public static function personal(int $id,string $key,string $title,string $body,bool $email=true,string $scope='personal',?int $scopeId=null):void {
  if(!self::enabled())return;
  $u=User::whereKey($id)->where('role','customer')->where('status','active')->whereNotNull('email_verified_at')->first();if(!$u)return;
  DB::transaction(function()use($u,$key,$title,$body,$email,$scope,$scopeId){$key=hash('sha256',$key.':'.$u->id);$event=DB::table('lbm_alert_events')->insertOrIgnore(['event_key'=>$key,'customer_id'=>$u->id,'created_at'=>now(),'updated_at'=>now()]);if(!$event)return;
   $n=DB::table('lbm_notifications')->insertGetId(['customer_id'=>$u->id,'title'=>$title,'body'=>$body,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);DB::table('lbm_alert_events')->where('event_key',$key)->update(['notification_id'=>$n,'updated_at'=>now()]);LbmPushOutbox::queue($n,$u->id,null,$scope,$scopeId);
   if($email)LbmEmail::enqueue($u,(object)['subject'=>'{{title}}','body'=>'<p>{{message}}</p>'],['title'=>$title,'message'=>$body],'app_alert','alert:'.$key);
  },3);
 }
 public static function signal(int $id):void {
  if(!self::enabled())return;$s=DB::table('lbm_signals')->where('id',$id)->where('status','active')->first();if(!$s)return;
  // No market values or signal details in persistent notification history or email.
  $key='signal:'.$id.':'.Str::uuid();User::where('role','customer')->where('status','active')->whereNotNull('email_verified_at')->chunkById(100,function($users)use($s,$key,$id){foreach($users as $u)if($s->access==='public'||($s->access==='vip'&&LbmGroupAccess::eligible($u,'vip')))self::personal($u->id,$key,'Trading signal update','Open the app to view the latest available signal.',false,'signal',$id);});
 }
 public static function chat(int $group,int $message,int $author,string $kind):void {
  if(!self::enabled())return;DB::table('lbm_community_members')->where('group_id',$group)->where('status','active')->where('customer_id','!=',$author)->orderBy('id')->chunkById(100,function($rows)use($group,$message,$kind){foreach($rows as $m){$u=User::find($m->customer_id);if($u&&LbmGroupAccess::eligible($u,$kind))self::personal($u->id,'chat:'.$message,'New community message','Open the app to view your community conversation.',false,$kind,$group);}});
 }
 public static function subscription(int $id,string $action):void {
  if(!self::enabled())return;$s=DB::table('lbm_subscriptions')->where('id',$id)->first();if(!$s)return;
  $title=match($action){'renew'=>'VIP membership renewed','create','activate'=>'VIP membership update','cancel'=>'VIP membership cancelled','suspend'=>'VIP membership suspended',default=>'VIP membership update'};
  self::personal($s->customer_id,'subscription:'.$id.':'.$action.':'.Str::uuid(),$title,'Your membership status or period has changed. Open the app for current dates and access.');
 }
 public static function commerce(string $kind,int $id,string $status):void {
  if(!self::enabled()||!in_array($kind,['invoices','payments'],true))return;
  $r=DB::table('lbm_'.$kind)->where('id',$id)->first();if(!$r)return;$i=$kind==='invoices'?$r:DB::table('lbm_invoices')->where('id',$r->invoice_id)->first();if(!$i)return;
  if(!in_array($status,['issued','void','posted','reversed'],true))return;
  $title=match($status){'issued'=>'Invoice issued','void'=>'Invoice voided','posted'=>'Payment recorded','reversed'=>'Payment reversed'};self::personal($i->customer_id,$kind.':'.$id.':'.$status,$title,'Open your account to review the latest billing update.');
 }
}
