<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 private const TABLES=['lbm_plans','lbm_subscriptions','lbm_courses','lbm_invoices','lbm_bot_offers'];
 private function has(string $t):bool {return DB::table('information_schema.TABLE_CONSTRAINTS')->where('CONSTRAINT_SCHEMA',DB::connection()->getDatabaseName())->where('TABLE_NAME',$t)->where('CONSTRAINT_NAME',$t.'_usd_only')->where('CONSTRAINT_TYPE','CHECK')->exists();}
 private function target():bool {
  $c=DB::connection();$name=$c->getDatabaseName();$host=$c->getConfig('host');$user=$c->getConfig('username');
  return in_array($c->getDriverName(),['mysql','mariadb'],true)&&(($name==='liquiditybymurshid'&&$host==='127.0.0.1'&&$user!=='root')||($name==='liquiditybymurshid-3530323766a6'&&$host==='sdb-61.hosting.stackcp.net'&&$user==='liquiditybymurshiduser'&&app()->environment('production')));
 }
 public function up():void {
  if(DB::connection()->getDriverName()==='sqlite')return;
  if(!$this->target())throw new RuntimeException('Expected dedicated LBM database');
  foreach(self::TABLES as $t)if(DB::table($t)->whereRaw("CAST(currency AS BINARY) <> CAST('USD' AS BINARY)")->exists())throw new RuntimeException('Non-USD records in '.$t.'; no conversion attempted');
  foreach(self::TABLES as $t)if(!$this->has($t))DB::statement("ALTER TABLE `$t` ADD CONSTRAINT `{$t}_usd_only` CHECK (CAST(currency AS BINARY) = CAST('USD' AS BINARY))");
 }
 public function down():void {if(DB::connection()->getDriverName()==='sqlite')return;if(!$this->target())throw new RuntimeException('Unexpected database');$drop=str_contains(strtolower(DB::selectOne('SELECT VERSION() AS v')->v),'mariadb')?'DROP CONSTRAINT':'DROP CHECK';foreach(self::TABLES as $t)if($this->has($t))DB::statement("ALTER TABLE `$t` $drop `{$t}_usd_only`");}
};
