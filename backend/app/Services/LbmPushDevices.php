<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Crypt};
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Http\Request;
final class LbmPushDevices {
 public static function authorize(Request $r):array {
  $u=$r->user();$s=$u?->currentAccessToken();
  abort_unless($u&&$u->role==='customer'&&$u->status==='active'&&$u->email_verified_at&&$s instanceof PersonalAccessToken&&in_array('mobile:access',$s->abilities??[],true)&&!in_array('admin:access',$s->abilities??[],true)&&(!$s->expires_at||$s->expires_at->isFuture()),403,'Verified customer session required.');
  return [$u,$s];
 }
 public static function register(User $u,PersonalAccessToken $s,string $token,bool $refresh=false):void {
  DB::transaction(function()use($u,$s,$token,$refresh){
   $fresh=User::whereKey($u->id)->lockForUpdate()->first();$session=PersonalAccessToken::whereKey($s->id)->lockForUpdate()->first();
   abort_unless($fresh&&$fresh->role==='customer'&&$fresh->status==='active'&&$fresh->email_verified_at&&$session&&$session->tokenable_id==$u->id&&$session->tokenable_type===$u->getMorphClass()&&(!$session->expires_at||$session->expires_at->isFuture())&&in_array('mobile:access',$session->abilities??[],true)&&!in_array('admin:access',$session->abilities??[],true),403);
   $hash=hash('sha256',$token);$q=DB::table('lbm_push_devices')->where('session_id',$s->id);$current=$q->lockForUpdate()->first();
   if($refresh&&!$current)return; // Never re-enable a disabled session on background refresh.
   if($refresh&&DB::table('lbm_push_devices')->where('token_hash',$hash)->where('session_id','!=',$s->id)->exists())return;
   if(!$refresh)DB::table('lbm_push_devices')->where('token_hash',$hash)->where('session_id','!=',$s->id)->delete();
   $values=['customer_id'=>$u->id,'token_hash'=>$hash,'token_ciphertext'=>Crypt::encryptString($token),'updated_at'=>now()];
   if($current)$q->update($values);else DB::table('lbm_push_devices')->insert($values+['session_id'=>$s->id,'created_at'=>now()]);
  },3);
 }
 public static function eligible(int $id):?object {
  $d=DB::table('lbm_push_devices as d')->join('users as u','u.id','=','d.customer_id')->join('personal_access_tokens as s','s.id','=','d.session_id')->where('d.id',$id)->where('u.status','active')->where('u.role','customer')->whereNotNull('u.email_verified_at')->whereColumn('s.tokenable_id','u.id')->where('s.tokenable_type',(new User)->getMorphClass())->where(fn($q)=>$q->whereNull('s.expires_at')->orWhere('s.expires_at','>',now()))->first(['d.*','s.abilities']);
  if(!$d)return null;$abilities=json_decode($d->abilities??'[]',true);return is_array($abilities)&&in_array('mobile:access',$abilities,true)&&!in_array('admin:access',$abilities,true)?$d:null;
 }
}
