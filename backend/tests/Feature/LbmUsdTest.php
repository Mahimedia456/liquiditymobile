<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class LbmUsdTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void {if(config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required.');$this->originalRefreshDatabase();}
 public function test_non_usd_pricing_rejected():void {
  $admin=User::factory()->create();$admin->role='super_admin';$admin->status='active';$admin->lbm_permissions=[];$admin->save();$this->withToken($admin->createToken('test',['admin:access'])->plainTextToken);
  $customer=User::factory()->create();$customer->role='customer';$customer->status='active';$customer->save();
  $rows=['commerce/courses'=>['title'=>'USD course','level'=>'beginner','price'=>'15.00'], 'commerce/invoices'=>['customer_id'=>$customer->id,'description'=>'USD fees','subtotal_minor'=>1900,'discount_minor'=>0,'due_on'=>'2027-01-01'], 'services/bot_offers'=>['title'=>'USD bot','description'=>'Test','price'=>'12.00','duration_days'=>30]];
  foreach($rows as $url=>$row){$url='/api/v1/admin/'.$url;$this->postJson($url,$row+['currency'=>'PKR'])->assertUnprocessable()->assertJsonValidationErrors('currency');$this->postJson($url,$row+['currency'=>'EUR'])->assertUnprocessable()->assertJsonValidationErrors('currency');$this->postJson($url,$row+['currency'=>'USD'])->assertCreated();}
  // VIP creation is prohibited regardless of currency. Existing plan updates validate USD and fixed price.
  $plan=['name'=>'VIP Monthly','price'=>'99.00','duration_days'=>30];
  $url='/api/v1/admin/operations/plans';
  $before=DB::table('lbm_plans')->count();
  foreach(['PKR','EUR','USD'] as $currency){$this->postJson($url,$plan+['currency'=>$currency])->assertUnprocessable();}
  $this->assertDatabaseCount('lbm_plans',$before);
  $id=DB::table('lbm_plans')->where('name','VIP Monthly')->where('status','active')->value('id');
  if(!$id){$id=DB::table('lbm_plans')->insertGetId($plan+['currency'=>'USD','status'=>'active','created_at'=>now(),'updated_at'=>now()]);}
  foreach(['PKR','EUR'] as $currency){$this->putJson($url.'/'.$id,$plan+['currency'=>$currency])->assertUnprocessable()->assertJsonValidationErrors('currency');}
  $this->putJson($url.'/'.$id,array_replace($plan,['currency'=>'USD','price'=>'100.00']))->assertUnprocessable();
  $this->putJson($url.'/'.$id,$plan+['currency'=>'USD'])->assertOk();
  $this->assertDatabaseHas('lbm_plans',['id'=>$id,'name'=>'VIP Monthly','price'=>99,'currency'=>'USD','duration_days'=>30,'status'=>'active']);
 }
}
