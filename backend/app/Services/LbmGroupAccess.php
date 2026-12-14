<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
final class LbmGroupAccess {
 public static function kind(string $kind):void{abort_unless(in_array($kind,['ib','vip'],true),404);}
 public static function admin(Request $r,string $kind):User{self::kind($kind);$u=$r->user();abort_unless($u&&$u->canAdmin()&&$u->currentAccessToken() instanceof PersonalAccessToken&&$u->tokenCan('admin:access')&&!$u->tokenCan('mobile:access')&&($u->role==='super_admin'||in_array($kind,$u->lbm_permissions??[],true)),403,'Group administration permission required.');return $u;}
 public static function customer(Request $r):User{$u=$r->user();abort_unless($u&&$u->role==='customer'&&$u->status==='active'&&$u->email_verified_at&&$u->currentAccessToken() instanceof PersonalAccessToken&&$u->tokenCan('mobile:access')&&!$u->tokenCan('admin:access'),403,'Verified customer required.');return $u;}
 public static function eligible(User $u,string $kind):bool{self::kind($kind);if($u->role!=='customer'||$u->status!=='active'||!$u->email_verified_at)return false;return $kind==='ib'?DB::table('lbm_ib_applications')->where('customer_id',$u->id)->where('status','approved')->exists():DB::table('lbm_subscriptions')->where('customer_id',$u->id)->where('currency','USD')->where('status','active')->where('starts_on','<=',today()->toDateString())->where('ends_on','>',today()->toDateString())->exists();}
 public static function visible(User $u,string $kind){return DB::table('lbm_community_groups as g')->join('lbm_community_members as m','m.group_id','=','g.id')->where('g.kind',$kind)->where('g.status','active')->where('m.customer_id',$u->id)->where('m.status','active')->select('g.id','g.kind','g.name','g.description','g.posting_mode');}
 public static function requireGroup(User $u,string $kind,int $id):object{abort_unless(self::eligible($u,$kind),404);$g=self::visible($u,$kind)->where('g.id',$id)->first();abort_unless($g,404);return $g;}
}
