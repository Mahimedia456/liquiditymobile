<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_community_removals',function(Blueprint $t){$t->id();$t->foreignId('member_id')->constrained('lbm_community_members')->restrictOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();$t->unsignedInteger('expected_revision');$t->string('status',24)->default('pending');$t->text('reason');$t->timestamp('due_at');$t->timestamp('closed_at')->nullable();$t->timestamps();$t->index(['member_id','status']);$t->index(['status','due_at']);});
  Schema::create('lbm_community_lifecycle_events',function(Blueprint $t){$t->id();$t->string('event_key',100)->unique();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->foreignId('member_id')->nullable()->constrained('lbm_community_members')->restrictOnDelete();$t->foreignId('subscription_id')->nullable()->constrained('lbm_subscriptions')->restrictOnDelete();$t->foreignId('removal_id')->nullable()->constrained('lbm_community_removals')->restrictOnDelete();$t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();$t->string('kind',48);$t->unsignedInteger('member_revision')->nullable();$t->text('detail');$t->timestamps();$t->index(['member_id','kind']);});
 }
 public function down():void {throw new \RuntimeException('Lifecycle records and notice history must be retained. Use source rollback.');}
};
