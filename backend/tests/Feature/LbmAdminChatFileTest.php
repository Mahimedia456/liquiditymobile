<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class LbmAdminChatFileTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void{if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required');$this->originalRefreshDatabase();}
 private function fixtureActor(string $role,array $perms=[]):array{$u=User::factory()->create(['email_verified_at'=>now()]);$u->role=$role;$u->status='active';$u->lbm_permissions=$perms;$u->save();return [$u,$u->createToken('fixture',[$role==='customer'?'mobile:access':'admin:access'])->plainTextToken];}
 private function asToken(string $t):self{$this->app['auth']->forgetGuards();return $this->withToken($t);}
 public function test_admin_attachment_scope_and_moderation():void{[, $admin]=$this->fixtureActor('staff',['vip']);[, $other]=$this->fixtureActor('staff',['ib']);[, $customer]=$this->fixtureActor('customer');$g=$this->asToken($admin)->postJson('/api/v1/community-groups/admin/vip',['name'=>'Fixture private group','description'=>'Fixture'])->assertCreated()->json('id');$chat='/api/v1/group-chat/vip/'.$g;$png='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a8l8AAAAASUVORK5CYII=';$m=$this->asToken($admin)->postJson($chat.'/messages',['client_id'=>(string)Str::uuid(),'body'=>'Fixture chart','attachment'=>$png])->assertCreated()->json('id');$url=$chat.'/messages/'.$m.'/admin-file';$this->asToken($admin)->getJson($url)->assertOk()->assertJsonPath('mime','image/png')->assertJsonPath('data',$png);$this->asToken($other)->getJson($url)->assertForbidden();$this->asToken($customer)->getJson($url)->assertForbidden();$this->asToken($admin)->postJson($chat.'/messages/'.$m.'/moderate',['action'=>'remove'])->assertOk();$this->asToken($admin)->getJson($url)->assertNotFound();$this->assertDatabaseCount('lbm_community_attachments',1);}
}
