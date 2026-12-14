<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
final class LbmCommunityAuditController extends Controller {
 public function index(Request $r){$u=$r->user();abort_unless($u&&$u->role==='super_admin'&&$u->status==='active'&&$u->currentAccessToken() instanceof PersonalAccessToken&&$u->tokenCan('admin:access')&&!$u->tokenCan('mobile:access'),403,'Super administrator required.');
 $v=$r->validate(['source'=>'nullable|in:group,lifecycle,campaign','page'=>'nullable|integer|min:1|max:100000']);$source=$v['source']??'group';
 $counts=[];foreach(['lbm_community_groups','lbm_community_members','lbm_community_removals','lbm_notification_campaigns'] as $table)$counts[$table]=DB::table($table)->selectRaw('status, COUNT(*) as total')->groupBy('status')->get();
 $q=match($source){'group'=>DB::table('lbm_community_events')->select('id','action as event','created_at'),'lifecycle'=>DB::table('lbm_community_lifecycle_events')->select('id','kind as event','created_at'),'campaign'=>DB::table('lbm_audit_events')->where('action','like','campaign.%')->select('id','action as event','created_at')};
 return response()->json(['counts'=>$counts,'events'=>$q->orderByDesc('id')->paginate(25),'as_of'=>now()->toIso8601String()])->header('Cache-Control','private, no-store');}
}
