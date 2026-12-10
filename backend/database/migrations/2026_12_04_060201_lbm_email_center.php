<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('lbm_email_templates',function(Blueprint $t){$t->string('event_key',48)->nullable()->unique();});
  Schema::create('lbm_email_outbox',function(Blueprint $t){$t->id();$t->string('dedupe_key',100)->unique();$t->foreignId('recipient_id')->constrained('users')->restrictOnDelete();$t->string('recipient',190);$t->string('subject',200);$t->longText('html');$t->string('kind',48);$t->string('status',24)->index();$t->string('failure',100)->nullable();$t->timestamp('sent_at')->nullable();$t->timestamps();});
  $templates=[
   'registration_customer'=>['Registration received','Your account has been created','<h1>Welcome, {{customer_name}}</h1><p>Your account has been created. Sign in and verify your email to get started.</p>'],
   'registration_admin'=>['New registration alert','New customer registration','<h1>New customer</h1><p>{{customer_name}} has registered with email {{customer_email}}.</p>'],
   'welcome'=>['Email verified welcome','Welcome to Liquidity by Murshid','<h1>Welcome, {{customer_name}}</h1><p>Your email is verified. Your account is ready.</p>'],
   'password_changed'=>['Password changed','Your password was changed','<h1>Account security</h1><p>Hello {{customer_name}}, your password has changed. Contact support if you did not request this.</p>'],
   'verification_code'=>['Verification code','Verify your email','<h1>Verify your email</h1><p>Hello {{customer_name}}, your verification code is:</p><h2>{{code}}</h2><p>It expires in 10 minutes.</p>'],
   'reset_code'=>['Password reset code','Reset your password','<h1>Password reset</h1><p>Your reset code is:</p><h2>{{code}}</h2><p>It expires in 10 minutes. Ignore this email if you did not request it.</p>']];
  foreach($templates as $key=>$v)DB::table('lbm_email_templates')->insert(['event_key'=>$key,'title'=>$v[0],'subject'=>$v[1],'body'=>$v[2],'status'=>'active','created_at'=>now(),'updated_at'=>now()]);
 }
 public function down():void {Schema::dropIfExists('lbm_email_outbox');DB::table('lbm_email_templates')->whereNotNull('event_key')->delete();Schema::table('lbm_email_templates',function(Blueprint $t){$t->dropUnique(['event_key']);$t->dropColumn('event_key');});}
};
