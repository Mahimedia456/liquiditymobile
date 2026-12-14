<?php
namespace App\Console\Commands;
use App\Services\LbmPushOutbox as O;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class LbmPushDispatch extends Command {
 protected $signature='lbm:push-dispatch {--apply : Send queued push alerts} {--production : Explicit production authorization} {--limit=20}';
 protected $description='Inspect push outbox or deliver bounded queued alerts';
 public function handle():int {
  $this->line('FCM_CONFIG_READY='.(O::ready()?'YES':'NO'));
  $this->line('PUSH_STATUS_COUNTS='.json_encode(DB::table(O::T)->selectRaw('status, count(*) as total')->groupBy('status')->get()));
  if(!$this->option('apply'))return 0;
  if(!app()->environment('production')||!$this->option('production')||!O::ready()){$this->error('Explicit production and valid private configuration required.');return 1;}
  O::run(max(1,min(50,(int)$this->option('limit'))));$this->info('LBM_PUSH_WORKER_RUN_COMPLETE; accepted is not device receipt.');return 0;
 }
}
