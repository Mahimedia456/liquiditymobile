<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_push_outbox',function(Blueprint $t){$t->id();$t->unsignedBigInteger('notification_id');$t->unsignedBigInteger('customer_id');$t->unsignedBigInteger('device_id');$t->string('token_hash',64);$t->unsignedBigInteger('campaign_id')->nullable();$t->string('scope',24)->default('personal');$t->unsignedBigInteger('scope_id')->nullable();$t->string('status',24)->default('queued');$t->unsignedSmallInteger('attempts')->default(0);$t->timestamp('available_at');$t->timestamp('expires_at');$t->unsignedSmallInteger('http_status')->nullable();$t->timestamps();$t->unique(['notification_id','device_id']);$t->index(['status','available_at']);$t->index(['campaign_id','customer_id']);});
  Schema::create('lbm_alert_events',function(Blueprint $t){$t->id();$t->string('event_key',64)->unique();$t->unsignedBigInteger('customer_id');$t->unsignedBigInteger('notification_id')->nullable();$t->timestamps();});
 }
 public function down():void{throw new \RuntimeException('Retain notification delivery history; disable and roll back source instead.');}
};
