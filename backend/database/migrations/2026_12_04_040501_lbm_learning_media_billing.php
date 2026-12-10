<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('lbm_courses',function(Blueprint $t){$t->id();$t->string('title');$t->text('description')->nullable();$t->string('level',24);$t->decimal('price',12,2);$t->string('currency',3);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_lessons',function(Blueprint $t){$t->id();$t->foreignId('course_id')->constrained('lbm_courses')->restrictOnDelete();$t->string('title');$t->text('body')->nullable();$t->string('youtube_id',11)->nullable();$t->unsignedInteger('position');$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_quizzes',function(Blueprint $t){$t->id();$t->foreignId('lesson_id')->constrained('lbm_lessons')->restrictOnDelete();$t->text('question');$t->string('option_a');$t->string('option_b');$t->string('option_c');$t->string('correct',1);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_enrollments',function(Blueprint $t){$t->id();$t->foreignId('course_id')->constrained('lbm_courses')->restrictOnDelete();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->unique(['course_id','customer_id']);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_media',function(Blueprint $t){$t->id();$t->string('title');$t->text('description')->nullable();$t->string('youtube_id',11);$t->string('access',16);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_sessions',function(Blueprint $t){$t->id();$t->string('title');$t->string('provider',16);$t->string('join_url',1000);$t->dateTime('starts_at');$t->unsignedInteger('duration_minutes');$t->string('access',16);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_discounts',function(Blueprint $t){$t->id();$t->string('code',40)->unique();$t->unsignedInteger('percent');$t->date('expires_on')->nullable();$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_invoices',function(Blueprint $t){$t->id();$t->string('reference',64)->unique();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('description');$t->string('currency',3);$t->unsignedBigInteger('subtotal_minor');$t->unsignedBigInteger('discount_minor');$t->unsignedBigInteger('total_minor');$t->date('due_on');$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_payments',function(Blueprint $t){$t->id();$t->foreignId('invoice_id')->constrained('lbm_invoices')->restrictOnDelete();$t->unsignedBigInteger('amount_minor');$t->string('method',30);$t->string('reference',120)->unique();$t->text('notes')->nullable();$t->string('status',24)->index();$t->timestamps();});
 }
 public function down():void {foreach(['payments','invoices','discounts','sessions','media','enrollments','quizzes','lessons','courses'] as $name)Schema::dropIfExists('lbm_'.$name);}
};
