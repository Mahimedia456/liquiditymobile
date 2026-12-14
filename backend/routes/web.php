<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service'=>'Liquidity by Murshid API','checkpoint'=>'LBM_001']));

// LBM 007.04 private registration landing; ticket is passed in the URL fragment, not the server URL.
\Illuminate\Support\Facades\Route::get('/ib-registration',function(){
 return response()->view('lbm-ib-registration')->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer')->header('Content-Security-Policy',"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'")->header('X-Frame-Options','DENY')->header('X-Content-Type-Options','nosniff');
})->middleware('throttle:30,1');
