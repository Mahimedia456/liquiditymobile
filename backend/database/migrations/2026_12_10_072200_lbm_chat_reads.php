<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('lbm_community_chat_reads',function(Blueprint $t){$t->foreignId('group_id')->constrained('lbm_community_groups')->restrictOnDelete();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->unsignedBigInteger('last_message_id');$t->timestamps();$t->primary(['group_id','customer_id']);});}
 public function down():void {throw new \RuntimeException('Read history retained; use source rollback.');}
};
