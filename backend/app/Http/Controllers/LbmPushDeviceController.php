<?php
namespace App\Http\Controllers;
use App\Services\LbmPushDevices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class LbmPushDeviceController extends Controller {
 public function status(Request $r){[$u,$s]=LbmPushDevices::authorize($r);$id=DB::table('lbm_push_devices')->where('customer_id',$u->id)->where('session_id',$s->id)->value('id');return response()->json(['enabled'=>$id!==null,'device_id'=>$id?(int)$id:null])->header('Cache-Control','no-store');}
 public function register(Request $r){[$u,$s]=LbmPushDevices::authorize($r);$v=$r->validate(['token'=>['required','string','min:20','max:4096','regex:/^[A-Za-z0-9:_\-]+$/D']]);LbmPushDevices::register($u,$s,$v['token'],$r->isMethod('PATCH'));return $this->status($r);}
 public function remove(Request $r){[$u,$s]=LbmPushDevices::authorize($r);DB::table('lbm_push_devices')->where('customer_id',$u->id)->where('session_id',$s->id)->delete();return response()->noContent();}
}
