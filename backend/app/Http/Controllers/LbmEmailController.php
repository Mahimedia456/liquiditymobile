<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\LbmEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class LbmEmailController extends Controller {
 private function gate(Request $r):void{abort_unless($r->user()->role==='super_admin',403);}
 public function index(Request $r){$this->gate($r);return ['templates'=>DB::table('lbm_email_templates')->orderBy('id')->get(),'customers'=>User::where('role','customer')->where('status','active')->whereNotNull('email_verified_at')->orderBy('name')->limit(500)->get(['id','name','email']),'history'=>DB::table('lbm_email_outbox')->orderByDesc('id')->limit(100)->get(['id','recipient','subject','kind','status','failure','created_at','sent_at']),'mailer'=>config('mail.default')];}
 public function preview(Request $r){$this->gate($r);$v=$r->validate(['subject'=>'required|string|max:190','body'=>'required|string|max:20000']);[$subject,$html]=LbmEmail::render((object)$v,['customer_name'=>'Sample Customer','customer_email'=>'sample@example.test','code'=>'123456']);return compact('subject','html');}
 public function queue(Request $r){$this->gate($r);$v=$r->validate(['template_id'=>'required|integer','recipient_ids'=>'array|max:100','recipient_ids.*'=>'integer|distinct','mode'=>'required|in:selected,test','request_id'=>'required|uuid']);$t=DB::table('lbm_email_templates')->where('id',$v['template_id'])->where('status','active')->first();abort_unless($t,422,'Choose an active template.');abort_if(in_array($t->event_key,['verification_code','reset_code'],true)||str_contains($t->body,'{{code}}')||str_contains($t->subject,'{{code}}'),422,'Security code templates cannot be manually sent.');abort_if($v['mode']==='selected'&&$t->event_key!==null,422,'Automatic templates cannot be manually sent to customers.');
  $ids=$v['recipient_ids']??[];$recipients=$v['mode']==='test'?collect([$r->user()]):User::whereIn('id',$ids)->where('role','customer')->where('status','active')->whereNotNull('email_verified_at')->get();abort_unless($recipients->count()>0&&($v['mode']==='test'||$recipients->count()===count($ids)),422,'Choose eligible verified customers.');
  DB::transaction(function()use($r,$recipients,$t,$v){foreach($recipients as $u)LbmEmail::enqueue($u,$t,['customer_name'=>$u->name,'customer_email'=>$u->email],$v['mode']==='test'?'test':'manual',$v['request_id'].':'.$u->id);DB::table('lbm_audit_events')->insert(['user_id'=>$r->user()->id,'action'=>'email.queue.'.$t->id,'created_at'=>now(),'updated_at'=>now()]);});return response()->json(['queued'=>$recipients->count()],202);
 }
}
