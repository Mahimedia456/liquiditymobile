import {useRef,useState} from 'react';
import {View,Text,Pressable,ActivityIndicator} from 'react-native';
import {useRouter} from 'expo-router';
import {Ionicons} from '@expo/vector-icons';
import {Screen,Label,GoldButton} from '../src/lbm/ui';
import {useTheme} from '../src/lbm/theme';
import {EntryGraphic} from '../src/lbm/entryGraphic';
import {useAccount} from '../src/lbm/account';
const pages=[
 {eyebrow:'01 / LEARN',title:'Understand market liquidity',body:'Build market understanding with structured education and mentorship.',icon:'school-outline'},
 {eyebrow:'02 / CONNECT',title:'Learn with the community',body:'Explore live sessions, market insights and premium membership options.',icon:'radio-outline'},
 {eyebrow:'03 / GROW',title:'Your trading journey',body:'Manage your account, membership and notifications in a single platform.',icon:'person-circle-outline'},
] as const;
export default function Welcome(){
 const [i,S]=useState(0),[busy,B]=useState(false),[error,E]=useState('');const lock=useRef(false);const a=useAccount(),r=useRouter(),{colors:c}=useTheme();const p=pages[i];
 async function finish(auth:boolean){if(lock.current)return;lock.current=true;B(true);E('');try{await a.finish();r.replace(auth?'/auth':'/');}catch{E('Could not save your preference. Please try again.');}finally{lock.current=false;B(false)}}
 return <Screen variant="onboarding" title="Welcome to LBM">
  <View style={{flexDirection:'row',alignItems:'center',justifyContent:'space-between'}}><Text style={{color:c.muted,fontSize:12,fontWeight:'700',letterSpacing:1}}>{p.eyebrow}</Text><Pressable accessibilityRole="button" disabled={busy} onPress={()=>void finish(false)} style={{minHeight:44,justifyContent:'center',paddingHorizontal:8}}><Text style={{color:c.accent,fontWeight:'700'}}>Skip</Text></Pressable></View>
  <View style={{backgroundColor:c.card,borderRadius:20,overflow:'hidden',borderWidth:1,borderColor:c.border}}>
   <EntryGraphic kind={i===0?'market':i===1?'community':'account'} />
   <View style={{padding:20,gap:12}}><Ionicons name={p.icon} size={29} color={c.accent}/><Text accessibilityRole="header" style={{color:c.text,fontSize:27,lineHeight:33,fontWeight:'700'}}>{p.title}</Text><Text style={{color:c.muted,lineHeight:22,fontSize:15}}>{p.body}</Text></View>
  </View>
  <View style={{flexDirection:'row',justifyContent:'center',alignItems:'center',gap:8,paddingVertical:7}}>{pages.map((_,j)=><Pressable key={j} accessibilityRole="button" accessibilityLabel={`Page ${j+1} of ${pages.length}`} accessibilityState={{selected:j===i}} disabled={busy} onPress={()=>S(j)} style={{minWidth:32,minHeight:36,alignItems:'center',justifyContent:'center'}}><View style={{height:7,width:j===i?25:8,borderRadius:7,backgroundColor:j===i?c.accent:c.border}}/></Pressable>)}</View>
  <GoldButton title={busy?'Please wait…':i<2?'Continue':'Get started'} disabled={busy} onPress={()=>i<2?S(i+1):void finish(true)}/>
  {i>0&&<Pressable accessibilityRole="button" disabled={busy} onPress={()=>S(i-1)} style={{minHeight:44,alignItems:'center',justifyContent:'center'}}><Text style={{color:c.accent,fontWeight:'700'}}>Back</Text></Pressable>}
  <Pressable accessibilityRole="button" disabled={busy} onPress={()=>void finish(true)} style={{minHeight:44,alignItems:'center',justifyContent:'center'}}><Text style={{color:c.accent,fontWeight:'700'}}>Already have an account? Sign in</Text></Pressable>
  {busy&&<ActivityIndicator color={c.accent}/>}
  {Boolean(error)&&<Label>{error}</Label>}
 </Screen>;
}
