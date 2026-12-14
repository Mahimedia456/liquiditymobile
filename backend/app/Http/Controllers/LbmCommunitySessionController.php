<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
class LbmCommunitySessionController extends Controller {
    private function identity(User $u): array {
        return $u->only(['id','name','email','phone','role','status','email_verified_at']) + ['permissions'=>$u->role==='super_admin'?['users','vip','ib','communications']:($u->lbm_permissions??[])];
    }
    private function audit(User $u,string $action): void { DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>$action,'created_at'=>now(),'updated_at'=>now()]); }
    public function login(Request $r) {
        $v=$r->validate(['email'=>'required|email|max:190','password'=>'required|string|max:128','device'=>'nullable|string|max:100']);
        $u=User::where('email',strtolower(trim($v['email'])))->first();
        if(!$u||strlen($v['password'])>72||!Hash::check($v['password'],$u->password)||$u->status!=='active'||!in_array($u->role,['customer','staff','super_admin'],true)) throw ValidationException::withMessages(['email'=>'Invalid credentials or inactive account.']);
        return DB::transaction(function()use($u,$v){
            $fresh=User::whereKey($u->id)->lockForUpdate()->firstOrFail();
            abort_unless($fresh->status==='active'&&$fresh->role===$u->role&&hash_equals($u->password,$fresh->password),403,'Account changed. Sign in again.');
            $admin=$fresh->canAdmin();
            abort_unless($admin||$fresh->role==='customer',403);
            $fresh->tokens()->where('expires_at','<=',now())->delete();
            $token=$fresh->createToken($v['device']??'LBM mobile',[$admin?'admin:access':'mobile:access'],$admin?now()->addHours(8):now()->addDays(7));
            $this->audit($fresh,$admin?'community.admin.login':'community.customer.login');
            return response()->json(['user'=>$this->identity($fresh),'token'=>$token->plainTextToken])->header('Cache-Control','no-store');
        });
    }
    private function authorized(Request $r): User {
        $u=$r->user();
        abort_unless($u&&$u->status==='active'&&$u->currentAccessToken() instanceof PersonalAccessToken,403,'Active personal access token required.');
        $abilities=$u->currentAccessToken()->abilities;
        abort_unless(($u->role==='customer'&&in_array('mobile:access',$abilities,true)&&!in_array('admin:access',$abilities,true))||($u->canAdmin()&&in_array('admin:access',$abilities,true)&&!in_array('mobile:access',$abilities,true)),403,'Account permission changed. Sign in again.');
        return $u;
    }
    public function me(Request $r){return response()->json($this->identity($this->authorized($r)))->header('Cache-Control','no-store');}
    public function logout(Request $r){$u=$this->authorized($r);DB::transaction(function()use($u){$u->currentAccessToken()->delete();$this->audit($u,'community.logout');});return response()->noContent();}
    public function dashboard(Request $r){$u=$this->authorized($r);abort_unless($u->canAdmin()&&($u->role==='super_admin'||in_array('users',$u->lbm_permissions??[],true)),403);return response()->json(['users'=>User::where('role','customer')->count(),'active_users'=>User::where('role','customer')->where('status','active')->count(),'suspended_users'=>User::where('role','customer')->where('status','suspended')->count()])->header('Cache-Control','no-store');}
}
