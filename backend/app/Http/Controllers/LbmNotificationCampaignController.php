<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\LbmNotificationCampaigns as N;
use Carbon\CarbonImmutable as C;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;
final class LbmNotificationCampaignController extends Controller {
 private function actor(Request $r):User{$u=$r->user();abort_unless($u&&N::allowed($u)&&$u->currentAccessToken() instanceof PersonalAccessToken&&$u->tokenCan('admin:access')&&!$u->tokenCan('mobile:access'),403,'Communications permission required.');return $u;}
 private function audience(Request $r):array{
  $v=$r->validate(['audience'=>['required',Rule::in(N::AUDIENCES)],'target_ids'=>'sometimes|array|max:500','target_ids.*'=>'required|integer|min:1|distinct']);$ids=array_map('intval',$v['target_ids']??[]);sort($ids);$a=$v['audience'];$count=count($ids);
  abort_unless(match($a){'individual','ib_group','vip_group'=>$count===1,'selected_users','selected_groups'=>$count>0,default=>$count===0},422,'Invalid recipient selection.');return [$a,$ids];
 }
 private function owned(User $u){$q=DB::table(N::C);if($u->role!=='super_admin')$q->where('actor_id',$u->id);return $q;}
 public function options(Request $r){$u=$this->actor($r);$v=$r->validate(['q'=>'nullable|string|max:120']);$search=trim($v['q']??'');$users=User::where('role','customer')->where('status','active')->whereNotNull('email_verified_at');$groups=DB::table('lbm_community_groups')->where('status','active');if($u->role!=='super_admin')$groups->whereIn('kind',array_values(array_intersect(['ib','vip'],$u->lbm_permissions??[])));if($search!==''){$term='%'.$search.'%';$users->where(fn($q)=>$q->where('name','like',$term)->orWhere('email','like',$term));$groups->where('name','like',$term);}return ['users'=>$users->orderBy('name')->orderBy('id')->limit(50)->get(['id','name','email']),'groups'=>$groups->orderBy('name')->limit(50)->get(['id','name','kind']),'push_ready'=>\App\Services\LbmPushOutbox::ready()];}
 public function preview(Request $r){$u=$this->actor($r);[$a,$ids]=$this->audience($r);$count=N::recipients($u,$a,$ids)->count();return ['recipient_count'=>$count,'limit'=>5000,'eligible'=>$count>0&&$count<=5000,'policy'=>'Active verified customers only; group eligibility checked at dispatch.'];}
 public function create(Request $r){$u=$this->actor($r);[$a,$ids]=$this->audience($r);$v=$r->validate(['request_key'=>'required|uuid','title'=>'required|string|max:160','body'=>'required|string|max:4000','channels'=>'required|array|min:1|max:3','channels.*'=>['required','distinct',Rule::in(['in_app','email','push'])],'scheduled_at'=>['nullable','date','regex:/T.*(?:Z|[+-]\d{2}:\d{2})$/']]);
  $channels=$v['channels'];sort($channels);abort_if(in_array('push',$channels,true)&&!in_array('in_app',$channels,true),422,'Push requires an in-app notification.');$title=trim($v['title']);$body=trim($v['body']);abort_if($title===''||$body==='',422,'Title and message required.');$when=isset($v['scheduled_at'])?C::parse($v['scheduled_at'])->setTimezone(config('app.timezone')):null;$fingerprint=hash('sha256',json_encode([$a,$ids,$channels,$title,$body,$when?->toIso8601String()],JSON_THROW_ON_ERROR));
  [$id,$created]=DB::transaction(function()use($u,$a,$ids,$v,$channels,$title,$body,$when,$fingerprint){$actor=User::whereKey($u->id)->lockForUpdate()->firstOrFail();abort_unless(N::allowed($actor),403);$old=DB::table(N::C)->where('actor_id',$u->id)->where('request_key',$v['request_key'])->first();if($old){abort_unless(hash_equals($old->payload_hash,$fingerprint),409,'Request key already used with a different payload.');return [(int)$old->id,false];}
   abort_if($when&&($when->lt(now()->subMinute())||$when->gt(now()->addDays(365))),422,'Scheduled time must be within the next year.');$count=N::recipients($actor,$a,$ids)->count();abort_unless($count>0&&$count<=5000,422,'Select between 1 and 5000 eligible recipients.');$id=DB::table(N::C)->insertGetId(['actor_id'=>$u->id,'request_key'=>$v['request_key'],'payload_hash'=>$fingerprint,'audience'=>$a,'target_ids'=>json_encode($ids),'channels'=>json_encode($channels),'title'=>$title,'body'=>$body,'scheduled_at'=>$when??now(),'status'=>'scheduled','created_at'=>now(),'updated_at'=>now()]);DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>'campaign.create.'.$id,'created_at'=>now(),'updated_at'=>now()]);return [$id,true];},3);
  // Immediate requests are queued locally, not sent over SMTP. Worker can safely retry if transaction fails.
  if(!$when||$when->lte(now()))N::dispatch($id);
  return response()->json($this->owned($u)->where('id',$id)->first(),$created?201:200);
 }
 public function index(Request $r){$u=$this->actor($r);return $this->owned($u)->orderByDesc('id')->paginate(25);}
 public function detail(Request $r,int $id){$u=$this->actor($r);$c=$this->owned($u)->where('id',$id)->first();abort_unless($c,404);$stats=DB::table(N::D.' as d')->leftJoin('lbm_email_outbox as e','e.id','=','d.outbox_id')->where('d.campaign_id',$id)->selectRaw("d.channel, CASE WHEN d.channel = 'email' THEN COALESCE(e.status,d.status) ELSE d.status END as delivery_status, COUNT(*) as total")->groupBy('d.channel','delivery_status')->get();return ['campaign'=>$c,'delivery_counts'=>$stats];}
 public function cancel(Request $r,int $id){$u=$this->actor($r);return DB::transaction(function()use($u,$id){$c=$this->owned($u)->where('id',$id)->lockForUpdate()->first();abort_unless($c,404);abort_unless($c->status==='scheduled',409,'Only an unprocessed campaign can be cancelled.');DB::table(N::C)->where('id',$id)->update(['status'=>'cancelled','updated_at'=>now()]);DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>'campaign.cancel.'.$id,'created_at'=>now(),'updated_at'=>now()]);return ['id'=>$id,'status'=>'cancelled'];});}
}
