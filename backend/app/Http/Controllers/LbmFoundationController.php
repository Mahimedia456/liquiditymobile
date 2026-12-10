<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class LbmFoundationController extends Controller {
    private function identity(User $u): array { return ['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'role'=>$u->role,'permissions'=>$u->role==='super_admin'?['users','vip','ib','academy','media','finance','market','communications','support']:($u->lbm_permissions??[])]; }
    private function audit(User $u,string $action): void { DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>$action,'created_at'=>now(),'updated_at'=>now()]); }
    public function login(Request $r) {
        $v=$r->validate(['email'=>'required|email|max:254','password'=>'required|string|max:128']);
        $u=User::where('email',strtolower(trim($v['email'])))->first();
        if (!$u || !Hash::check($v['password'],$u->password) || !$u->canAdmin()) throw ValidationException::withMessages(['email'=>['Invalid administrator credentials.']]);
        return DB::transaction(function() use($u){ $u->tokens()->where('expires_at','<=',now())->delete(); $expires=now()->addHours(8); $token=$u->createToken('lbm-admin',['admin:access'],$expires); $this->audit($u,'admin.login'); return response()->json(['token'=>$token->plainTextToken,'expires_at'=>$expires->toISOString(),'user'=>$this->identity($u)])->header('Cache-Control','no-store'); });
    }
    public function me(Request $r) { return $this->identity($r->user()); }
    public function logout(Request $r) { DB::transaction(function() use($r){ $this->audit($r->user(),'admin.logout'); $r->user()->currentAccessToken()->delete(); }); return response()->noContent(); }
    public function dashboard() {
        return ['users'=>User::where('role','customer')->count(),'active_users'=>User::where('role','customer')->where('status','active')->count(),'suspended_users'=>User::where('role','customer')->where('status','suspended')->count(),'administrators'=>User::where('role','super_admin')->count(),'activity'=>DB::table('lbm_audit_events')->leftJoin('users','users.id','=','lbm_audit_events.user_id')->select('lbm_audit_events.id','lbm_audit_events.action','lbm_audit_events.created_at','users.name')->orderByDesc('lbm_audit_events.id')->limit(10)->get(),'as_of'=>now()->toISOString()];
    }
}
