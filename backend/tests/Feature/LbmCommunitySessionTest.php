<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class LbmCommunitySessionTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void{if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated testing SQLite required');$this->originalRefreshDatabase();}
 private function account(string $role,string $status='active',array $perms=[]):User{$u=User::factory()->create(['password'=>'FixtureOnly123!']);$u->role=$role;$u->status=$status;$u->lbm_permissions=$perms;$u->save();return $u;}
 private function login(User $u):string{return $this->postJson('/api/v1/session/login',['email'=>$u->email,'password'=>'FixtureOnly123!','role'=>'super_admin'])->assertOk()->assertJsonPath('user.role',$u->role)->json('token');}
 public function test_customer_cannot_access_admin():void{$u=$this->account('customer');$t=$this->login($u);$this->withToken($t)->getJson('/api/v1/session/me')->assertOk()->assertJsonPath('role','customer');$this->withToken($t)->getJson('/api/v1/session/admin/dashboard')->assertForbidden();$this->withToken($t)->getJson('/api/v1/admin/me')->assertForbidden();}
 public function test_staff_scope_and_dashboard():void{$u=$this->account('staff','active',['users','vip','ib','communications']);$this->account('customer');$t=$this->login($u);$this->withToken($t)->getJson('/api/v1/session/admin/dashboard')->assertOk()->assertJsonPath('users',1);$this->withToken($t)->getJson('/api/v1/me')->assertForbidden();$this->withToken($t)->postJson('/api/v1/session/logout')->assertNoContent();$this->assertDatabaseCount('personal_access_tokens',0);}
 public function test_staff_without_permission_cannot_view_dashboard():void{$u=$this->account('staff');$this->withToken($this->login($u))->getJson('/api/v1/session/admin/dashboard')->assertForbidden();}
 public function test_wrong_scope_and_suspended_account_are_denied():void{$u=$this->account('customer');$t=$u->createToken('bad',['admin:access'])->plainTextToken;$this->withToken($t)->getJson('/api/v1/session/me')->assertForbidden();$u->status='suspended';$u->save();$this->postJson('/api/v1/session/login',['email'=>$u->email,'password'=>'FixtureOnly123!'])->assertUnprocessable();}
 public function test_guest_is_denied():void{$this->getJson('/api/v1/session/admin/dashboard')->assertUnauthorized();}
}
