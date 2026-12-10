<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {if(Schema::hasTable('lbm_ibk_applications')&&!Schema::hasTable('lbm_ib_applications'))Schema::rename('lbm_ibk_applications','lbm_ib_applications');else throw new RuntimeException('Unexpected IB table state');}
 public function down():void {if(Schema::hasTable('lbm_ib_applications')&&!Schema::hasTable('lbm_ibk_applications'))Schema::rename('lbm_ib_applications','lbm_ibk_applications');else throw new RuntimeException('Unexpected IB table state');}
};
