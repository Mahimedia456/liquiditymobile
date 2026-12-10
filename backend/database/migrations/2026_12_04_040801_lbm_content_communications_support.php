<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('lbm_bot_offers',function(Blueprint $t){$t->id();$t->string('title');$t->text('description');$t->decimal('price',12,2);$t->string('currency',3);$t->unsignedInteger('duration_days');$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_bot_requests',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->foreignId('offer_id')->constrained('lbm_bot_offers')->restrictOnDelete();$t->text('notes')->nullable();$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_articles',function(Blueprint $t){$t->id();$t->string('title');$t->string('category',100);$t->longText('body');$t->string('access',16);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_signals',function(Blueprint $t){$t->id();$t->string('title');$t->string('instrument',30);$t->text('body');$t->string('access',16);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_email_templates',function(Blueprint $t){$t->id();$t->string('title');$t->string('subject');$t->text('body');$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_notifications',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->nullable()->constrained('users')->restrictOnDelete();$t->string('title');$t->text('body');$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_whatsapp_contacts',function(Blueprint $t){$t->id();$t->string('title');$t->string('phone',20);$t->text('message')->nullable();$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_support_tickets',function(Blueprint $t){$t->id();$t->string('reference',64)->unique();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('title');$t->text('body');$t->string('priority',16);$t->string('status',24)->index();$t->timestamps();});
 Schema::create('lbm_support_replies',function(Blueprint $t){$t->id();$t->foreignId('ticket_id')->constrained('lbm_support_tickets')->restrictOnDelete();$t->foreignId('author_id')->constrained('users')->restrictOnDelete();$t->text('body');$t->timestamps();});
 }
 public function down():void{foreach(['support_replies','support_tickets','whatsapp_contacts','notifications','email_templates','signals','articles','bot_requests','bot_offers'] as $s)Schema::dropIfExists('lbm_'.$s);}
};
