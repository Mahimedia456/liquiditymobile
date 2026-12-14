import {useEffect,useRef,useState} from 'react';
import {TextInput,Text,Pressable,View,ActivityIndicator} from 'react-native';
import {useRouter} from 'expo-router';
import {Ionicons} from '@expo/vector-icons';
import {Screen,Panel,GoldButton,Label,Section,IconName} from '../src/lbm/ui';
import {useTheme} from '../src/lbm/theme';
import {EntryGraphic} from '../src/lbm/entryGraphic';
import {api,useAccount} from '../src/lbm/account';
import {normalizeEmail,emailError,passwordError,codeError,cleanCode,phoneError,remaining,strength} from '../src/lbm/authRules';

type Mode='login'|'register'|'reset';
type FieldProps={label:string;value:string;onChange:(x:string)=>void;icon:IconName;error?:string;secret?:boolean;kind?:'email'|'phone'|'code'|'name';disabled?:boolean};
function Field({label,value,onChange,icon,error,secret=false,kind,disabled}:FieldProps){
 const {colors:c}=useTheme();const [show,S]=useState(false);
 return <View style={{gap:6}}>
  <Text style={{color:c.text,fontWeight:'600',fontSize:13}}>{label}</Text>
  <View style={{flexDirection:'row',alignItems:'center',gap:10,borderWidth:1,borderColor:error?'#C65357':c.border,borderRadius:12,backgroundColor:c.bg,paddingLeft:13,minHeight:54}}>
   <Ionicons name={icon} color={c.accent} size={19}/>
   <TextInput accessibilityLabel={label} editable={!disabled} value={value} onChangeText={onChange} placeholder={label} placeholderTextColor={c.muted} autoCapitalize={kind==='name'?'words':'none'} autoCorrect={false} keyboardType={kind==='email'?'email-address':kind==='phone'?'phone-pad':kind==='code'?'number-pad':'default'} secureTextEntry={secret&&!show} autoComplete={kind==='email'?'email':kind==='phone'?'tel':kind==='code'?'one-time-code':undefined} maxLength={kind==='code'?6:kind==='name'?120:kind==='email'?190:kind==='phone'?32:128} style={{flex:1,minWidth:0,minHeight:52,paddingVertical:12,paddingRight:12,color:c.text,fontSize:16}}/>
   {secret&&<Pressable accessibilityRole="button" accessibilityLabel={show?'Hide password':'Show password'} onPress={()=>S(!show)} style={{height:48,width:44,alignItems:'center',justifyContent:'center'}}><Ionicons name={show?'eye-off-outline':'eye-outline'} color={c.muted} size={21}/></Pressable>}
  </View>
  {Boolean(error)&&<Text style={{color:'#C65357',fontSize:12,lineHeight:18}}>{error}</Text>}
 </View>;
}
function Action({title,onPress,disabled=false}:{title:string;onPress:()=>void;disabled?:boolean}){const {colors:c}=useTheme();return <Pressable accessibilityRole="button" disabled={disabled} accessibilityState={{disabled}} onPress={onPress} style={{minHeight:44,justifyContent:'center',alignItems:'center',opacity:disabled ? .5 : 1}}><Text style={{color:c.accent,fontSize:14,fontWeight:'700',textAlign:'center'}}>{title}</Text></Pressable>}
export default function Auth(){
 const a=useAccount(),r=useRouter(),{colors:c}=useTheme();
 const [mode,M]=useState<Mode>('login'),[name,N]=useState(''),[email,E]=useState(''),[phone,P]=useState(''),[pass,W]=useState(''),[confirm,C]=useState(''),[code,K]=useState('');
 const [busy,B]=useState(false),[msg,Q]=useState(''),[failed,F]=useState(false),[errors,X]=useState<Record<string,string>>({}),[resetEmail,RE]=useState(''),[accepted,A]=useState(false);
 const [deadlines,D]=useState<Record<string,number>>({}),[now,T]=useState(Date.now());const lock=useRef(false);
 const verify=Boolean(a.user?.role==='customer'&&!a.user.email_verified_at);const key=verify?'verify:'+a.user?.email:'reset:'+normalizeEmail(email);const seconds=remaining(deadlines[key]||0,now);
 useEffect(()=>{const timer=setInterval(()=>T(Date.now()),1000);return()=>clearInterval(timer)},[]);
 useEffect(()=>{if(a.user?.role==='staff'||a.user?.role==='super_admin')r.replace('/admin-home' as never);else if(a.user?.email_verified_at)r.replace('/')},[a.user?.role,a.user?.email_verified_at,r]);
 function change(next:Mode){if(lock.current)return;M(next);W('');C('');K('');RE('');X({});Q('');F(false);A(false);}
 function edit(field:string,set:(v:string)=>void){return (v:string)=>{set(v);X(old=>({...old,[field]:''}));Q('');}}
 async function run(fn:()=>Promise<void>){if(lock.current)return;lock.current=true;B(true);Q('');F(false);try{await fn()}catch(e){F(true);Q(e instanceof Error?e.message:'Something went wrong. Try again.')}finally{lock.current=false;B(false)}}
 function inform(message:string){F(false);Q(message)}
 async function requestCode(){if(seconds||lock.current)return;if(!verify){const error=emailError(email);if(error){X({email:error});return;}}await run(async()=>{await api(verify?'/verification/send':'/forgot',verify?a.token:null,'POST',verify?undefined:{email:normalizeEmail(email)});if(!verify)RE(normalizeEmail(email));K('');X({});const time=Date.now();T(time);D(old=>({...old,[key]:time+60000}));inform(verify?'Check your email for the verification code.':'If the account exists, check your email for a reset code.');});}
 async function submit(){
  const next:Record<string,string>={};
  if(verify){const e=codeError(code);if(e)next.code=e;}
  else {const e=emailError(email);if(e)next.email=e;if(mode==='login'){if(!pass)next.pass='Enter your password.';}else{const p=pass.length>72?'Use at most 72 characters.':passwordError(pass);if(p)next.pass=p;if(confirm!==pass||!confirm)next.confirm='Passwords must match.';}
   if(mode==='register'){if(!name.trim())next.name='Enter your full name.';const p=phoneError(phone);if(p)next.phone=p;if(!accepted)next.accepted='Acknowledge the account notice to continue.';}
   if(mode==='reset'){if(resetEmail!==normalizeEmail(email))next.code='Request a code for this email first.';else{const e=codeError(code);if(e)next.code=e;}}
  }
  X(next);if(Object.keys(next).length)return;
  await run(async()=>{if(verify){await api('/verification/check',a.token,'POST',{code});await a.refresh();K('');return;}
   const address=normalizeEmail(email);
   if(mode==='login'){await a.login(address,pass);W('');C('');K('');return;}
   if(mode==='register'){await api('/register',null,'POST',{name:name.trim(),email:address,phone:phone.trim(),password:pass,password_confirmation:confirm});}
   else{await api('/reset',null,'POST',{email:address,code,password:pass,password_confirmation:confirm});}
   M('login');W('');C('');K('');RE('');A(false);X({});inform(mode==='register'?'Account created. Sign in to verify your email.':'Password updated. Sign in again.');
  });
 }
 const title=verify?'Verify your email':mode==='register'?'Create your account':mode==='reset'?'Recover your account':'Welcome back';
 return <Screen variant="auth" title={title}>
  <EntryGraphic kind={verify?'verify':mode==='reset'?'recover':mode==='register'?'account':'market'} compact />
  <Panel>
   {verify?<>
    <Section>Confirm your email</Section><Label muted>Request a six-digit code for {a.user?.email}.</Label>
    <Action title={seconds?`Resend available in ${seconds}s`:'Send verification code'} disabled={busy||seconds>0} onPress={()=>void requestCode()}/>
    <Field label="Verification code" icon="key-outline" kind="code" value={code} onChange={edit('code',v=>K(cleanCode(v)))} error={errors.code} disabled={busy}/>
    <GoldButton title={busy?'Please wait…':'Verify email'} disabled={busy} onPress={()=>void submit()}/>
    <Action title="Sign out" disabled={busy} onPress={()=>void run(async()=>{await a.logout();M('login');K('');W('');X({});})}/>
   </>:a.user?<GoldButton title="Continue to dashboard" onPress={()=>r.replace('/')}/>:<>
    {mode==='register'&&<>
     <Field label="Full name" icon="person-outline" kind="name" value={name} onChange={edit('name',N)} error={errors.name} disabled={busy}/>
     <Field label="Phone / WhatsApp (optional)" icon="call-outline" kind="phone" value={phone} onChange={edit('phone',P)} error={errors.phone} disabled={busy}/>
    </>}
    <Field label="Email address" icon="mail-outline" kind="email" value={email} onChange={edit('email',v=>{E(v);RE('');K('');})} error={errors.email} disabled={busy}/>
    {mode==='reset'&&<><Action title={seconds?`Resend available in ${seconds}s`:'Request reset code'} disabled={busy||seconds>0} onPress={()=>void requestCode()}/><Field label="Reset code" icon="key-outline" kind="code" value={code} onChange={edit('code',v=>K(cleanCode(v)))} error={errors.code} disabled={busy}/></>}
    <Field key={mode+'-password'} label={mode==='reset'?'New password':'Password'} icon="lock-closed-outline" secret value={pass} onChange={edit('pass',W)} error={errors.pass} disabled={busy}/>
    {mode!=='login'&&<><Text style={{color:c.muted,fontSize:12,lineHeight:18}}>{pass?strength(pass):'Use 12 to 72 characters (maximum 72 bytes).'}</Text><Field key={mode+'-confirm'} label="Confirm password" icon="lock-closed-outline" secret value={confirm} onChange={edit('confirm',C)} error={errors.confirm} disabled={busy}/></>}
    {mode==='login'&&<Action title="Forgot password?" disabled={busy} onPress={()=>change('reset')}/>}
    {mode==='register'&&<><Pressable accessibilityRole="checkbox" accessibilityState={{checked:accepted,disabled:busy}} disabled={busy} onPress={()=>{A(!accepted);X(old=>({...old,accepted:''}));}} style={{flexDirection:'row',alignItems:'center',gap:10,minHeight:44}}><Ionicons name={accepted?'checkbox':'square-outline'} size={23} color={c.accent}/><View style={{flex:1}}><Label>I understand that account verification is required.</Label></View></Pressable>{Boolean(errors.accepted)&&<Text style={{color:'#C65357',fontSize:12}}>{errors.accepted}</Text>}</>}
    <GoldButton title={busy?'Please wait…':mode==='login'?'Sign in':mode==='register'?'Create account':'Update password'} disabled={busy} onPress={()=>void submit()}/>
    <Action title={mode==='login'?'New here? Create an account':'Back to sign in'} disabled={busy} onPress={()=>change(mode==='login'?'register':'login')}/>
   </>}
   {busy&&<ActivityIndicator color={c.accent}/>}
   {Boolean(msg)&&<View style={{padding:12,borderRadius:10,borderWidth:1,borderColor:failed?'#C65357':c.border,backgroundColor:c.bg}}><Text accessibilityLiveRegion="polite" style={{color:failed?'#C65357':c.text,lineHeight:21,fontSize:14}}>{msg}</Text></View>}
  </Panel>
  {!a.user&&<Action title="Continue as guest" disabled={busy} onPress={()=>r.replace('/')}/>}
 </Screen>;
}
