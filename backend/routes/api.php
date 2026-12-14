<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LbmFinalController;
use App\Http\Controllers\LbmFoundationController;
use App\Http\Controllers\LbmOperationsController;
use App\Http\Controllers\LbmCommerceController;
use App\Http\Middleware\LbmAdminAccess;
use App\Http\Controllers\LbmServiceController;
Route::prefix('v1')->group(function(){
    Route::get('youtube',[\App\Http\Controllers\LbmYoutubeController::class,'index'])->middleware('throttle:60,1');
    Route::get('health', fn()=>['service'=>'liquiditybymurshid','status'=>'ok','checkpoint'=>'LBM_004_01']);
    Route::get('mobile/catalog',[\App\Http\Controllers\LbmMobileController::class,'catalog'])->middleware('throttle:60,1');
    Route::get('plans',[\App\Http\Controllers\LbmMobileController::class,'plans'])->middleware('throttle:60,1');
    foreach(['register'=>'register','login'=>'login','forgot'=>'forgot','reset'=>'reset'] as $path=>$action) Route::post($path,[\App\Http\Controllers\LbmMobileController::class,$action])->middleware('throttle:5,1');
    Route::middleware(['auth:sanctum',\App\Http\Middleware\LbmMobileAccess::class,'throttle:120,1'])->group(function(){
      $c=\App\Http\Controllers\LbmMobileController::class;
      Route::get('me',[$c,'me']);Route::post('logout',[$c,'logout']);
      Route::post('verification/send',[$c,'sendVerification'])->middleware('throttle:3,1');
      Route::post('verification/check',[$c,'verify'])->middleware('throttle:5,1');
      Route::get('subscriptions',[$c,'subscriptions']);Route::get('inbox',[$c,'inbox']);Route::post('inbox/{id}/read',[$c,'read'])->whereNumber('id');
      Route::get('mobile/course/{id}',[$c,'course'])->whereNumber('id');
      Route::get('mobile/support',[$c,'support']);Route::post('mobile/support',[$c,'createSupport'])->middleware('throttle:5,1');
      Route::get('mobile/support/{id}/replies',[$c,'replies'])->whereNumber('id');Route::post('mobile/support/{id}/replies',[$c,'reply'])->whereNumber('id');
      Route::get('mobile/bot-requests',[$c,'botRequests']);Route::post('mobile/bot-requests',[$c,'bot'])->middleware('throttle:5,1');
      Route::post('mobile/ib',[\App\Http\Controllers\LbmIbWorkflowController::class,'mobileSubmit'])->middleware('throttle:5,1,lbm-ib-mobile-submit');Route::post('mobile/ibk',[\App\Http\Controllers\LbmIbWorkflowController::class,'mobileSubmit'])->middleware('throttle:5,1,lbm-ib-mobile-submit');Route::get('mobile/applications',[$c,'applications']);Route::get('mobile/billing',[$c,'billing']);
    });
    Route::prefix('admin')->middleware(\App\Http\Middleware\LbmLocalAdminOnly::class)->group(function(){
        Route::post('login',[LbmFoundationController::class,'login'])->middleware('throttle:5,1');
        Route::middleware(['auth:sanctum',LbmAdminAccess::class,'throttle:120,1'])->group(function(){
            Route::get('email-center',[\App\Http\Controllers\LbmEmailController::class,'index']);
            Route::post('email-center/preview',[\App\Http\Controllers\LbmEmailController::class,'preview']);
            Route::post('email-center/queue',[\App\Http\Controllers\LbmEmailController::class,'queue'])->middleware('throttle:5,1');
            Route::get('me',[LbmFoundationController::class,'me']);
            Route::post('logout',[LbmFoundationController::class,'logout']);
            Route::get('dashboard',[LbmFoundationController::class,'dashboard']);
            Route::get('reports/summary',[LbmFinalController::class,'summary']);
            Route::get('reports/records/{kind}',[LbmFinalController::class,'records']);
            Route::get('settings',[LbmFinalController::class,'settings']);
            Route::put('settings',[LbmFinalController::class,'saveSettings']);
            Route::post('security/password',[LbmFinalController::class,'rotatePassword'])->middleware('throttle:5,1');
            Route::post('security/revoke-other-sessions',[LbmFinalController::class,'revokeOtherSessions']);
            Route::get('services/support_tickets/{id}/replies',[LbmServiceController::class,'replies'])->whereNumber('id');
            Route::post('services/support_tickets/{id}/replies',[LbmServiceController::class,'reply'])->whereNumber('id');
            Route::get('services/{kind}/options',[LbmServiceController::class,'options']);
            Route::get('services/{kind}',[LbmServiceController::class,'index']);
            Route::post('services/{kind}',[LbmServiceController::class,'save']);
            Route::put('services/{kind}/{id}',[LbmServiceController::class,'save'])->whereNumber('id');
            Route::post('services/{kind}/{id}/status',[LbmServiceController::class,'status'])->whereNumber('id');
            Route::get('commerce/{kind}/options',[LbmCommerceController::class,'options']);
            Route::get('commerce/{kind}',[LbmCommerceController::class,'index']);
            Route::post('commerce/{kind}',[LbmCommerceController::class,'save']);
            Route::put('commerce/{kind}/{id}',[LbmCommerceController::class,'save'])->whereNumber('id');
            Route::post('commerce/{kind}/{id}/status',[LbmCommerceController::class,'status'])->whereNumber('id');
            Route::get('operations/options',[LbmOperationsController::class,'options']);
            Route::get('operations/{kind}',[LbmOperationsController::class,'index']);
            Route::post('operations/{kind}',[LbmOperationsController::class,'save']);
            Route::put('operations/{kind}/{id}',[LbmOperationsController::class,'save'])->whereNumber('id');
            Route::post('operations/{kind}/{id}/status',[LbmOperationsController::class,'status'])->whereNumber('id');
        });
    });
});

