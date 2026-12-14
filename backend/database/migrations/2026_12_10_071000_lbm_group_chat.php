<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_community_chat_settings',function(Blueprint $t){$t->foreignId('group_id')->primary()->constrained('lbm_community_groups')->restrictOnDelete();$t->boolean('images')->default(true);$t->boolean('documents')->default(true);$t->boolean('links')->default(true);$t->boolean('reactions')->default(true);$t->timestamps();});
  Schema::create('lbm_community_messages',function(Blueprint $t){$t->id();$t->foreignId('group_id')->constrained('lbm_community_groups')->restrictOnDelete();$t->foreignId('author_id')->constrained('users')->restrictOnDelete();$t->string('client_id',36);$t->text('body');$t->boolean('pinned')->default(false);$t->timestamp('removed_at')->nullable();$t->timestamps();$t->unique(['group_id','author_id','client_id'],'lbm_msg_dedupe');$t->index(['group_id','id']);});
  Schema::create('lbm_community_attachments',function(Blueprint $t){$t->id();$t->foreignId('message_id')->unique()->constrained('lbm_community_messages')->restrictOnDelete();$t->string('mime',40);$t->unsignedInteger('bytes');$t->longText('ciphertext');$t->timestamps();});
  Schema::create('lbm_community_reactions',function(Blueprint $t){$t->foreignId('message_id')->constrained('lbm_community_messages')->restrictOnDelete();$t->foreignId('user_id')->constrained('users')->restrictOnDelete();$t->string('reaction',16);$t->timestamps();$t->primary(['message_id','user_id']);});
 }
 public function down():void {throw new \RuntimeException('Chat history retained; use guarded source rollback.');}
};
