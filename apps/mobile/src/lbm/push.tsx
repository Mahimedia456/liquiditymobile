import {useCallback,useEffect,useRef,useState} from 'react';
import {AppState,Platform,View} from 'react-native';
import Constants from 'expo-constants';
import {isRunningInExpoGo} from 'expo';
import type {NotificationResponse} from 'expo-notifications';
import {useRouter} from 'expo-router';
import {api,useAccount} from './account';
import {verifiedCustomer} from './customerGroupRules';

import {GoldButton,Label,Panel} from './ui';
type State={enabled:boolean;device_id:number|null};
const endpoint='/push/device';
// Expo Go and older development clients may not contain the new native libraries.
// Never register an Expo Go token against the live production account.
function loadPushRuntime(){
 if(Platform.OS!=='android')return null;
 if(isRunningInExpoGo() || (Constants as {appOwnership?:string|null}).appOwnership==='expo' || (__DEV__ && Constants.executionEnvironment==='storeClient'))return null;
 try{
  const notifications:typeof import('expo-notifications')=require('expo-notifications');
  const fcm:typeof import('../../lib/lbmFcmNative')=require('../../lib/lbmFcmNative');
  return {notifications,fcm};
 }catch(error){
  if(!__DEV__)throw error;
  console.warn('LBM native push unavailable in this development client. In-app inbox remains available.');
  return null;
 }
}
const pushRuntime=loadPushRuntime();
let notificationPermissionChecked=false;
export function PushLifecycle(){
 const a=useAccount(),r=useRouter();const eligible=verifiedCustomer(a.user,a.token),token=a.token;const routed=useRef('');
 useEffect(()=>{if(!pushRuntime||!eligible||!token||notificationPermissionChecked)return;const Notifications=pushRuntime.notifications;let alive=true;void (async()=>{try{await Notifications.setNotificationChannelAsync('lbm-alerts',{name:'Liquidity by Murshid alerts',importance:Notifications.AndroidImportance.HIGH,sound:'default',lockscreenVisibility:Notifications.AndroidNotificationVisibility.PRIVATE});const permission=await Notifications.getPermissionsAsync();if(!alive||notificationPermissionChecked)return;notificationPermissionChecked=true;if(!permission.granted&&permission.canAskAgain)await Notifications.requestPermissionsAsync();}catch{/* inbox and manual opt-in remain available */}})();return()=>{alive=false};},[eligible,token]);
 useEffect(()=>{if(!pushRuntime||!eligible||!token)return;const {notifications:Notifications,fcm}=pushRuntime;let alive=true;
  const sync=async()=>{try{const state=await api<State>(endpoint,token);if(!alive||!state.enabled)return;const permission=await Notifications.getPermissionsAsync();if(!alive)return;if(!permission.granted){await api(endpoint,token,'DELETE');return;}const native=await Notifications.getDevicePushTokenAsync();if(alive&&native.type==='android'&&typeof native.data==='string')await api(endpoint,token,'PATCH',{token:native.data});}catch{/* explicit status and retry are available in Alerts */}};
  let unsubscribe:()=>void;try{unsubscribe=fcm.watchLbmAndroidFcmToken(()=>void sync());}catch(error){if(!__DEV__)throw error;console.warn('LBM native push listener unavailable in this development client. In-app inbox remains available.');return;}const app=AppState.addEventListener('change',s=>{if(s==='active')void sync()});void sync();return()=>{alive=false;unsubscribe();app.remove()};
 },[eligible,token]);
 useEffect(()=>{if(!pushRuntime)return;const Notifications=pushRuntime.notifications;Notifications.setNotificationHandler({handleNotification:async()=>({shouldShowBanner:true,shouldShowList:true,shouldPlaySound:true,shouldSetBadge:false})});},[]);
 useEffect(()=>{if(!pushRuntime||!eligible||!token)return;const {notifications:Notifications,fcm}=pushRuntime;let alive=true;const open=(response:NotificationResponse|null)=>{if(!alive||!response)return;const data=response.notification.request.content.data;if(typeof data?.notification_id!=='string')return;const id=response.notification.request.identifier;if(routed.current===id)return;routed.current=id;r.push('/notifications');void Notifications.clearLastNotificationResponseAsync().catch(()=>{});};const sub=Notifications.addNotificationResponseReceivedListener(open);void Notifications.getLastNotificationResponseAsync().then(open).catch(()=>{});return()=>{alive=false;sub.remove()};},[eligible,token,r]);
 return null;
}
export function useAlertsBadge(){const a=useAccount(),token=a.token,eligible=verifiedCustomer(a.user,token);const [count,C]=useState(0);useEffect(()=>{let alive=true;C(0);if(!eligible||!token)return;const refresh=async()=>{if(AppState.currentState!=='active')return;try{const notices=await api<{read_at:string|null}[]>('/inbox',token);if(alive)C(Array.isArray(notices)?notices.filter(n=>!n.read_at).length:0)}catch{if(alive)C(0)}};void refresh();const interval=setInterval(()=>void refresh(),45000);const sub=AppState.addEventListener('change',s=>{if(s==='active')void refresh()});return()=>{alive=false;clearInterval(interval);sub.remove()}},[eligible,token]);return count;}
export function PushControls(){const a=useAccount(),token=a.token;const [state,S]=useState<State|null>(null),[busy,B]=useState(false),[error,E]=useState('');const alive=useRef(true);const running=useRef(false);
 const load=useCallback(async()=>{if(!token||!pushRuntime)return;try{const v=await api<State>(endpoint,token);if(alive.current){S(v);E('')}}catch{if(alive.current)E('Push settings unavailable. Please try again.')}},[token]);
 useEffect(()=>{alive.current=true;void load();return()=>{alive.current=false}},[load]);
 async function toggle(){if(!token||!pushRuntime||running.current)return;running.current=true;B(true);E('');try{if(state?.enabled){await api(endpoint,token,'DELETE');if(alive.current)S({enabled:false,device_id:null});}else{const native=await pushRuntime.fcm.getLbmAndroidFcmToken();if(!native)throw new Error('Enable notification permission in Android settings and use a physical Android device.');if(!alive.current)return;const v=await api<State>(endpoint,token,'PUT',{token:native});if(alive.current)S(v);}}catch(e){if(alive.current)E(e instanceof Error?e.message:'Unable to update push settings.')}finally{running.current=false;if(alive.current)B(false)}}
 if(Platform.OS!=='android')return null;
 if(!pushRuntime)return <Panel><Label>Device push notifications</Label><Label muted>Native push requires an updated Android build. Your in-app notifications remain available.</Label></Panel>;
 return <Panel><Label>Device push notifications</Label><Label muted>{state?.enabled?'Enabled for this sign-in.':'Receive alerts when the app is closed.'}</Label>{__DEV__&&state?.device_id?<Label muted>Test device ID: {state.device_id}</Label>:null}{error?<Label>{error}</Label>:null}<View><GoldButton title={state?.enabled?'Disable push alerts':'Enable push alerts'} disabled={busy||state===null} onPress={()=>void toggle()}/>{state===null?<GoldButton title="Retry settings" disabled={busy} onPress={()=>void load()}/>:null}</View></Panel>;
}
