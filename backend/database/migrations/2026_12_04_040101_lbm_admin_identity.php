<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function(Blueprint $t){ $t->string('role',32)->default('customer')->index(); $t->string('status',32)->default('active')->index(); });
        Schema::create('lbm_audit_events', function(Blueprint $t){ $t->id(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action',64); $t->timestamps(); $t->index(['action','created_at']); });
    }
    public function down(): void { Schema::dropIfExists('lbm_audit_events'); Schema::table('users',function(Blueprint $t){ $t->dropIndex(['role']); $t->dropIndex(['status']); $t->dropColumn(['role','status']); }); }
};
