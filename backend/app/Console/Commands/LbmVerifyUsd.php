<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
class LbmVerifyUsd extends Command {
 protected $signature='lbm:verify-usd {--preflight}';
 protected $description='Check USD-only data and MySQL constraints without retaining test rows';
 public function handle():int {
  if(DB::connection()->getDriverName()!=='mysql'||DB::connection()->getDatabaseName()!=='liquiditybymurshid'||config('database.connections.mysql.host')!=='127.0.0.1'||config('database.connections.mysql.username')==='root')return 1;
  $bad=false;foreach(['lbm_plans','lbm_subscriptions','lbm_courses','lbm_invoices','lbm_bot_offers'] as $t){$n=DB::table($t)->whereRaw("CAST(currency AS BINARY) <> CAST('USD' AS BINARY)")->count();if($n){$this->error($t.': '.$n.' existing non-USD records. No conversion or deletion performed.');$bad=true;}}
  if($bad)return 1;if($this->option('preflight')){$this->info('LBM_USD_PREFLIGHT_PASS');return 0;}
  foreach(['lbm_plans','lbm_subscriptions','lbm_courses','lbm_invoices','lbm_bot_offers'] as $t){if(!DB::table('information_schema.TABLE_CONSTRAINTS')->where('CONSTRAINT_SCHEMA',DB::connection()->getDatabaseName())->where('TABLE_NAME',$t)->where('CONSTRAINT_NAME',$t.'_usd_only')->where('CONSTRAINT_TYPE','CHECK')->where('ENFORCED','YES')->exists()){$this->error('Missing enforced constraint: '.$t);return 1;}}
  DB::beginTransaction();try{$row=['name'=>'Temporary USD verification','price'=>1,'currency'=>'USD','duration_days'=>30,'status'=>'active','created_at'=>now(),'updated_at'=>now()];DB::table('lbm_plans')->insert($row);$rejected=false;try{DB::table('lbm_plans')->insert(array_replace($row,['currency'=>'EUR']));}catch(QueryException $e){if((int)($e->errorInfo[1]??0)!==3819)throw $e;$rejected=true;}if(!$rejected)throw new \RuntimeException('MySQL accepted non-USD');}finally{DB::rollBack();}
  $this->info('LBM_USD_MYSQL_CONSTRAINTS_PASS');return 0;
 }
}
