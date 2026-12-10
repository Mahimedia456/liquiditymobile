<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class LbmMobileAccess {
 public function handle(Request $request,Closure $next){$u=$request->user();abort_unless($u && $u->role==='customer' && $u->status==='active' && $u->tokenCan('mobile:access'),403,'Customer access required.');return $next($request);}
}
