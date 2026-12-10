<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\LbmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class LbmEmailCenterTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void{if(config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required.');$this->originalRefreshDatabase();}
 private function actor(string $role):User{$u=User::factory()->create();$u->role=$role;$u->status='active';$u->email_verified_at=now();$u->save();return $u;}
 public function test_guest_and_staff_denied():void{$this->getJson('/api/v1/admin/email-center')->assertUnauthorized();$this->withToken($this->actor('staff')->createToken('test',['admin:access'])->plainTextToken)->getJson('/api/v1/admin/email-center')->assertForbidden();}
 public function test_safe_html():void{$html=LbmEmail::clean('<p onclick="alert(1)" style="color:#333;background-image:url(https://example.org)">Hello</p><script>alert(1)</script><img src="https://example.org">');$this->assertStringContainsString('Hello',$html);foreach(['onclick','<script','<img','url('] as $bad)$this->assertStringNotContainsString($bad,$html);}
 public function test_queue_selected_and_deduplication():void{$a=$this->actor('super_admin');$c=$this->actor('customer');$id=DB::table('lbm_email_templates')->insertGetId(['title'=>'Manual','subject'=>'Notice','body'=>'<p>Hello {{customer_name}}</p>','status'=>'active','created_at'=>now(),'updated_at'=>now()]);$this->withToken($a->createToken('test',['admin:access'])->plainTextToken);$payload=['template_id'=>$id,'recipient_ids'=>[$c->id],'mode'=>'selected','request_id'=>(string)Str::uuid()];$this->postJson('/api/v1/admin/email-center/queue',$payload)->assertStatus(202);$this->postJson('/api/v1/admin/email-center/queue',$payload)->assertStatus(202);$this->assertDatabaseCount('lbm_email_outbox',1);$this->assertDatabaseHas('lbm_email_outbox',['recipient_id'=>$c->id,'status'=>'queued']);}
 public function test_registration_queues_customer_and_admin():void{$a=$this->actor('super_admin');$this->postJson('/api/v1/register',['name'=>'New Customer','email'=>'new@example.test','password'=>'TestingPassword123!','password_confirmation'=>'TestingPassword123!'])->assertCreated();$this->assertDatabaseHas('lbm_email_outbox',['recipient'=>$a->email,'kind'=>'registration_admin']);$this->assertDatabaseHas('lbm_email_outbox',['recipient'=>'new@example.test','kind'=>'registration_customer']);}
}
