<?php
namespace App\Http\Controllers;
use App\Services\LbmGroupAccess as Access;
use App\Services\LbmGroupLifecycle as Life;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class LbmGroupLifecycleController extends Controller {
 public function index(Request $r,string $kind,int $id){Access::admin($r,$kind);abort_unless(DB::table('lbm_community_groups')->where('id',$id)->where('kind',$kind)->exists(),404);$rows=DB::table('lbm_community_removals as r')->join('lbm_community_members as m','m.id','=','r.member_id')->where('m.group_id',$id)->select('r.*','m.customer_id','m.revision as member_revision')->orderByDesc('r.id')->paginate(25);return response()->json($rows)->header('Cache-Control','private, no-store');}
 public function events(Request $r,string $kind,int $id){Access::admin($r,$kind);abort_unless(DB::table('lbm_community_groups')->where('id',$id)->where('kind',$kind)->exists(),404);return response()->json(DB::table('lbm_community_lifecycle_events as e')->join('lbm_community_members as m','m.id','=','e.member_id')->where('m.group_id',$id)->select('e.*')->orderByDesc('e.id')->paginate(25))->header('Cache-Control','private, no-store');}
 public function change(Request $r,string $kind,int $id,int $customer){$a=Access::admin($r,$kind);$v=$r->validate(['action'=>'required|in:schedule,cancel,block_restore','expected_revision'=>'required|integer|min:1','reason'=>'required_if:action,schedule|nullable|string|min:3|max:1000']);$data=match($v['action']){'schedule'=>Life::schedule($a,$kind,$id,$customer,(int)$v['expected_revision'],$v['reason']),'cancel'=>Life::cancel($a,$kind,$id,$customer,(int)$v['expected_revision']),'block_restore'=>Life::blockRestore($a,$kind,$id,$customer,(int)$v['expected_revision'])};return response()->json($data,$v['action']==='schedule'?201:200)->header('Cache-Control','private, no-store');}
}
