import React,{createContext,useContext,useEffect,useRef,useState} from 'react';
import {Platform} from 'react-native';
import * as SecureStore from 'expo-secure-store';
export type User={id:number;name:string;email:string;phone?:string;role:string;status:string;email_verified_at:string|null};
export type Plan={id:number;name:string;description:string|null;price_minor:number;currency:string;duration_days:number};
export type Subscription={id:number;plan_name:string;price_minor:number;currency:string;status:string;ends_at:string};
export type Notice={id:number;title:string;body:string;read_at:string|null};
const LIVE_API='https://liquiditybymurshid.scentsbyaamir.com/api/v1';
export const API_BASE: string=LIVE_API;
export class ApiError extends Error{constructor(message:string,public status:number){super(message);this.name='ApiError';}}
export async function api<T>(path:string,token:string|null=null,method='GET',body?:unknown):Promise<T>{
 if(!path.startsWith('/')||path.startsWith('//'))throw new Error('Invalid request.');
 const attachmentRequest=(method==='POST'&&path.startsWith('/group-chat/')&&path.endsWith('/messages')&&typeof body==='object'&&body!==null&&'attachment' in body&&Boolean(body.attachment))||/\/messages\/\d+\/(?:admin-file|file)$/.test(path);
 const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),attachmentRequest?60000:15000);
 try{
  const response=await fetch(API_BASE+path,{method,signal:controller.signal,redirect:'error',headers:{Accept:'application/json','Content-Type':'application/json',...(token?{Authorization:`Bearer ${token}`}:{})},...(body!==undefined?{body:JSON.stringify(body)}:{})});
  if(response.status===404 && path.startsWith('/session/'))throw new ApiError('The live session API is not available. Contact support.',404);
  if(response.status===413)throw new ApiError('Attachment exceeds the hosting request limit. Try a smaller file.',413);
  if(response.status===204)return undefined as T;
  if(response.status>=500)throw new ApiError('The service is temporarily unavailable. Please try again.',response.status);
  const j=await response.json().catch(()=>null);
  if(!response.ok){const fallback=response.status===401?'Please sign in again.':response.status===403?'You do not have access to this service.':response.status===429?'Too many requests. Please try again shortly.':'Unable to complete the request. Please try again.';const message=[400,403,404,409,422,429].includes(response.status)&&typeof j?.message==='string'?j.message.slice(0,400):fallback;throw new ApiError(message,response.status);}
  if(j===null)throw new ApiError('The service returned an unexpected response. Please try again.',response.status);
  return j as T;
 }catch(e){if(e instanceof ApiError)throw e;throw new ApiError(controller.signal.aborted?'The request timed out. Please try again.':'Unable to connect. Check your internet connection and try again.',0);}finally{clearTimeout(timer);}
}
const TOKEN=__DEV__ ? 'lbm.local.token.v2.'+Array.from(API_BASE).map(x=>x.charCodeAt(0).toString(16).padStart(2,'0')).join('') : 'lbm.production.token.v1',INTRO='lbm.intro';
const storage={get:async(k:string)=>Platform.OS==='web'?null:SecureStore.getItemAsync(k),set:async(k:string,v:string)=>{if(Platform.OS!=='web')await SecureStore.setItemAsync(k,v);},del:async(k:string)=>{if(Platform.OS!=='web')await SecureStore.deleteItemAsync(k);}};
const Context=createContext<{ready:boolean;intro:boolean;token:string|null;user:User|null;error:string;finish:()=>Promise<void>;login:(email:string,password:string)=>Promise<void>;logout:()=>Promise<void>;refresh:()=>Promise<void>;}>({ready:false,intro:false,token:null,user:null,error:'',finish:async()=>{},login:async()=>{},logout:async()=>{},refresh:async()=>{}});
export function AccountProvider({children}:{children:React.ReactNode}){
 const [ready,R]=useState(false),[intro,I]=useState(false),[token,T]=useState<string|null>(null),[user,U]=useState<User|null>(null),[error,E]=useState('');const epoch=useRef(0);
 async function restore(t:string,n:number){try{const u=await api<User>('/session/me',t);if(epoch.current!==n)return;T(t);U(u);E('');}catch(e){if(epoch.current!==n)return;T(null);U(null);if(e instanceof ApiError&&(e.status===401||e.status===403)){await storage.del(TOKEN);if(epoch.current===n)E('Please sign in again.');}else E(e instanceof ApiError&&e.status===404?e.message:'Could not restore your session. Check your connection and retry.');}}
 useEffect(()=>{let alive=true;const n=++epoch.current;(async()=>{try{const done=await storage.get(INTRO),t=await storage.get(TOKEN);if(!alive||epoch.current!==n)return;I(done==='1');if(t)await restore(t,n);}catch{if(alive&&epoch.current===n)E('Could not restore your session. Please try again.');}finally{if(alive)R(true);}})();return()=>{alive=false;epoch.current++;};},[]);
 return <Context.Provider value={{ready,intro,token,user,error,finish:async()=>{await storage.set(INTRO,'1');I(true);},login:async(email,password)=>{const n=++epoch.current;const data=await api<{user:User;token:string}>('/session/login',null,'POST',{email,password,device:'LBM mobile'});if(epoch.current!==n)return;if(!data.token||!['customer','staff','super_admin'].includes(data.user?.role))throw new Error('Unable to sign in to this account.');await storage.set(TOKEN,data.token);if(epoch.current===n){T(data.token);U(data.user);E('');}},logout:async()=>{const n=++epoch.current;try{if(token)await api('/session/logout',token,'POST');}finally{await storage.del(TOKEN);if(epoch.current===n){T(null);U(null);E('');}}},refresh:async()=>{const n=++epoch.current;const t=token||await storage.get(TOKEN);if(t){await restore(t,n);}}}}>{children}</Context.Provider>;
}
export const useAccount=()=>useContext(Context);
export const money=(minor:number,currency:string)=>currency==='USD'&&Number.isFinite(minor)?`$${(minor/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})} USD`:'Price unavailable';
