<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class LbmDemoSeed extends Command
{
    protected $signature = 'lbm:demo-seed';
    protected $description = 'Insert a one-time, local-only, explicitly labelled LBM demo dataset';
    private const MARKER = 'demo.seed.v1.complete';
    private array $counts = [];
    private function add(string $table, array $row): int
    {
        $id = DB::table($table)->insertGetId($row + ['created_at'=>now(),'updated_at'=>now()]);
        $this->counts[$table] = ($this->counts[$table] ?? 0) + 1;
        return (int)$id;
    }
    public function handle(): int
    {
        if (!app()->environment('local') || DB::connection()->getDriverName() !== 'mysql' || !in_array(config('database.connections.mysql.host'), ['127.0.0.1','localhost'], true) || DB::selectOne('SELECT DATABASE() AS db')->db !== 'liquiditybymurshid') {
            $this->error('Refusing: requires local native MySQL database liquiditybymurshid.'); return 1;
        }
        $tables = ['users','lbm_audit_events','lbm_plans','lbm_subscriptions','lbm_ib_applications','lbm_courses','lbm_lessons','lbm_quizzes','lbm_enrollments','lbm_media','lbm_sessions','lbm_discounts','lbm_invoices','lbm_payments','lbm_bot_offers','lbm_bot_requests','lbm_articles','lbm_signals','lbm_email_templates','lbm_notifications','lbm_whatsapp_contacts','lbm_support_tickets','lbm_support_replies','lbm_system_settings','lbm_notification_reads'];
        foreach ($tables as $table) if (!Schema::hasTable($table)) { $this->error('Missing table: '.$table.'; complete 005.01A first.'); return 1; }
        if (DB::table('lbm_audit_events')->where('action',self::MARKER)->exists()) { $this->info('LBM_DEMO_SEED_ALREADY_APPLIED: no records changed.'); return 0; }
        $this->warn('Local demo only. Published sample content will be visible to ALL local customers; test invoices are not real revenue. No existing record will be edited.');
        if (!$this->confirm('Insert demo dataset?',false)) return 1;
        $password=(string)$this->secret('Password for demo customer and demo staff (12-72 bytes)');
        $confirm=(string)$this->secret('Confirm demo password');
        if (strlen($password)<12 || strlen($password)>72 || $password!==$confirm) { $this->error('Password length or confirmation invalid.'); return 1; }
        $lock = DB::selectOne("SELECT GET_LOCK('lbm_demo_seed_v1', 5) AS acquired");
        if ((int)$lock->acquired!==1) { $this->error('Another seed operation is running.'); return 1; }
        try {
            if (DB::table('lbm_audit_events')->where('action',self::MARKER)->exists()) { $this->info('LBM_DEMO_SEED_ALREADY_APPLIED'); return 0; }
            DB::transaction(function() use ($password) {
                $this->seed($password);
            });
            foreach ($this->counts as $table=>$count) $this->line($table.': '.$count.' inserted');
            $this->info('LBM_MASTER_DEMO_SEED_PASS');
            $this->line('Mobile: demo@liquiditybymurshid.test');
            $this->line('Staff: demo.staff@liquiditybymurshid.test');
            $this->line('Use the password you entered. Existing admin credentials unchanged.');
            return 0;
        } catch (\Throwable $e) {
            // Do not print SQL bindings or passwords.
            $this->error('Seed transaction rolled back: '.get_class($e).' (code '.$e->getCode().'). No existing data was changed.');
            if ($e instanceof \RuntimeException && $e->getMessage()==='Demo namespace collision') $this->error('Demo namespace already exists without completion marker. Inspect before retry.');
            return 1;
        } finally { DB::selectOne("SELECT RELEASE_LOCK('lbm_demo_seed_v1') AS released"); }
    }
    private function seed(string $password): void
    {
        $today=now()->startOfDay();
        $date=fn(int $days)=>$today->copy()->addDays($days)->toDateString();
        $stamp=fn(int $days)=>$today->copy()->addDays($days)->setTime(14,0)->toDateTimeString();
        $users=[];
        $people=[['demo','VIP Customer','customer','active'],['demo.standard','Standard Customer','customer','active'],['demo.student','Academy Student','customer','active'],['demo.pending','Pending IB Customer','customer','active'],['demo.suspended','Suspended Customer','customer','suspended'],['demo.archive','Archived Customer','customer','archived'],['demo.renewal','Renewal Customer','customer','active'],['demo.new','New Customer','customer','active'],['demo.staff','Operations Staff','staff','active'],['demo.finance','Finance Staff','staff','active']];
        foreach($people as [$key,$name,$role,$status]) if(DB::table('users')->where('email',$key.'@liquiditybymurshid.test')->exists()) throw new \RuntimeException('Demo namespace collision');
        foreach($people as [$key,$name,$role,$status]) {
            $perms=$key==='demo.staff'?['users','vip','ib','academy','media','market','communications','support']:($key==='demo.finance'?['finance']:[]);
            $users[$key]=$this->add('users',['name'=>'[DEMO] '.$name,'email'=>$key.'@liquiditybymurshid.test','password'=>Hash::make(in_array($key,['demo','demo.standard','demo.staff','demo.finance','demo.suspended'],true)?$password:bin2hex(random_bytes(24))),'role'=>$role,'status'=>$status,'email_verified_at'=>$key==='demo.new'?null:now(),'lbm_permissions'=>json_encode($perms),'phone'=>null]);
        }
        $vip=$users['demo'];$standard=$users['demo.standard'];$student=$users['demo.student'];$pending=$users['demo.pending'];$staff=$users['demo.staff'];
        $plans=[];
        foreach([['VIP Monthly',19,'USD',30,'active'],['VIP Quarterly',49,'USD',90,'active'],['VIP Global',49,'USD',30,'active'],['Legacy Membership',9,'USD',30,'suspended']] as [$name,$price,$currency,$days,$status]) $plans[]=$this->add('lbm_plans',['name'=>'[DEMO] '.$name,'description'=>'Sample membership for local testing only.','price'=>$price,'currency'=>$currency,'duration_days'=>$days,'status'=>$status]);
        foreach([[$vip,0,19,'USD',-5,25,'active'],[$student,1,49,'USD',-10,80,'active'],[$users['demo.renewal'],2,49,'USD',-35,-5,'active'],[$users['demo.suspended'],0,19,'USD',-4,26,'suspended'],[$standard,0,19,'USD',-60,-30,'cancelled']] as [$customer,$plan,$price,$currency,$start,$end,$status]) $this->add('lbm_subscriptions',['customer_id'=>$customer,'plan_id'=>$plans[$plan],'price'=>$price,'currency'=>$currency,'starts_on'=>$date($start),'ends_on'=>$date($end),'status'=>$status,'notes'=>'[DEMO] Test subscription']);
        foreach([[$vip,'approved'],[$pending,'pending'],[$student,'needs_info'],[$standard,'rejected'],[$users['demo.suspended'],'suspended']] as $i=>[$customer,$status]) $this->add('lbm_ib_applications',['customer_id'=>$customer,'reference'=>'IB-DEMO-V1-'.($i+1),'broker'=>'[DEMO] Example Broker','account_reference'=>'DEMO-ACCOUNT-'.($i+1),'notes'=>'Fictional account; no real brokerage relationship.','status'=>$status]);
        $courses=[];
        foreach([['Forex Foundations','beginner',0,'USD','active'],['Risk Management','intermediate',15,'USD','active'],['Market Structure Workshop','advanced',39,'USD','active'],['Archived Workshop','beginner',0,'USD','archived']] as [$title,$level,$price,$currency,$status]) $courses[]=$this->add('lbm_courses',['title'=>'[DEMO] '.$title,'description'=>'Fictional educational catalog entry for app testing.','level'=>$level,'price'=>$price,'currency'=>$currency,'status'=>$status]);
        foreach($courses as $i=>$course) foreach(['Introduction','Practice & review','Knowledge check'] as $j=>$title){$lesson=$this->add('lbm_lessons',['course_id'=>$course,'title'=>'[DEMO] '.$title,'body'=>'Sample lesson: practice on hypothetical scenarios, review risk and record observations. No investment recommendation.','youtube_id'=>null,'position'=>$j+1,'status'=>'active']);$this->add('lbm_quizzes',['lesson_id'=>$lesson,'question'=>'[DEMO] What should a practice exercise use?','option_a'=>'Hypothetical data','option_b'=>'A real account password','option_c'=>'Guaranteed returns','correct'=>'A','status'=>'active']);}
        foreach([[$vip,0,'active'],[$vip,1,'active'],[$student,0,'active'],[$student,2,'active'],[$standard,0,'suspended']] as [$customer,$course,$status]) $this->add('lbm_enrollments',['customer_id'=>$customer,'course_id'=>$courses[$course],'status'=>$status]);
        foreach([['Academy orientation','public','active'],['VIP workshop replay','vip','active'],['Market recap placeholder','public','suspended']] as $i=>[$title,$access,$status]) $this->add('lbm_media',['title'=>'[DEMO] '.$title,'description'=>'Placeholder video ID. Replace with an authorized YouTube video before playback.','youtube_id'=>'DEMO'.str_pad((string)($i+1),7,'0',STR_PAD_LEFT),'access'=>$access,'status'=>$status]);
        foreach([['Live Q&A','youtube','public','active',1],['VIP mentorship','zoom','vip','active',3],['Practice webinar','zoom','public','suspended',7]] as $i=>[$title,$provider,$access,$status,$day]) $this->add('lbm_sessions',['title'=>'[DEMO] '.$title.' (placeholder)','provider'=>$provider,'join_url'=>'https://example.invalid/lbm-demo-session-'.($i+1),'starts_at'=>$stamp($day),'duration_minutes'=>60,'access'=>$access,'status'=>$status]);
        foreach([['DEMO10',10,30,'active'],['DEMO25',25,60,'active'],['DEMOOLD',15,-10,'suspended']] as [$code,$percent,$days,$status]) $this->add('lbm_discounts',['code'=>$code,'percent'=>$percent,'expires_on'=>$date($days),'status'=>$status]);
        $invoices=[];
        foreach([[$vip,'VIP monthly','USD',1900,0,'issued',5],[$vip,'Academy course','USD',1500,200,'issued',15],[$student,'Workshop','USD',3900,0,'issued',10],[$standard,'Trial membership','USD',700,0,'draft',20],[$users['demo.renewal'],'Global VIP','USD',4900,0,'issued',-5],[$standard,'Cancelled workshop','USD',400,0,'void',-10]] as $i=>[$customer,$label,$currency,$subtotal,$discount,$status,$due]) $invoices[]=$this->add('lbm_invoices',['reference'=>'INV-DEMO-V1-'.($i+1),'customer_id'=>$customer,'description'=>'[DEMO] '.$label.' - not a real invoice','currency'=>$currency,'subtotal_minor'=>$subtotal,'discount_minor'=>$discount,'total_minor'=>$subtotal-$discount,'due_on'=>$date($due),'status'=>$status]);
        foreach([[0,1900,'posted'],[1,500,'posted'],[1,800,'draft'],[2,1900,'posted'],[4,4900,'posted'],[4,4900,'reversed']] as $i=>[$invoice,$amount,$status]) $this->add('lbm_payments',['invoice_id'=>$invoices[$invoice],'amount_minor'=>$amount,'method'=>'bank_transfer','reference'=>'PAY-DEMO-V1-'.($i+1),'notes'=>'[DEMO] Fictional payment; no money transferred.','status'=>$status]);
        $offers=[];
        foreach([['Practice Bot',12,'USD','active'],['Strategy Lab',29,'USD','active'],['Legacy Bot',5,'USD','suspended']] as [$title,$price,$currency,$status]) $offers[]=$this->add('lbm_bot_offers',['title'=>'[DEMO] '.$title,'description'=>'Mock package only; no licensing or automated trading.','price'=>$price,'currency'=>$currency,'duration_days'=>30,'status'=>$status]);
        foreach([[$vip,0,'approved'],[$vip,1,'pending'],[$student,0,'pending'],[$standard,1,'rejected']] as [$customer,$offer,$status]) $this->add('lbm_bot_requests',['customer_id'=>$customer,'offer_id'=>$offers[$offer],'notes'=>'[DEMO] Test access request','status'=>$status]);
        foreach([['Welcome to the practice desk','Education','public','active'],['Market structure study','Analysis','vip','active'],['Risk journal exercise','Education','public','active'],['Editorial draft','News','public','draft']] as [$title,$category,$access,$status]) $this->add('lbm_articles',['title'=>'[DEMO] '.$title,'category'=>$category,'body'=>'Example content for local UI testing. Review hypothetical observations; no live trading or financial recommendation.','access'=>$access,'status'=>$status]);
        foreach([['Gold observation example','XAUUSD','public','active'],['Currency study example','EURUSD','vip','active'],['Index scenario draft','US100','vip','draft']] as [$title,$instrument,$access,$status]) $this->add('lbm_signals',['title'=>'[DEMO] '.$title,'instrument'=>$instrument,'body'=>'Fictional observation only. No entry, target, or execution instruction.','access'=>$access,'status'=>$status]);
        foreach(['Welcome','Membership reminder','Support acknowledgement'] as $title) $this->add('lbm_email_templates',['title'=>'[DEMO] '.$title,'subject'=>'[DEMO] '.$title,'body'=>'This is a sample template; no email is sent by this seeder.','status'=>'active']);
        $notices=[];
        foreach([[null,'Welcome to the local demo','active'],[null,'Sample academy announcement','active'],[$vip,'Your demo membership is active','active'],[$standard,'Standard customer sample','active'],[null,'Draft notification','draft']] as [$customer,$title,$status]) $notices[]=$this->add('lbm_notifications',['customer_id'=>$customer,'title'=>'[DEMO] '.$title,'body'=>'Fictional notification for testing only.','status'=>$status]);
        DB::table('lbm_notification_reads')->insert(['customer_id'=>$vip,'notification_id'=>$notices[0],'read_at'=>now()]);$this->counts['lbm_notification_reads']=1;
        $this->add('lbm_whatsapp_contacts',['title'=>'[DEMO] Fictional support number (do not contact)','phone'=>'+12025550100','message'=>'Demo placeholder only. Replace with your verified WhatsApp number.','status'=>'active']);
        foreach([[$vip,'Membership help','open','normal'],[$vip,'Invoice question','resolved','high'],[$student,'Course access','open','high'],[$standard,'Account query','suspended','low'],[$pending,'IB review question','open','normal']] as $i=>[$customer,$title,$status,$priority]) {
            $ticket=$this->add('lbm_support_tickets',['reference'=>'SUP-DEMO-V1-'.($i+1),'customer_id'=>$customer,'title'=>'[DEMO] '.$title,'body'=>'Fictional customer request for local support testing.','priority'=>$priority,'status'=>$status]);
            $this->add('lbm_support_replies',['ticket_id'=>$ticket,'author_id'=>$customer,'body'=>'[DEMO] Could you please review this sample request?']);
            $this->add('lbm_support_replies',['ticket_id'=>$ticket,'author_id'=>$staff,'body'=>'[DEMO] Sample acknowledgement from support staff.']);
        }
        foreach(['platform_name'=>'Liquidity by Murshid','support_email'=>'','timezone'=>'Asia/Karachi','maintenance_message'=>''] as $key=>$value) if(!DB::table('lbm_system_settings')->where('key',$key)->exists()){DB::table('lbm_system_settings')->insert(['key'=>$key,'value'=>$value,'created_at'=>now(),'updated_at'=>now()]);$this->counts['lbm_system_settings']=($this->counts['lbm_system_settings']??0)+1;}
        foreach(['demo.users.created','demo.memberships.created','demo.academy.created','demo.billing.created','demo.support.created',self::MARKER] as $action) $this->add('lbm_audit_events',['user_id'=>$staff,'action'=>$action]);
        if (!DB::table('users')->where('id',$vip)->whereNotNull('email_verified_at')->exists() || !Hash::check($password,DB::table('users')->where('id',$vip)->value('password')) || DB::table('lbm_subscriptions')->where('customer_id',$vip)->where('status','active')->count()!==1 || DB::table('lbm_invoices')->where('customer_id',$vip)->count()!==2) throw new \RuntimeException('Seed verification failed');
    }
}
