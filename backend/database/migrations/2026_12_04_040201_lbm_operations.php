<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::table('users',function(Blueprint $t){$t->text('lbm_permissions')->nullable();});
 Schema::create('lbm_plans',function(Blueprint $t){$t->id();$t->string('name',120);$t->text('description')->nullable();$t->decimal('price',12,2);$t->string('currency',3);$t->unsignedInteger('duration_days');$t->string('status',24)->default('active')->index();$t->timestamps();});
 Schema::create('lbm_subscriptions',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->foreignId('plan_id')->constrained('lbm_plans')->restrictOnDelete();$t->decimal('price',12,2);$t->string('currency',3);$t->date('starts_on');$t->date('ends_on');$t->text('notes')->nullable();$t->foreignId('renewed_from_id')->nullable()->unique();$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_ibk_applications',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('reference',64)->unique();$t->string('broker',120);$t->string('account_reference',120);$t->text('notes')->nullable();$t->string('status',24)->index();$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('lbm_ibk_applications');Schema::dropIfExists('lbm_subscriptions');Schema::dropIfExists('lbm_plans');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('lbm_permissions'));}
};
