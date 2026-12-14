<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
final class LbmCommunityFinalTest extends TestCase {
 use RefreshDatabase { refreshDatabase as private originalRefreshDatabase; }
 public function refreshDatabase():void{if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required');$this->originalRefreshDatabase();}
 private function actorToken(string $role,array $abilities):string{$u=User::factory()->create(['email_verified_at'=>now()]);$u->role=$role;$u->status='active';$u->lbm_permissions=['users','ib','vip','communications'];$u->save();return $u->createToken('final-fixture',$abilities)->plainTextToken;}
 public function test_community_audit_requires_super_admin():void{$url='/api/v1/community-audit';$this->getJson($url)->assertUnauthorized();foreach([['customer',['mobile:access']],['staff',['admin:access']],['super_admin',['mobile:access']]] as [$role,$abilities]){$this->app['auth']->forgetGuards();$this->withToken($this->actorToken($role,$abilities))->getJson($url)->assertForbidden();}$this->app['auth']->forgetGuards();$t=$this->actorToken('super_admin',['admin:access']);foreach(['group','lifecycle','campaign'] as $source){$this->app['auth']->forgetGuards();$this->withToken($t)->getJson($url.'?source='.$source)->assertOk()->assertJsonStructure(['counts','events'=>['data'],'as_of']);}}
}
