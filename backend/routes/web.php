<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service'=>'Liquidity by Murshid API','checkpoint'=>'LBM_001']));
