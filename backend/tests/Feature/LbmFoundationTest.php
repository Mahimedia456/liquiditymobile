<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class LbmFoundationTest extends TestCase {
    use RefreshDatabase { refreshDatabase as private originalRefreshDatabase; }
    public function refreshDatabase():void { if(config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:') throw new \RuntimeException('Tests require isolated in-memory SQLite.'); $this->originalRefreshDatabase(); }
    private function user(string $role='super_admin',string $status='active'): User { $u=User::factory()->create(['password'=>'TestPassword123!']); $u->role=$role;$u->status=$status;$u->save();return $u; }
    public function test_health():void {$this->getJson('/api/v1/health')->assertOk()->assertJsonPath('checkpoint','LBM_004_01');}
    public function test_guest_cannot_access_dashboard():void {$this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();}
    public function test_customer_cannot_login():void {$u=$this->user('customer');$this->postJson('/api/v1/admin/login',['email'=>$u->email,'password'=>'TestPassword123!'])->assertUnprocessable();}
    public function test_suspended_admin_cannot_login():void {$u=$this->user('super_admin','suspended');$this->postJson('/api/v1/admin/login',['email'=>$u->email,'password'=>'TestPassword123!'])->assertUnprocessable();}
    public function test_admin_lifecycle():void {$u=$this->user();$this->user('customer');$t=$this->postJson('/api/v1/admin/login',['email'=>$u->email,'password'=>'TestPassword123!'])->assertOk()->json('token');$this->withToken($t)->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonPath('users',1);$this->withToken($t)->getJson('/api/v1/admin/me')->assertOk()->assertJsonPath('id',$u->id);$this->withToken($t)->postJson('/api/v1/admin/logout')->assertNoContent();$this->assertDatabaseMissing('personal_access_tokens',['tokenable_id'=>$u->id]);}
    public function test_customer_token_cannot_access_admin():void {$u=$this->user('customer');$t=$u->createToken('test',['admin:access'])->plainTextToken;$this->withToken($t)->getJson('/api/v1/admin/dashboard')->assertForbidden();}
    public function test_wrong_ability_denied():void {$u=$this->user();$t=$u->createToken('test',['mobile:access'])->plainTextToken;$this->withToken($t)->getJson('/api/v1/admin/dashboard')->assertForbidden();}
}
