<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class LbmLocalAdminOnly {
 public function handle(Request $request,Closure $next){if(app()->environment('local'))abort_unless(in_array($request->server('REMOTE_ADDR'),['127.0.0.1','::1','::ffff:127.0.0.1'],true),403,'Admin access is local only.');return $next($request);}
}
