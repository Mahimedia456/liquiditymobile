import React from 'react';
import {View,Text,StyleSheet} from 'react-native';
import {Ionicons} from '@expo/vector-icons';
import {LinearGradient} from 'expo-linear-gradient';
import {useTheme} from './theme';
import type {IconName} from './ui';
type Kind='market'|'community'|'account'|'verify'|'recover';
const copy:Record<Kind,{label:string;title:string;icon:IconName}>={
 market:{label:'MARKET PERSPECTIVE',title:'Knowledge before action',icon:'stats-chart-outline'},
 community:{label:'LEARNING TOGETHER',title:'Education and connection',icon:'people-outline'},
 account:{label:'YOUR ACCOUNT',title:'A space to learn and grow',icon:'person-circle-outline'},
 verify:{label:'EMAIL VERIFICATION',title:'Confirm your email address',icon:'mail-outline'},
 recover:{label:'ACCOUNT RECOVERY',title:'Restore your access',icon:'lock-closed-outline'},
};
const candles=[{y:62,h:18},{y:55,h:26},{y:66,h:12},{y:42,h:23},{y:51,h:16},{y:31,h:24},{y:43,h:17},{y:20,h:26},{y:25,h:14},{y:12,h:23}];
export function EntryGraphic({kind,compact=false}:{kind:Kind;compact?:boolean}){
 const {isDark}=useTheme(),p=copy[kind];const accent=isDark?'#E4C581':'#B59452';
 return <LinearGradient colors={isDark?['#201D24','#141318']:['#2B271F','#19171C']} start={{x:0,y:0}} end={{x:1,y:1}} style={[s.wrap,{minHeight:compact?104:184,borderColor:isDark?'#544837':'#A78B58',padding:compact?14:20}]}>
 <View style={s.grid} pointerEvents="none" importantForAccessibility="no-hide-descendants">{[0,1,2,3].map(n=><View key={n} style={{flex:1,borderBottomWidth:StyleSheet.hairlineWidth,borderColor:'#64563E55'}}/>)}</View>
 {compact?<View style={{flexDirection:'row',alignItems:'center',gap:12}}>
 <View style={{flex:1,minWidth:0,gap:7}}><Text style={[s.label,{color:accent}]}>{p.label}</Text><Text style={[s.title,{fontSize:19,lineHeight:25}]}>{p.title}</Text></View>
 <View style={[s.medallion,{borderColor:'#A98C5777',width:64,height:64}]}>{kind==='market'?<View style={{height:42,width:44,flexDirection:'row',alignItems:'flex-end',gap:3}}>{[15,24,19,34,29].map((height,i)=><View key={i} style={{flex:1,height,backgroundColor:i===2?'#928B7C':accent,borderRadius:2}}/>)}</View>:<Ionicons name={p.icon} size={31} color={accent}/>}</View>
 </View>:<>
 <View style={s.top}><Text style={[s.label,{color:accent}]}>{p.label}</Text><Ionicons name={p.icon} color={accent} size={22}/></View>
 {kind==='market'?<View accessibilityElementsHidden importantForAccessibility="no-hide-descendants" style={s.chart}>{candles.map((bar,i)=><View key={i} style={{flex:1,height:104,alignItems:'center',justifyContent:'flex-start'}}><View style={{position:'absolute',top:bar.y-6,height:bar.h+12,width:1,backgroundColor:i%3===2?'#9D9A94':accent}}/><View style={{position:'absolute',top:bar.y,height:bar.h,width:'58%',maxWidth:13,borderRadius:2,backgroundColor:i%3===2?'#9D9A94':accent}}/></View>)}</View>:<View style={s.diagram} importantForAccessibility="no-hide-descendants"><View style={[s.node,{borderColor:'#82704C'}]}><Ionicons name={kind==='community'?'school-outline':'key-outline'} size={24} color={accent}/></View><View style={s.connector}/><View style={[s.medallion,{borderColor:accent,width:76,height:76}]}><Ionicons name={p.icon} size={37} color={accent}/></View><View style={s.connector}/><View style={[s.node,{borderColor:'#82704C'}]}><Ionicons name={kind==='community'?'videocam-outline':'shield-checkmark-outline'} size={24} color={accent}/></View></View>}
 <Text style={s.title}>{p.title}</Text>
 </>}
 </LinearGradient>;
}
const s=StyleSheet.create({wrap:{borderRadius:16,borderWidth:1,overflow:'hidden',gap:10,justifyContent:'center'},grid:{position:'absolute',top:0,right:0,bottom:0,left:0,opacity:.6},top:{flexDirection:'row',justifyContent:'space-between',alignItems:'center'},label:{fontSize:10,fontWeight:'700',letterSpacing:1.2},title:{color:'#FFF8EB',fontSize:20,lineHeight:26,fontWeight:'700'},chart:{height:104,flexDirection:'row',paddingHorizontal:5,alignItems:'center'},diagram:{height:104,flexDirection:'row',alignItems:'center',justifyContent:'center'},medallion:{borderWidth:1,borderRadius:22,backgroundColor:'#AF955522',alignItems:'center',justifyContent:'center'},node:{width:45,height:45,borderRadius:14,borderWidth:1,alignItems:'center',justifyContent:'center',backgroundColor:'#AF955511'},connector:{flex:1,maxWidth:30,height:1,backgroundColor:'#B99A6166'}});