// LBM 007.01-03: unified mobile session, existing customer and web admin routes retained.
\Illuminate\Support\Facades\Route::prefix('v1/session')->group(function(){
    $c=\App\Http\Controllers\LbmCommunitySessionController::class;
    \Illuminate\Support\Facades\Route::post('login',[$c,'login'])->middleware('throttle:5,1');
    \Illuminate\Support\Facades\Route::middleware(['auth:sanctum','throttle:120,1'])->group(function()use($c){
        \Illuminate\Support\Facades\Route::get('me',[$c,'me']);
        \Illuminate\Support\Facades\Route::post('logout',[$c,'logout']);
        \Illuminate\Support\Facades\Route::get('admin/dashboard',[$c,'dashboard']);
    });
});

// LBM 007.04-06 IB workflow. Group entitlement assignment follows Batch 03.
\Illuminate\Support\Facades\Route::prefix('v1/ib-workflow')->group(function(){
 $c=\App\Http\Controllers\LbmIbWorkflowController::class;
 \Illuminate\Support\Facades\Route::middleware(['auth:sanctum','throttle:60,1,lbm-ib-api'])->group(function()use($c){
  \Illuminate\Support\Facades\Route::get('mine',[$c,'mine']);
  \Illuminate\Support\Facades\Route::post('ticket',[$c,'ticket'])->middleware('throttle:5,1,lbm-ib-ticket');
  \Illuminate\Support\Facades\Route::get('admin/config',[$c,'config']);
  \Illuminate\Support\Facades\Route::put('admin/config',[$c,'configure']);
  \Illuminate\Support\Facades\Route::get('admin/applications',[$c,'queue']);
  \Illuminate\Support\Facades\Route::get('admin/applications/{id}',[$c,'detail'])->whereNumber('id');
  \Illuminate\Support\Facades\Route::get('admin/applications/{id}/documents/{doc}',[$c,'document'])->whereNumber(['id','doc']);
  \Illuminate\Support\Facades\Route::post('admin/applications/{id}/review',[$c,'review'])->whereNumber('id');
 });
 \Illuminate\Support\Facades\Route::post('web/config',[$c,'webConfig'])->middleware('throttle:15,1,lbm-ib-web-config');
 \Illuminate\Support\Facades\Route::post('web/submit',[$c,'webSubmit'])->middleware('throttle:5,1,lbm-ib-web-submit');
});

