<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\{LbmAlertEvents,LbmPushDevices,LbmPushOutbox};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
final class LbmPushOutboxTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void{if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required');$this->originalRefreshDatabase();}
 private function customer():User{$u=User::factory()->create(['email_verified_at'=>now()]);$u->role='customer';$u->status='active';$u->save();return $u;}
 public function test_event_dedupe_and_session_revocation():void{
  config(['services.lbm_push.enabled'=>true,'services.lbm_push.events'=>true]);$u=$this->customer();$s=$u->createToken('test',['mobile:access'])->accessToken;LbmPushDevices::register($u,$s,str_repeat('A',64));
  LbmAlertEvents::personal($u->id,'fixture','Fixture','Safe notice');LbmAlertEvents::personal($u->id,'fixture','Fixture','Safe notice');$this->assertDatabaseCount('lbm_alert_events',1);$this->assertDatabaseCount('lbm_notifications',1);$this->assertDatabaseCount('lbm_email_outbox',1);$this->assertDatabaseCount(LbmPushOutbox::T,1);
  $s->delete();LbmPushOutbox::run(10,function(){throw new \RuntimeException('Must not send');});$this->assertDatabaseHas(LbmPushOutbox::T,['status'=>'not_eligible']);
 }
 public function test_provider_acceptance_is_not_replayed():void{
  config(['services.lbm_push.enabled'=>true,'services.lbm_push.events'=>true]);$u=$this->customer();$s=$u->createToken('test',['mobile:access'])->accessToken;LbmPushDevices::register($u,$s,str_repeat('B',64));LbmAlertEvents::personal($u->id,'fixture','Fixture','Safe notice',false);$calls=0;$send=function($token,$id)use(&$calls){$calls++;return ['status'=>'accepted','http'=>200];};LbmPushOutbox::run(10,$send);LbmPushOutbox::run(10,$send);$this->assertSame(1,$calls);$this->assertDatabaseHas(LbmPushOutbox::T,['status'=>'accepted','attempts'=>1]);
 }
 public function test_unknown_send_never_retried():void{config(['services.lbm_push.enabled'=>true,'services.lbm_push.events'=>true]);$u=$this->customer();$s=$u->createToken('test',['mobile:access'])->accessToken;LbmPushDevices::register($u,$s,str_repeat('C',64));LbmAlertEvents::personal($u->id,'fixture','Fixture','Safe notice',false);$calls=0;$send=function()use(&$calls){$calls++;return ['status'=>'unknown','http'=>0];};LbmPushOutbox::run(10,$send);LbmPushOutbox::run(10,$send);$this->assertSame(1,$calls);$this->assertDatabaseHas(LbmPushOutbox::T,['status'=>'unknown']);}
}
