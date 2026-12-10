<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('lbm_system_settings',function(Blueprint $t){$t->string('key',64)->primary();$t->text('value');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('lbm_system_settings');}
};