// LBM 007.07-09 private groups; every operation has server-side role and kind authorization.
\Illuminate\Support\Facades\Route::prefix('v1/community-groups')->middleware(['auth:sanctum','throttle:120,1,lbm-groups'])->group(function(){
 $c=\App\Http\Controllers\LbmGroupController::class;
 \Illuminate\Support\Facades\Route::get('mine/{kind}',[$c,'mine']);
 \Illuminate\Support\Facades\Route::get('mine/{kind}/{id}',[$c,'customerDetail'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::get('admin/{kind}',[$c,'index']);
 \Illuminate\Support\Facades\Route::post('admin/{kind}',[$c,'create']);
 \Illuminate\Support\Facades\Route::put('admin/{kind}/{id}',[$c,'update'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::post('admin/{kind}/{id}/state',[$c,'state'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::get('admin/{kind}/{id}/members',[$c,'members'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::get('admin/{kind}/{id}/candidates',[$c,'candidates'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::post('admin/{kind}/{id}/members/{customer}',[$c,'memberAction'])->whereNumber(['id','customer']);
 \Illuminate\Support\Facades\Route::get('admin/{kind}/{id}/history',[$c,'history'])->whereNumber('id');
});

// LBM 007.10-12 private chat; independent rate-limit buckets, no public media URLs.
\Illuminate\Support\Facades\Route::prefix('v1/group-chat/{kind}/{id}')->middleware(['auth:sanctum','throttle:120,1,lbm-chat'])->where(['kind'=>'ib|vip','id'=>'[0-9]+'])->group(function(){
 $c=\App\Http\Controllers\LbmGroupChatController::class;
 \Illuminate\Support\Facades\Route::get('',[$c,'index']);
 \Illuminate\Support\Facades\Route::post('messages',[$c,'send'])->middleware('throttle:20,1,lbm-chat-send');
 \Illuminate\Support\Facades\Route::put('settings',[$c,'configure']);
 \Illuminate\Support\Facades\Route::put('members/{customer}',[$c,'member'])->whereNumber('customer');
 \Illuminate\Support\Facades\Route::get('messages/{mid}/attachment',[$c,'attachment'])->whereNumber('mid');
 \Illuminate\Support\Facades\Route::post('messages/{mid}/moderate',[$c,'moderate'])->whereNumber('mid');
 \Illuminate\Support\Facades\Route::post('messages/{mid}/reaction',[$c,'react'])->whereNumber('mid');
});

// LBM 007.13-15 membership lifecycle; separate scope, no customer directory access.
\Illuminate\Support\Facades\Route::prefix('v1/group-lifecycle/admin/{kind}/{id}')->middleware(['auth:sanctum','throttle:60,1,lbm-lifecycle'])->where(['kind'=>'ib|vip','id'=>'[0-9]+'])->group(function(){
 $c=\App\Http\Controllers\LbmGroupLifecycleController::class;
 \Illuminate\Support\Facades\Route::get('removals',[$c,'index']);
 \Illuminate\Support\Facades\Route::get('events',[$c,'events']);
 \Illuminate\Support\Facades\Route::post('members/{customer}',[$c,'change'])->whereNumber('customer');
});

// LBM 007.16-18 private notification campaigns. Separate counters and scoped admin tokens.
\Illuminate\Support\Facades\Route::prefix('v1/notification-campaigns/admin')->middleware(['auth:sanctum','throttle:60,1,lbm-campaign-general'])->group(function(){
 $c=\App\Http\Controllers\LbmNotificationCampaignController::class;
 \Illuminate\Support\Facades\Route::get('options',[$c,'options']);
 \Illuminate\Support\Facades\Route::post('preview',[$c,'preview'])->middleware('throttle:20,1,lbm-campaign-preview');
 \Illuminate\Support\Facades\Route::get('campaigns',[$c,'index']);
 \Illuminate\Support\Facades\Route::post('campaigns',[$c,'create'])->middleware('throttle:5,1,lbm-campaign-create');
 \Illuminate\Support\Facades\Route::get('campaigns/{id}',[$c,'detail'])->whereNumber('id');
 \Illuminate\Support\Facades\Route::post('campaigns/{id}/cancel',[$c,'cancel'])->whereNumber('id');
});
// LBM 007.22-24 customer experience; dedicated buckets and existing eligibility checks.
\Illuminate\Support\Facades\Route::prefix('v1/customer-experience')->middleware(['auth:sanctum','throttle:120,1,lbm-experience'])->group(function(){
 $c=\App\Http\Controllers\LbmCustomerExperienceController::class;
 \Illuminate\Support\Facades\Route::get('unread/{kind}',[$c,'unread'])->where('kind','ib|vip');
 \Illuminate\Support\Facades\Route::post('groups/{kind}/{id}/read',[$c,'read'])->where(['kind'=>'ib|vip','id'=>'[0-9]+']);
 \Illuminate\Support\Facades\Route::get('groups/{kind}/{id}/messages/{mid}/file',[$c,'file'])->where(['kind'=>'ib|vip','id'=>'[0-9]+','mid'=>'[0-9]+']);
 \Illuminate\Support\Facades\Route::post('inbox/read',[$c,'readInbox'])->middleware('throttle:10,1,lbm-inbox-batch');
});
// LBM 007.25-27 admin mobile dashboard and customer directory.
\Illuminate\Support\Facades\Route::prefix('v1/admin-mobile')->middleware(['auth:sanctum','throttle:90,1,lbm-admin-mobile'])->group(function(){
 $c=\App\Http\Controllers\LbmAdminMobileController::class;
 \Illuminate\Support\Facades\Route::get('dashboard',[$c,'dashboard']);
 \Illuminate\Support\Facades\Route::get('users',[$c,'index']);
 \Illuminate\Support\Facades\Route::get('users/{id}',[$c,'detail'])->whereNumber('id');
});
// LBM 007.28-30 admin mobile private attachment endpoint; admin group scope required.
\Illuminate\Support\Facades\Route::get('v1/group-chat/{kind}/{id}/messages/{mid}/admin-file',[\App\Http\Controllers\LbmGroupChatController::class,'adminFile'])->middleware(['auth:sanctum','throttle:30,1,lbm-admin-chat-file'])->where(['kind'=>'ib|vip','id'=>'[0-9]+','mid'=>'[0-9]+']);

// LBM 007.36 read-only super admin community reporting
\Illuminate\Support\Facades\Route::get('v1/community-audit',[\App\Http\Controllers\LbmCommunityAuditController::class,'index'])->middleware(['auth:sanctum','throttle:60,1,lbm-community-audit']);

// LBM 007.43 device registrations: current verified customer session only.
\Illuminate\Support\Facades\Route::prefix('v1/push/device')->middleware(['auth:sanctum','throttle:20,1,lbm-push-device'])->group(function(){
 $c=\App\Http\Controllers\LbmPushDeviceController::class;
 \Illuminate\Support\Facades\Route::get('',[$c,'status']);
 \Illuminate\Support\Facades\Route::put('',[$c,'register']);
 \Illuminate\Support\Facades\Route::patch('',[$c,'register']);
 \Illuminate\Support\Facades\Route::delete('',[$c,'remove']);
});
