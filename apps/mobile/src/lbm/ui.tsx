import React from 'react';
import {useRouter,useSegments} from 'expo-router';
import {View,Text,Pressable,StyleSheet,ScrollView,RefreshControl,Image,Linking,Alert,KeyboardAvoidingView,Platform,useWindowDimensions} from 'react-native';
import {SafeAreaView} from 'react-native-safe-area-context';
import {LinearGradient} from 'expo-linear-gradient';
import {Ionicons} from '@expo/vector-icons';
import {useTheme,gold} from './theme';
export const logo=require('../../assets/branding/original-logo.png');
export type IconName=React.ComponentProps<typeof Ionicons>['name'];
export function Label({children,muted=false}:{children:React.ReactNode;muted?:boolean}){const {colors:c}=useTheme();return <Text style={{color:muted?c.muted:c.text,fontSize:14,lineHeight:21}}>{children}</Text>}
export function Heading({children}:{children:React.ReactNode}){const {colors:c}=useTheme();return <Text accessibilityRole="header" style={{color:c.text,fontSize:27,fontWeight:'700',letterSpacing:-.8,lineHeight:34}}>{children}</Text>}
export function Section({children}:{children:React.ReactNode}){const {colors:c}=useTheme();return <Text accessibilityRole="header" style={{color:c.text,fontSize:17,fontWeight:'700',lineHeight:23}}>{children}</Text>}
export function GoldButton({title,onPress,disabled=false}:{title:string;onPress:()=>void;disabled?:boolean}){return <Pressable accessibilityRole="button" accessibilityState={{disabled}} disabled={disabled} onPress={onPress} style={({pressed})=>({opacity:disabled ? .5 : pressed ? .82 : 1})}><LinearGradient colors={gold} start={{x:0,y:0}} end={{x:1,y:1}} style={s.button}><Text style={s.buttonText}>{title}</Text><Ionicons name="arrow-forward" size={18} color="#211A10"/></LinearGradient></Pressable>}
export function Panel({children}:{children:React.ReactNode}){const {colors:c}=useTheme();return <View style={[s.panel,{backgroundColor:c.card,borderColor:c.border}]}>{children}</View>}
export function Tile({title,detail,icon,onPress}:{title:string;detail?:string;icon:IconName;onPress:()=>void}){const {colors:c}=useTheme();return <Pressable accessibilityRole="button" onPress={onPress} style={({pressed})=>[s.tile,{backgroundColor:c.card,borderColor:c.border,opacity:pressed ? .75 : 1}]}><View style={[s.iconBox,{backgroundColor:c.selected}]}><Ionicons name={icon} size={21} color={c.accent}/></View><View style={{flex:1,minWidth:0,gap:3}}><Text style={{color:c.text,fontSize:14,fontWeight:'700'}}>{title}</Text>{Boolean(detail)&&<Text style={{color:c.muted,fontSize:12,lineHeight:18}}>{detail}</Text>}</View><Ionicons name="chevron-forward" color={c.muted} size={16}/></Pressable>}
export function Screen({title,subtitle,children,variant='standard',tab=false,refreshing=false,onRefresh}:{title:string;subtitle?:string;children:React.ReactNode;variant?:'standard'|'auth'|'onboarding';tab?:boolean;refreshing?:boolean;onRefresh?:()=>void}){
 const {colors:c}=useTheme();const r=useRouter();const segments=useSegments();const {width}=useWindowDimensions();const inTabs=tab;const entry=variant!=='standard';
 const goBack=()=>{if(r.canGoBack())r.back();else r.replace('/')};
 return <SafeAreaView edges={inTabs?['top','left','right']:['top','bottom','left','right']} style={{flex:1,backgroundColor:c.bg}}>
  <View style={[s.header,{backgroundColor:c.nav,borderBottomColor:c.border}]}>
   {!inTabs&&!entry?<Pressable accessibilityRole="button" accessibilityLabel="Go back" onPress={goBack} style={s.headerButton}><Ionicons name="chevron-back" size={24} color={c.text}/></Pressable>:<Image source={logo} style={{width:44,height:44}} resizeMode="contain"/>}
   <View style={{flex:1,minWidth:0,gap:2}}>
    <Text numberOfLines={1} style={{color:c.text,fontSize:inTabs||entry?15:17,fontWeight:'700',letterSpacing:(inTabs||entry)?0.1:0}}>{inTabs||entry?'Liquidity by Murshid':title}</Text>
   </View>
   {!entry&&String(segments[0])!=='notifications'&&<Pressable accessibilityRole="button" accessibilityLabel="Notifications" onPress={()=>r.push('/notifications')} style={s.headerButton}><Ionicons name="notifications-outline" color={c.text} size={23}/></Pressable>}
   {variant==='auth'&&<Pressable accessibilityRole="button" accessibilityLabel="Close account screen" onPress={goBack} style={s.headerButton}><Ionicons name="close" color={c.text} size={23}/></Pressable>}
  </View>
  <KeyboardAvoidingView behavior={Platform.OS==='ios'?'padding':undefined} style={{flex:1}}>
   <ScrollView style={{flex:1}} refreshControl={onRefresh?<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={c.accent} colors={[c.accent]} progressBackgroundColor={c.card}/>:undefined} keyboardShouldPersistTaps="handled" keyboardDismissMode="on-drag" showsVerticalScrollIndicator={false} contentContainerStyle={{flexGrow:1,paddingHorizontal:width<360?14:18,paddingTop:16,paddingBottom:28}}>
    <View style={{width:'100%',maxWidth:640,alignSelf:'center',gap:13}}>
     {(!entry||variant==='auth')&&(inTabs||entry||title.length>26||Boolean(subtitle))&&<View style={{gap:4}}>{(inTabs||entry||title.length>26)&&<Heading>{title}</Heading>}{Boolean(subtitle)&&<Label muted>{subtitle}</Label>}</View>}
     {children}
    </View>
   </ScrollView>
  </KeyboardAvoidingView>
 </SafeAreaView>
}
export function openExternal(url:string){void Linking.openURL(url).catch(()=>Alert.alert('Unable to open link','Please try again.')); }
export const s=StyleSheet.create({header:{minHeight:64,paddingHorizontal:14,paddingVertical:7,borderBottomWidth:StyleSheet.hairlineWidth,flexDirection:'row',alignItems:'center',gap:9},headerButton:{width:44,height:44,alignItems:'center',justifyContent:'center'},button:{minHeight:52,borderRadius:12,borderWidth:1,borderColor:'#C8AA70',paddingHorizontal:15,paddingVertical:12,flexDirection:'row',alignItems:'center',gap:10},buttonText:{flex:1,color:'#211A10',fontSize:15,fontWeight:'700',textAlign:'center'},panel:{borderWidth:1,borderRadius:15,padding:15,gap:12},tile:{borderWidth:1,borderRadius:12,padding:12,flexDirection:'row',alignItems:'center',gap:11,minHeight:62},iconBox:{width:39,height:39,borderRadius:11,alignItems:'center',justifyContent:'center'}});
