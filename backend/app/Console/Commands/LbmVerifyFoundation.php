<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
class LbmVerifyFoundation extends Command {
    protected $signature='lbm:verify-foundation {--preflight}';
    protected $description='Check the actual MySQL database with a rolled-back identity/token transaction';
    public function handle(): int {
        if(DB::connection()->getDriverName()!=='mysql' || DB::connection()->getDatabaseName()!=='liquiditybymurshid'){ $this->error('Expected local LBM MySQL database.'); return 1; }
        $actual=DB::selectOne('SELECT DATABASE() AS db');
        if(($actual->db??null)!=='liquiditybymurshid' || config('database.connections.mysql.host')!=='127.0.0.1' || config('database.connections.mysql.username')==='root'){ $this->error('Unexpected database, host, or privileged user.'); return 1; }
        if($this->option('preflight')){ $this->info('LBM_004_01_MYSQL_PREFLIGHT_PASS'); return 0; }
        $email='verify-'.Str::uuid().'@example.test'; $pwd=Str::random(32); DB::beginTransaction();
        try { $u=new User(['name'=>'Temporary verification','email'=>$email,'password'=>$pwd]); $u->role='super_admin'; $u->status='active'; $u->save(); $token=$u->createToken('verification',['admin:access'],now()->addMinute()); $found=PersonalAccessToken::findToken($token->plainTextToken); if(!$found || $found->tokenable->id!==$u->id || !$found->can('admin:access') || !Hash::check($pwd,$u->fresh()->password)) throw new \RuntimeException('Identity/token verification failed.'); DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>'verification','created_at'=>now(),'updated_at'=>now()]); } finally { DB::rollBack(); }
        if(User::where('email',$email)->exists()) throw new \RuntimeException('Rollback verification failed.');
        $this->info('LBM_004_01_MYSQL_TRANSACTION_PASS'); return 0;
    }
}
