<?php
namespace App\Console\Commands;
use App\Services\LbmGroupLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class LbmGroupLifecycleCommand extends Command {
 protected $signature='lbm:group-lifecycle {--apply : Process notices and access changes} {--production : Explicitly permit production processing}';
 protected $description='Review or process membership reminders and scheduled group removals; queues email only';
 public function handle():int {
  $local=app()->environment('local')&&config('database.default')==='mysql'&&in_array(DB::connection()->getConfig('host'),['localhost','127.0.0.1','::1'],true)&&DB::connection()->getDatabaseName()==='liquiditybymurshid';
  $live=app()->environment('production')&&$this->option('production');
  if(!$local&&!$live){$this->error('Local database or explicit production mode required.');return 1;}
  $this->line('PENDING_INACTIVITY_NOTICES='.DB::table('lbm_community_removals')->where('status','pending')->count());
  $this->line('ACTIVE_GROUP_ASSIGNMENTS='.DB::table('lbm_community_members')->where('status','active')->count());
  if(!$this->option('apply')){$this->info('LBM_GROUP_LIFECYCLE_READ_ONLY_PASS; no notices queued and no access changed.');return 0;}
  LbmGroupLifecycle::run();$this->info('LBM_GROUP_LIFECYCLE_APPLY_PASS; email queued only, not sent.');return 0;
 }
}
