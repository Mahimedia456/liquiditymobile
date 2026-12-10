<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class LbmYoutubeController extends Controller {
 public function index(Request $r){
  $v=$r->validate(['section'=>'required|in:videos,shorts,live','page'=>'nullable|integer|min:1|max:100000']);$p=(int)($v['page']??1);$limit=24;$f=storage_path('app/private/lbm-youtube-channel.json');$data=is_file($f)?json_decode(file_get_contents($f),true):null;$rows=$data['sections'][$v['section']]??[];
  if(!is_array($rows))$rows=[];
  return response()->json(['channel'=>'UC9zIvwqKYKUUNU3nmElU3Lw','section'=>$v['section'],'entries'=>array_values(array_slice($rows,($p-1)*$limit,$limit)),'total'=>count($rows),'page'=>$p,'per_page'=>$limit,'synced_at'=>$data['synced_at']??null])->header('Cache-Control','public, max-age=60');
 }
}
