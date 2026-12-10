<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Mail};
use App\Models\User;
class LbmSendOutbox extends Command {
 protected $signature='lbm:mail-outbox {--limit=20}';protected $description='Send queued LBM emails using configured SMTP, one attempt per claim';
 public function handle():int {
  if(config('mail.default')!=='smtp'){$this->error('SMTP is not configured. Queue remains untouched.');return 1;}
  $limit=max(1,min(50,(int)$this->option('limit')));$sent=0;$failed=0;
  foreach(DB::table('lbm_email_outbox')->where('status','queued')->orderBy('id')->limit($limit)->get() as $row){
   if(!DB::table('lbm_email_outbox')->where('id',$row->id)->where('status','queued')->update(['status'=>'sending','updated_at'=>now()]))continue;
   $u=User::find($row->recipient_id);if(!$u||$u->status!=='active'||$u->email!==$row->recipient||($row->kind==='manual'&&($u->role!=='customer'||!$u->email_verified_at))||(in_array($row->kind,['test','registration_admin'],true)&&$u->role!=='super_admin')||str_ends_with(strtolower($row->recipient),'.test')){DB::table('lbm_email_outbox')->where('id',$row->id)->update(['status'=>'cancelled','failure'=>'Recipient no longer eligible or demo address','updated_at'=>now()]);continue;}
   try{Mail::html($row->html,fn($m)=>$m->to($row->recipient)->subject($row->subject));}catch(\Throwable $e){DB::table('lbm_email_outbox')->where('id',$row->id)->update(['status'=>'failed','failure'=>'SMTP send failed; review server configuration','updated_at'=>now()]);$failed++;continue;}
   DB::table('lbm_email_outbox')->where('id',$row->id)->update(['status'=>'sent','sent_at'=>now(),'updated_at'=>now()]);$sent++;
  }
  $this->info('SMTP accepted: '.$sent.'; failed: '.$failed.'. Sending rows after interruption require manual review.');return $failed?1:0;
 }
}
