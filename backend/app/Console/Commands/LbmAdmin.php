<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
class LbmAdmin extends Command {
    protected $signature='lbm:admin';
    protected $description='Create the first super administrator interactively (never promotes an existing user)';
    public function handle(): int {
        if(User::where('role','super_admin')->exists()){ $this->error('A super administrator already exists. No account changed.'); return 1; }
        $name=trim((string)$this->ask('Full name')); $email=strtolower(trim((string)$this->ask('Email'))); $password=(string)$this->secret('Password (12+ characters)'); $confirm=(string)$this->secret('Confirm password');
        $v=Validator::make(compact('name','email','password'),['name'=>'required|string|max:120','email'=>'required|email|max:254|unique:users,email','password'=>'required|string|min:12|max:128']);
        if($v->fails() || $password!==$confirm){ $this->error('Invalid details, duplicate email, or passwords do not match.'); return 1; }
        DB::transaction(function()use($name,$email,$password){ $u=new User(compact('name','email','password')); $u->role='super_admin'; $u->status='active'; $u->email_verified_at=now(); $u->save(); DB::table('lbm_audit_events')->insert(['user_id'=>$u->id,'action'=>'admin.bootstrap','created_at'=>now(),'updated_at'=>now()]); });
        $this->info('LBM_SUPER_ADMIN_CREATED'); return 0;
    }
}
