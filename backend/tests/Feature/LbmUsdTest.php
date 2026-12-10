<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class LbmUsdTest extends TestCase {
 use RefreshDatabase {refreshDatabase as private originalRefreshDatabase;}
 public function refreshDatabase():void {if(config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Isolated SQLite required.');$this->originalRefreshDatabase();}
 public function test_non_usd_pricing_rejected():void {
  $admin=User::factory()->create();$admin->role='super_admin';$admin->status='active';$admin->lbm_permissions=[];$admin->save();$this->withToken($admin->createToken('test',['admin:access'])->plainTextToken);
  $customer=User::factory()->create();$customer->role='customer';$customer->status='active';$customer->save();
  $rows=['operations/plans'=>['name'=>'USD plan','price'=>'19.00','duration_days'=>30], 'commerce/courses'=>['title'=>'USD course','level'=>'beginner','price'=>'15.00'], 'commerce/invoices'=>['customer_id'=>$customer->id,'description'=>'USD fees','subtotal_minor'=>1900,'discount_minor'=>0,'due_on'=>'2027-01-01'], 'services/bot_offers'=>['title'=>'USD bot','description'=>'Test','price'=>'12.00','duration_days'=>30]];
  foreach($rows as $url=>$row){$url='/api/v1/admin/'.$url;$this->postJson($url,$row+['currency'=>'PKR'])->assertUnprocessable()->assertJsonValidationErrors('currency');$this->postJson($url,$row+['currency'=>'EUR'])->assertUnprocessable()->assertJsonValidationErrors('currency');$this->postJson($url,$row+['currency'=>'USD'])->assertCreated();}
 }
}
