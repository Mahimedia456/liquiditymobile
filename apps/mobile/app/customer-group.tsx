import {Redirect,useLocalSearchParams,useRouter} from 'expo-router';
import {View,ActivityIndicator} from 'react-native';
import {CustomerChat} from '../src/lbm/customerChat';
import {useAccount} from '../src/lbm/account';
import {useTheme} from '../src/lbm/theme';
import {verifiedCustomer} from '../src/lbm/customerGroupRules';
export default function CustomerGroup(){const a=useAccount(),r=useRouter(),{colors:c}=useTheme(),p=useLocalSearchParams<{kind?:string;id?:string}>();if(!a.ready)return <View style={{flex:1,backgroundColor:c.bg,justifyContent:'center'}}><ActivityIndicator color={c.accent}/></View>;if(!verifiedCustomer(a.user,a.token))return <Redirect href="/auth"/>;const kind=p.kind,id=Number(p.id);if((kind!=='ib'&&kind!=='vip')||!Number.isSafeInteger(id)||id<=0)return <Redirect href="/"/>;return <CustomerChat kind={kind} id={id} onRead={()=>{}} onClose={()=>r.canGoBack()?r.back():r.replace((kind==='ib'?'/learn':'/vip') as never)}/>;}
