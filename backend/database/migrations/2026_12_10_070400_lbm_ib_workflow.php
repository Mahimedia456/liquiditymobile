<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('lbm_ib_form_versions',function(Blueprint $t){$t->id();$t->text('configuration');$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();});
  Schema::create('lbm_ib_form_tickets',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('users')->restrictOnDelete();$t->string('digest',64)->unique();$t->unsignedBigInteger('token_id')->index();$t->unsignedBigInteger('form_version');$t->timestamp('expires_at')->index();$t->timestamp('used_at')->nullable();$t->timestamps();});
  Schema::create('lbm_ib_submission_details',function(Blueprint $t){$t->foreignId('application_id')->primary()->constrained('lbm_ib_applications')->restrictOnDelete();$t->unsignedBigInteger('form_version');$t->text('answers');$t->timestamps();});
  Schema::create('lbm_ib_private_documents',function(Blueprint $t){$t->id();$t->foreignId('application_id')->constrained('lbm_ib_applications')->restrictOnDelete();$t->string('filename',160);$t->string('mime',80);$t->unsignedInteger('byte_count');$t->longText('payload');$t->timestamps();});
  Schema::create('lbm_ib_reviews',function(Blueprint $t){$t->id();$t->foreignId('application_id')->constrained('lbm_ib_applications')->restrictOnDelete();$t->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();$t->string('from_status',24);$t->string('to_status',24);$t->text('reason');$t->timestamps();});
 }
 public function down():void {throw new \RuntimeException('IB workflow contains private customer history. Use the non-destructive source rollback; do not drop these tables.');}
};
