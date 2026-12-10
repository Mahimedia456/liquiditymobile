<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Mail,Log};
use Illuminate\Support\Str;
class LbmEmail {
 // Only email-safe markup. No script, links, remote images, event attributes or arbitrary executable template syntax.
 public static function clean(string $html):string {
  $doc=new \DOMDocument();$old=libxml_use_internal_errors(true);
  try{$doc->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>'.$html.'</body></html>',LIBXML_NONET);$body=$doc->getElementsByTagName('body')->item(0);if(!$body)return '';
   $allowed=['p','div','span','h1','h2','h3','h4','strong','b','em','i','u','br','hr','ul','ol','li','table','tbody','thead','tr','td','th','blockquote'];
   $walk=function($node)use(&$walk,$allowed){foreach(iterator_to_array($node->childNodes) as $child){if($child instanceof \DOMElement){$tag=strtolower($child->tagName);if(!in_array($tag,$allowed,true)){$node->removeChild($child);continue;}foreach(iterator_to_array($child->attributes) as $a){$name=strtolower($a->name);if($name==='style'){$safe=[];foreach(explode(';',$a->value) as $decl){$pair=explode(':',$decl,2);if(count($pair)!==2)continue;[$k,$v]=array_map('trim',$pair);if(in_array(strtolower($k),['color','background-color','font-size','font-weight','font-family','text-align','padding','margin','border','border-radius','line-height','width','max-width','vertical-align'],true)&&preg_match('/^[a-zA-Z0-9#.,% \-]+$/D',$v))$safe[]=$k.':'.$v;}if($safe)$child->setAttribute('style',implode(';',$safe));else $child->removeAttribute($name);}else $child->removeAttribute($name);} $walk($child);}elseif(!($child instanceof \DOMText))$node->removeChild($child);}};
   $walk($body);$s='';foreach($body->childNodes as $n)$s.=$doc->saveHTML($n);return $s;
  }finally{libxml_clear_errors();libxml_use_internal_errors($old);}
 }
 public static function render(object $t, array $vars):array {
  $raw=[];$html=[];foreach($vars as $key=>$val){$raw['{{'.$key.'}}']=str_replace(["\r","\n"],' ',(string)$val);$html['{{'.$key.'}}']=htmlspecialchars((string)$val,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
  $subject=Str::limit(str_replace(["\r","\n"],' ',strtr($t->subject,$raw)),190,'');$body=self::clean(strtr($t->body,$html));
  return [$subject,'<div style="background-color:#f4f0e8;padding:24px;font-family:Arial"><div style="max-width:600px;background-color:#fff;margin:0 auto"><div style="background-color:#19171b;color:#e3cc99;padding:24px;text-align:center;font-weight:bold">LIQUIDITY BY MURSHID</div><div style="padding:24px;color:#292524">'.$body.'</div><div style="padding:20px;text-align:center;color:#777">Liquidity by Murshid</div></div></div>'];
 }
 public static function enqueue(User $recipient,object $t,array $vars,string $kind,string $dedupe):void{
  [$subject,$html]=self::render($t,$vars);DB::table('lbm_email_outbox')->insertOrIgnore(['dedupe_key'=>$dedupe,'recipient_id'=>$recipient->id,'recipient'=>$recipient->email,'subject'=>$subject,'html'=>$html,'kind'=>$kind,'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);
 }
 public static function event(string $event,User $customer):void {
  try{$t=DB::table('lbm_email_templates')->where('event_key',$event)->where('status','active')->first();if(!$t)return;$recipients=$event==='registration_admin'?User::where('role','super_admin')->where('status','active')->get():[$customer];$suffix=$event==='password_changed'?(string)Str::uuid():(string)$customer->id;foreach($recipients as $u)self::enqueue($u,$t,['customer_name'=>$customer->name,'customer_email'=>$customer->email],$event,$event.':'.$suffix.':'.$u->id);}catch(\Throwable $e){Log::warning('LBM email event queue failed',['event'=>$event]);}
 }
 public static function code(User $u,string $purpose,string $code):void{
  if(app()->environment('production')&&config('mail.default')!=='smtp')throw new \RuntimeException('SMTP required in production');
  $t=DB::table('lbm_email_templates')->where('event_key',$purpose==='verification'?'verification_code':'reset_code')->where('status','active')->first();
  // Essential account codes cannot be disabled or lost by an invalid editable template.
  if(!$t||!str_contains($t->body,'{{code}}'))$t=(object)['subject'=>'Liquidity by Murshid account code','body'=>'<p>Your account code is {{code}}. It expires in 10 minutes.</p>'];
  [$subject,$html]=self::render($t,['customer_name'=>$u->name,'customer_email'=>$u->email,'code'=>$code]);
  if(!str_contains(strip_tags($html),$code))[$subject,$html]=self::render((object)['subject'=>'Liquidity by Murshid account code','body'=>'<p>Your code is {{code}}. It expires in 10 minutes.</p>'],['code'=>$code]);
  Mail::html($html,fn($m)=>$m->to($u->email)->subject($subject));
 }
}
