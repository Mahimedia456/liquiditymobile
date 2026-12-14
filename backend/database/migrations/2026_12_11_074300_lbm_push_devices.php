<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('lbm_push_devices',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();$t->foreignId('session_id')->unique()->constrained('personal_access_tokens')->cascadeOnDelete();$t->string('token_hash',64)->unique();$t->text('token_ciphertext');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('lbm_push_devices');}
};
