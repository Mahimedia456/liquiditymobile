<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
class LbmAdminAccess {
    public function handle(Request $r, Closure $next) {
        $u=$r->user();
        abort_unless($u && $u->canAdmin() && $u->currentAccessToken() instanceof PersonalAccessToken && $u->tokenCan('admin:access'),403,'Administrator access required.');
        return $next($r);
    }
}
