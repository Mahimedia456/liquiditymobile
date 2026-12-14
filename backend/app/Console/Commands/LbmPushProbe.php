<?php
namespace App\Console\Commands;
use App\Services\{LbmFcmTransport,LbmPushDevices};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Crypt};
final class LbmPushProbe extends Command {
 protected $signature='lbm:push-probe {device : Registered device ID} {--credential= : Absolute private credential path} {--send : Explicitly deliver one generic test alert}';
 protected $description='Validate FCM for one currently eligible device; sends nothing unless --send is supplied';
 public function handle():int {
  $id=$this->argument('device');if(!ctype_digit((string)$id)||!($d=LbmPushDevices::eligible((int)$id))){$this->error('LBM_PUSH_DEVICE_NOT_ELIGIBLE');return 1;}
  $path=$this->option('credential');if(!is_string($path)||!is_file($path)||is_link($path)||!is_readable($path)){$this->error('LBM_PUSH_PRIVATE_CREDENTIAL_REQUIRED');return 1;}
  if($this->option('send')&&!$this->confirm('Send one generic test notification to this device?'))return 1;
  try{$transport=new LbmFcmTransport($path);$d=LbmPushDevices::eligible((int)$id);if(!$d){$this->error('LBM_PUSH_DEVICE_NOT_ELIGIBLE');return 1;}$result=$transport->send(Crypt::decryptString($d->token_ciphertext),'probe-'.bin2hex(random_bytes(8)),!$this->option('send'));}catch(\Throwable){$this->error('LBM_PUSH_PROBE_FAILED (check private credentials and FCM API)');return 1;}
  if($result['status']==='unregistered')DB::table('lbm_push_devices')->where('id',$d->id)->where('token_hash',$d->token_hash)->delete();
  $this->line('LBM_PUSH_PROBE status='.$result['status'].' http='.$result['http'].' code='.($result['provider_code']??'none'));
  return in_array($result['status'],['validated','accepted'],true)?0:1;
 }
}
