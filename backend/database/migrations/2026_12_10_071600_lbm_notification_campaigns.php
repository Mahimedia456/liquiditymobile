<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_notification_campaigns',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->uuid('request_key');$t->string('payload_hash',64);$t->string('audience',32);$t->text('target_ids');$t->text('channels');$t->string('title',160);$t->text('body');$t->timestamp('scheduled_at')->index();$t->string('status',24)->default('scheduled');$t->unsignedInteger('recipient_count')->default(0);$t->timestamp('processed_at')->nullable();$t->timestamps();$t->unique(['actor_id','request_key']);$t->index(['status','scheduled_at']);});
  Schema::create('lbm_notification_deliveries',function(Blueprint $t){$t->id();$t->foreignId('campaign_id')->constrained('lbm_notification_campaigns')->restrictOnDelete();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('channel',12);$t->string('status',24);$t->unsignedBigInteger('notification_id')->nullable();$t->unsignedBigInteger('outbox_id')->nullable();$t->timestamps();$t->unique(['campaign_id','customer_id','channel'],'lbm_campaign_recipient_channel_unique');$t->index(['channel','status']);});
 }
 public function down():void{throw new \RuntimeException('Campaign and delivery history must be retained; use source rollback.');}
};
