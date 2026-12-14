import {Redirect,useLocalSearchParams,useRouter} from 'expo-router';
import {ActivityIndicator,View,KeyboardAvoidingView,Platform} from 'react-native';
import {SafeAreaView} from 'react-native-safe-area-context';
import {useAccount} from '../src/lbm/account';
import {useTheme} from '../src/lbm/theme';
import {GroupWorkspace} from '../src/lbm/groupAdmin';
export default function AdminGroup(){const a=useAccount(),r=useRouter(),{colors:c}=useTheme(),p=useLocalSearchParams<{kind?:string;id?:string}>();if(!a.ready)return <View style={{flex:1,justifyContent:'center',backgroundColor:c.bg}}><ActivityIndicator color={c.accent}/></View>;if(!a.token||!['staff','super_admin'].includes(a.user?.role||''))return <Redirect href="/auth"/>;const kind=p.kind,id=p.id==='new'?null:Number(p.id);if((kind!=='ib'&&kind!=='vip')||(id!==null&&(!Number.isSafeInteger(id)||id<=0)))return <Redirect href="/admin-home"/>;return <SafeAreaView style={{flex:1,backgroundColor:c.bg}}><KeyboardAvoidingView behavior={Platform.OS==='ios'?'padding':undefined} style={{flex:1}}><GroupWorkspace key={`${kind}:${id}:${a.user?.id}`} kind={kind} id={id} onBack={()=>r.canGoBack()?r.back():r.replace('/admin-home')} onCreated={newId=>r.replace({pathname:'/admin-group',params:{kind,id:String(newId)}} as never)}/></KeyboardAvoidingView></SafeAreaView>}
