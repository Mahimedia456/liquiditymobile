<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('users',fn(Blueprint $t)=>$t->string('phone',32)->nullable());
  Schema::create('lbm_mobile_codes',function(Blueprint $t){$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('purpose',16);$t->string('digest',255);$t->dateTime('expires_at');$t->unsignedInteger('attempts')->default(0);$t->timestamps();$t->primary(['user_id','purpose']);});
  Schema::create('lbm_notification_reads',function(Blueprint $t){$t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();$t->foreignId('notification_id')->constrained('lbm_notifications')->cascadeOnDelete();$t->dateTime('read_at');$t->primary(['customer_id','notification_id']);});
 }
 public function down():void {Schema::dropIfExists('lbm_notification_reads');Schema::dropIfExists('lbm_mobile_codes');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('phone'));}
};
