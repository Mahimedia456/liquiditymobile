<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_community_groups',function(Blueprint $t){$t->id();$t->string('kind',8);$t->string('name',120);$t->text('description')->nullable();$t->string('status',24)->default('active');$t->string('posting_mode',24)->default('admin_only');$t->unsignedInteger('revision')->default(1);$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();$t->index(['kind','status']);});
  Schema::create('lbm_community_members',function(Blueprint $t){$t->id();$t->foreignId('group_id')->constrained('lbm_community_groups')->restrictOnDelete();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('status',24)->default('active');$t->unsignedInteger('revision')->default(1);$t->boolean('can_post')->default(false);$t->foreignId('changed_by')->constrained('users')->restrictOnDelete();$t->timestamps();$t->unique(['group_id','customer_id']);$t->index(['customer_id','status']);});
  Schema::create('lbm_community_events',function(Blueprint $t){$t->id();$t->foreignId('group_id')->constrained('lbm_community_groups')->restrictOnDelete();$t->foreignId('customer_id')->nullable()->constrained('users')->restrictOnDelete();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->string('action',32);$t->string('from_status',24)->nullable();$t->string('to_status',24)->nullable();$t->text('reason');$t->timestamps();$t->index(['group_id','id']);});
 }
 public function down():void {throw new \RuntimeException('Private group records and audit history must be retained. Use source rollback.');}
};
