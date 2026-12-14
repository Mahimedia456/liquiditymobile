<?php
namespace App\Console\Commands;
use App\Services\LbmNotificationCampaigns as N;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class LbmNotificationCampaignCommand extends Command {
 protected $signature='lbm:notification-campaigns {--apply : Process due campaigns, queue email only} {--production : Explicitly permit production processing} {--limit=10}';
 protected $description='Inspect or process scheduled in-app and email notification campaigns';
 public function handle():int {
  $local=app()->environment('local')&&config('database.default')==='mysql'&&in_array(DB::connection()->getConfig('host'),['localhost','127.0.0.1','::1'],true)&&DB::connection()->getDatabaseName()==='liquiditybymurshid';
  if(!$local&&!(app()->environment('production')&&$this->option('production'))){$this->error('Local database or explicit production mode required.');return 1;}
  $this->line('DUE_CAMPAIGNS='.DB::table(N::C)->where('status','scheduled')->where('scheduled_at','<=',now())->count());
  if(!$this->option('apply')){$this->info('LBM_NOTIFICATION_CAMPAIGNS_READ_ONLY_PASS');return 0;}
  N::run(max(1,min(20,(int)$this->option('limit'))));$this->info('LBM_NOTIFICATION_CAMPAIGNS_APPLY_PASS; SMTP not invoked; push queued when configured.');return 0;
 }
}
